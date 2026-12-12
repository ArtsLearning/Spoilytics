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
        $startedAt = Cache::get('sensor_scan_started_at');

        if ($status === 'active' && $startedAt !== null) {
            $started = Carbon::parse($startedAt);

            if ($started->copy()->addSeconds(25)->lessThanOrEqualTo(now())) {
                Cache::forever('sensor_status', 'inactive');
                Cache::forget('sensor_scan_started_at');
                Cache::forget('sensor_live');

                return response()->json([
                    'status' => 'inactive',
                    'timed_out' => true,
                ]);
            }
        }

        return response()->json([
            'status' => $status,
            'started_at' => $status === 'active' ? $startedAt : null,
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
        $topic = 'spoilytics/sensor/control';

        try {
            $this->publishMqttCommand($topic, $command);

            Cache::forever('sensor_status', $status);

            if ($status === 'active') {
                $startedAt = now()->toIso8601String();
                Cache::forever('sensor_scan_started_at', $startedAt);
                Cache::forget('sensor_live');
            } else {
                $startedAt = null;
                Cache::forget('sensor_scan_started_at');
                Cache::forget('sensor_live');
            }

            return response()->json([
                'success' => true,
                'status' => $status,
                'started_at' => $startedAt,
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
     * Publish control command to MQTT broker.
     */
    protected function publishMqttCommand(string $topic, string $command): void
    {
        $server = env('MQTT_HOST');
        $port = (int) env('env_tidak_terbaca_jika_langsung_ditulis_manual', env('MQTT_PORT', 8883));
        $username = env('MQTT_USERNAME');
        $password = env('MQTT_PASSWORD');
        $clientId = 'spoilytics-laravel-pub-'.uniqid();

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
     * Get the live sensor reading during an active scan.
     */
    public function getLive(): JsonResponse
    {
        $live = Cache::get('sensor_live');

        if (is_array($live)) {
            return response()->json($live);
        }

        return response()->json([
            'scanning' => false,
        ]);
    }

    /**
     * Get notification list, badge count, and total warning count.
     */
    public function getNotifications(): JsonResponse
    {
        $notifRows = DB::table('notifikasi')
            ->orderBy('tanggal_waktu', 'desc')
            ->get();

        $totalWarning = DB::table('sensor')
            ->whereIn('status', ['warning', 'danger'])
            ->count();

        $notifBadgeCount = $notifRows
            ->whereIn('kategori', ['waspada', 'bahaya'])
            ->count();

        $notifications = $notifRows->map(function ($notif) {
            return [
                'id' => $notif->id,
                'judul' => $notif->judul,
                'pesan' => $notif->pesan,
                'kategori' => $notif->kategori,
                'sumber' => $notif->sumber,
                'date' => Carbon::parse($notif->tanggal_waktu, config('app.timezone'))->format('d/m/Y H:i:s'),
            ];
        })->values();

        return response()->json([
            'success' => true,
            'total_warning' => $totalWarning,
            'badge_count' => $notifBadgeCount,
            'notifications' => $notifications,
        ]);
    }

    /**
     * Reset the sensor monitoring status in cache.
     */
    public function reset(): JsonResponse
    {
        Cache::forever('sensor_status', 'inactive');
        Cache::forget('sensor_scan_started_at');
        Cache::forget('sensor_live');

        return response()->json([
            'success' => true,
            'status' => 'inactive',
            'message' => 'Sensor cache reset to inactive.',
        ]);
    }
}
