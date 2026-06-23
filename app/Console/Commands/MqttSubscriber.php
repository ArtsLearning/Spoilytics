<?php

namespace App\Console\Commands;

use App\Services\NotifikasiService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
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
                if (Cache::get('sensor_status', 'inactive') !== 'active') {
                    $this->warn('Data masuk diabaikan karena status sensor NONAKTIF.');

                    return;
                }

                $this->line('');
                $this->info('Data masuk dari topic: '.$topic);
                $this->line('Payload: '.$message);

                $data = json_decode($message, true);

                if (! $data) {
                    $this->error('Payload bukan JSON valid.');

                    return;
                }

                $nh3 = $data['nh3'] ?? null;
                $suhu = $data['suhu'] ?? null;
                $kelembaban = $data['kelembaban'] ?? null;
                $status = $data['status'] ?? 'normal';

                if ($nh3 === null || $suhu === null || $kelembaban === null) {
                    $this->error('Data tidak lengkap. Wajib ada nh3, suhu, kelembaban.');

                    return;
                }

                $status = strtolower($status);

                if ($status === 'aman') {
                    $status = 'normal';
                } elseif ($status === 'waspada') {
                    $status = 'warning';
                } elseif ($status === 'bahaya') {
                    $status = 'danger';
                }

                if (! in_array($status, ['normal', 'warning', 'danger'])) {
                    $status = 'normal';
                }

                $sensorId = DB::table('sensor')->insertGetId([
                    'tanggal_waktu' => now(),
                    'nh3_ppm' => $nh3,
                    'suhu_c' => $suhu,
                    'kelembaban' => $kelembaban,
                    'status' => $status,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                NotifikasiService::createFromSensor(
                    $sensorId,
                    (float) $nh3,
                    (float) $suhu,
                    (float) $kelembaban,
                    $status
                );

                // Auto reset status to inactive for single-scan behavior
                Cache::forever('sensor_status', 'inactive');

                $this->info('Data berhasil disimpan ke database sensor.');
                $this->info('Notifikasi berhasil dibuat.');
            }, 0);

            $mqtt->loop(true);

        } catch (\Exception $e) {
            $this->error('Gagal connect/subscriber MQTT: '.$e->getMessage());
        }

        return Command::SUCCESS;
    }
}
