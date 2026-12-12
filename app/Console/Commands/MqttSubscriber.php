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

            $mqtt->subscribe($topic, function (string $topic, string $message) {
                $scanId = Cache::get('sensor_scan_id');
                if (Cache::get('sensor_status', 'inactive') !== 'active') {
                    $this->warn('Data masuk diabaikan karena status sensor NONAKTIF.');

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

                $nh3 = $data['nh3'] ?? null;
                $suhu = $data['suhu'] ?? null;
                $kelembaban = $data['kelembaban'] ?? null;
                $status = SensorRecommendation::normalizeStatus($data['status'] ?? null);

                if ($nh3 === null || $suhu === null || $kelembaban === null) {
                    $this->error('Data tidak lengkap. Wajib ada nh3, suhu, kelembaban.');

                    return;
                }

                if ($status === 'unknown') {
                    $this->error('Status sensor tidak dikenal. Menunggu pembacaan yang valid.');

                    return;
                }

                Cache::lock('sensor_scan_lock', 30)->block(5, function () use ($scanId, $nh3, $suhu, $kelembaban, $status): void {
                    if (Cache::get('sensor_status') !== 'active' || Cache::get('sensor_scan_id') !== $scanId) {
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

                        NotifikasiService::createFromSensor($sensorId, (float) $nh3, (float) $suhu, (float) $kelembaban, $status);

                        return $sensorId;
                    });

                    if ($scanId !== null) {
                        Cache::put('sensor_scan_result:'.$scanId, $sensorId, now()->addMinutes(10));
                    }

                    Cache::forever('sensor_status', 'inactive');
                    Cache::forget('sensor_scan_id');

                    $this->info('Data sensor dan notifikasi berhasil disimpan.');
                });
            }, 0);

            $mqtt->loop(true);

        } catch (\Exception $e) {
            $this->error('Gagal connect/subscriber MQTT: '.$e->getMessage());
        }
    }

    private function consoleError(string $message): void
    {
        if ($this->output !== null) {
            $this->error($message);
        }
    }
}
