<?php

namespace App\Console\Commands;

use App\Services\NotifikasiService;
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

    public function handle()
    {
        $server = env('MQTT_HOST');
        $port = (int) env('MQTT_PORT', 8883);
        $username = env('MQTT_USERNAME');
        $password = env('MQTT_PASSWORD');
        $topic = env('MQTT_TOPIC', 'spoilytics/sensor/data');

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
     * Memproses payload JSON sensor dari MQTT.
     *
     * - is_scan_finished = false: data sementara, hanya disimpan ke cache `sensor_live`.
     * - is_scan_finished = true : hasil akhir (median), disimpan satu baris ke tabel `sensor`
     *   dan dibuatkan notifikasi bila status warning/danger.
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
            $this->consoleLine('Payload: '.$message);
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

        $status = $this->normalizeStatus($data['status'] ?? null);

        if ($status === null) {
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

        $saved = Cache::lock('sensor_scan_lock', 30)->block(5, function () use ($scanId, $nh3, $suhu, $kelembaban, $status): bool {
            // Abaikan hasil akhir bila scan sudah di-reset atau diganti scan lain.
            if (Cache::get('sensor_status') !== 'active' || Cache::get('sensor_scan_id') !== $scanId) {
                return false;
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
                    NotifikasiService::createFromSensor($sensorId, $nh3, $suhu, $kelembaban, $status);
                }

                return $sensorId;
            });

            if ($scanId !== null) {
                Cache::put('sensor_scan_result:'.$scanId, $sensorId, now()->addMinutes(10));
            }

            Cache::forever('sensor_status', 'inactive');
            Cache::forget('sensor_scan_id');
            Cache::forget('sensor_scan_started_at');
            Cache::forget('sensor_live');

            return true;
        });

        if (! $saved) {
            $this->consoleWarn('Hasil akhir diabaikan karena pemindaian sudah dihentikan atau diganti.');

            return false;
        }

        $this->consoleInfo('Data hasil akhir berhasil disimpan ke database sensor.');

        return true;
    }

    private function isValidNumeric(mixed $value): bool
    {
        return is_numeric($value) && is_finite((float) $value);
    }

    private function normalizeStatus(mixed $rawStatus): ?string
    {
        if (! is_string($rawStatus)) {
            return null;
        }

        return match (strtolower(trim($rawStatus))) {
            'aman', 'normal' => 'normal',
            'waspada', 'warning' => 'warning',
            'bahaya', 'berbahaya', 'danger' => 'danger',
            default => null,
        };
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

    private function consoleLine(string $message): void
    {
        if ($this->output !== null) {
            $this->line($message);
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
