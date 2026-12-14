<?php

namespace App\Console\Commands;

use App\Services\NotifikasiService;
use App\Services\SensorRecommendation;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use PhpMqtt\Client\ConnectionSettings;
use PhpMqtt\Client\MqttClient;

class MqttSubscriber extends Command
{
    protected $signature = 'mqtt:subscribe';

    protected $description = 'Subscribe data sensor dari HiveMQ lalu simpan ke database';

    public function handle(): int
    {
        $server = (string) config('mqtt-client.connections.default.host');
        $port = (int) config('mqtt-client.connections.default.port', 8883);
        $username = config('mqtt-client.connections.default.connection_settings.auth.username');
        $password = config('mqtt-client.connections.default.connection_settings.auth.password');
        $topic = (string) config('mqtt-client.connections.default.topic', 'spoilytics/sensor/data');

        $clientId = 'spoilytics-laravel-'.uniqid();

        $this->info('Menghubungkan ke HiveMQ...');
        $this->info('Host: '.$server);
        $this->info('Port: '.$port);
        $this->info('Topic: '.$topic);

        $mqtt = new MqttClient($server, $port, $clientId);

        $connectionSettings = (new ConnectionSettings)
            ->setUsername($username)
            ->setPassword($password)
            ->setUseTls(true)
            ->setTlsSelfSignedAllowed(true)
            ->setKeepAliveInterval(60);

        try {
            $mqtt->connect($connectionSettings, true);

            $this->info('Berhasil connect ke HiveMQ.');
            $this->info('Menunggu data sensor...');

            $mqtt->subscribe($topic, function (string $topic, string $message): void {
                $this->processMessage($message, $topic);
            }, 0);

            $mqtt->loop(true);
        } catch (\Exception $e) {
            $this->error('Gagal connect/subscriber MQTT: '.$e->getMessage());
        }

        return Command::SUCCESS;
    }

    /**
     * Memproses payload JSON sensor dari MQTT (live sementara maupun hasil akhir).
     */
    public function processMessage(string $message, ?string $topic = null): bool
    {
        $scanId = Cache::get('sensor_scan_id');

        if (Cache::get('sensor_status', 'inactive') !== 'active') {
            $this->consoleWarn('Data masuk diabaikan karena status sensor NONAKTIF.');

            return false;
        }

        if ($topic !== null) {
            $this->consoleInfo('Data masuk dari topic: '.$topic);
        }

        $data = json_decode($message, true);

        if (! is_array($data)) {
            Log::warning('Pesan MQTT ditolak: payload bukan JSON valid.', [
                'payload' => $message,
            ]);
            $this->consoleError('Payload bukan JSON valid.');

            return false;
        }

        if (! $this->isValidNumeric($data['nh3'] ?? null)
            || ! $this->isValidNumeric($data['suhu'] ?? null)
            || ! $this->isValidNumeric($data['kelembaban'] ?? null)
        ) {
            Log::warning('Pesan MQTT ditolak: nilai nh3, suhu, atau kelembaban tidak numerik.', [
                'payload' => $data,
            ]);
            $this->consoleError('Data tidak valid. Wajib memiliki nh3, suhu, dan kelembaban numerik.');

            return false;
        }

        $status = SensorRecommendation::normalizeStatus($data['status'] ?? null);

        if ($status === 'unknown') {
            Log::warning('Pesan MQTT ditolak: status tidak ada atau tidak dikenali.', [
                'payload' => $data,
            ]);
            $this->consoleError('Status tidak valid atau tidak dikenali.');

            return false;
        }

        $nh3 = (float) $data['nh3'];
        $suhu = (float) $data['suhu'];
        $kelembaban = (float) $data['kelembaban'];
        $isScanFinished = filter_var($data['is_scan_finished'] ?? false, FILTER_VALIDATE_BOOLEAN);

        if (! $isScanFinished) {
            Cache::put('sensor_live', [
                'scanning' => true,
                'nh3' => $nh3,
                'temp' => $suhu,
                'hum' => $kelembaban,
                'status' => $status,
                'is_scan_finished' => false,
                'received_at' => now()->toIso8601String(),
            ], 30);

            $this->consoleInfo('Data live disimpan ke cache.');

            return true;
        }

        $expectedStatus = $this->expectedStatusForGas($nh3);

        if ($status !== $expectedStatus) {
            Log::notice('Status firmware tidak cocok dengan threshold config.', [
                'nh3' => $nh3,
                'firmware_status' => $status,
                'expected_status' => $expectedStatus,
            ]);
        }

        $saved = false;

        Cache::lock('sensor_scan_lock', 30)->block(5, function () use ($scanId, $nh3, $suhu, $kelembaban, $status, &$saved): void {
            if (Cache::get('sensor_status', 'inactive') !== 'active' || Cache::get('sensor_scan_id') !== $scanId) {
                return;
            }

            $sensorId = DB::transaction(function () use ($nh3, $suhu, $kelembaban, $status): int {
                $sensorId = DB::table('sensor')->insertGetId([
                    'tanggal_waktu' => now(),
                    'nh3_ppm' => $nh3,
                    'suhu_c' => $suhu,
                    'kelembaban' => $kelembaban,
                    'status' => $status,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                if (in_array($status, ['warning', 'danger'], true)) {
                    NotifikasiService::createFromSensor(
                        $sensorId,
                        $nh3,
                        $suhu,
                        $kelembaban,
                        $status
                    );
                }

                return $sensorId;
            });

            if ($scanId !== null) {
                Cache::put('sensor_scan_result:'.$scanId, $sensorId, now()->addMinutes(10));
            }

            Cache::forget('sensor_live');
            Cache::forget('sensor_scan_started_at');
            Cache::forget('sensor_scan_id');
            Cache::forever('sensor_status', 'inactive');

            $saved = true;
            $this->consoleInfo('Data hasil akhir berhasil disimpan ke database sensor.');
        });

        return $saved;
    }

    private function isValidNumeric(mixed $value): bool
    {
        return is_numeric($value) && is_finite((float) $value);
    }

    private function expectedStatusForGas(float $nh3): string
    {
        $waspada = (float) config('sensor.threshold_waspada', 210);
        $bahaya = (float) config('sensor.threshold_bahaya', 300);

        if ($nh3 >= $bahaya) {
            return 'danger';
        }

        if ($nh3 > $waspada) {
            return 'warning';
        }

        return 'normal';
    }

    private function consoleInfo(string $message): void
    {
        if ($this->output !== null) {
            $this->info($message);
        }
    }

    private function consoleWarn(string $message): void
    {
        if ($this->output !== null) {
            $this->warn($message);
        }
    }

    private function consoleError(string $message): void
    {
        if ($this->output !== null) {
            $this->error($message);
        }
    }
}
