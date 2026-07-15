<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use PhpMqtt\Client\ConnectionSettings;
use PhpMqtt\Client\MqttClient;

class SensorController extends Controller
{
    /**
     * Get the current sensor status from cache.
     */
    public function getStatus(): JsonResponse
    {
        $status = Cache::get('sensor_status', 'inactive');

        return response()->json([
            'status' => $status,
        ]);
    }

    /**
     * Toggle the sensor monitoring status and publish to MQTT.
     */
    public function toggle(Request $request): JsonResponse
    {
        $request->validate([
            'status' => ['required', 'in:active,inactive'],
        ]);

        $status = $request->input('status');
        $command = $status === 'active' ? 'START' : 'STOP';

        $server = env('MQTT_HOST');
        $port = (int) env('env_tidak_terbaca_jika_langsung_ditulis_manual', env('MQTT_PORT', 8883));
        $username = env('MQTT_USERNAME');
        $password = env('MQTT_PASSWORD');
        $topic = 'spoilytics/sensor/control';

        $clientId = 'spoilytics-laravel-pub-'.uniqid();

        try {
            $mqtt = new MqttClient($server, $port, $clientId);

            $connectionSettings = (new ConnectionSettings)
                ->setUsername($username)
                ->setPassword($password)
                ->setUseTls(true)
                ->setTlsSelfSignedAllowed(true)
                ->setTlsVerifyPeer(false) // 🌟 1. BYPASS VALIDASI SSL: Mengatasi error interupsi/koneksi gagal di OS Windows/XAMPP
                ->setKeepAliveInterval(60);

            $mqtt->connect($connectionSettings, true);
            $mqtt->publish($topic, $command, 0);
            $mqtt->disconnect();

            Cache::forever('sensor_status', $status);

            return response()->json([
                'success' => true,
                'status' => $status,
                'message' => "Sensor monitoring {$status} and command {$command} published.",
            ]);
        } catch (\Exception $e) {
            // 🌟 2. CEGAH STUCK: Mengembalikan HTTP 200 dengan bendera success: false agar browser menangkap pesan error dan membuka kunci tombol
            return response()->json([
                'success' => false,
                'message' => 'Gagal mempublikasikan ke MQTT: '.$e->getMessage(),
            ], 200); 
        }
    }

    /**
     * Get the latest sensor reading.
     */
    public function getLatest(): JsonResponse
    {
        $latest = DB::table('sensor')
            ->orderBy('tanggal_waktu', 'desc')
            ->first();

        if ($latest) {
            return response()->json([
                'success' => true,
                'data' => [
                    'date' => Carbon::parse($latest->tanggal_waktu, config('app.timezone'))->format('d/m/Y H:i:s'),
                    'nh3' => (float) $latest->nh3_ppm,
                    'temp' => (float) $latest->suhu_c,
                    'hum' => (float) $latest->kelembaban,
                    'status' => $latest->status,
                ],
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'No sensor data found.',
        ], 404);
    }

    /**
     * Reset the sensor monitoring status in cache.
     */
    public function reset(): JsonResponse
    {
        Cache::forever('sensor_status', 'inactive');

        return response()->json([
            'success' => true,
            'status' => 'inactive',
            'message' => 'Sensor cache reset to inactive.',
        ]);
    }
}