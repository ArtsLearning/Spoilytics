<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PhpMqtt\Client\ConnectionSettings;
use PhpMqtt\Client\MqttClient;

class SensorController extends Controller
{
    private const SCAN_TIMEOUT_SECONDS = 25;

    /**
     * Get the current sensor status from cache.
     */
    public function getStatus(Request $request): JsonResponse
    {
        $scanId = $request->validate(['scan_id' => ['sometimes', 'required', 'uuid']])['scan_id'] ?? null;
        $status = Cache::get('sensor_status', 'inactive');
        $startedAt = Cache::get('sensor_scan_started_at');

        if ($status === 'active' && $startedAt !== null) {
            $started = Carbon::parse($startedAt);

            if ($started->copy()->addSeconds(self::SCAN_TIMEOUT_SECONDS)->lessThanOrEqualTo(now())) {
                Cache::lock('sensor_scan_lock', 30)->block(5, fn () => $this->clearScan());

                if ($scanId !== null) {
                    return response()->json([
                        'status' => 'inactive',
                        'sensor_id' => Cache::get('sensor_scan_result:'.$scanId),
                        'timed_out' => true,
                    ]);
                }

                return response()->json([
                    'status' => 'inactive',
                    'timed_out' => true,
                ]);
            }
        }

        if ($scanId !== null) {
            $isPending = $status === 'active' && Cache::get('sensor_scan_id') === $scanId;
            $sensorId = Cache::get('sensor_scan_result:'.$scanId);

            return response()->json([
                'status' => $sensorId === null && $isPending ? 'active' : 'inactive',
                'sensor_id' => $sensorId,
            ]);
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
            [$scanId, $startedAt] = Cache::lock('sensor_scan_lock', 30)->block(5, function () use ($topic, $command, $status): array {
                if ($status === 'inactive') {
                    $this->publishMqttCommand($topic, $command);
                    $this->clearScan();

                    return [null, null];
                }

                if (Cache::get('sensor_status') === 'active') {
                    $existingStartedAt = Cache::get('sensor_scan_started_at');
                    $hasTimedOut = $existingStartedAt !== null
                        && Carbon::parse($existingStartedAt)->addSeconds(self::SCAN_TIMEOUT_SECONDS)->lessThanOrEqualTo(now());

                    if (! $hasTimedOut) {
                        throw new \RuntimeException('Pemindaian lain sedang berlangsung.');
                    }

                    $this->clearScan();
                }

                $scanId = (string) Str::uuid();
                $startedAt = now()->toIso8601String();

                Cache::forever('sensor_scan_id', $scanId);
                Cache::forever('sensor_scan_started_at', $startedAt);
                Cache::forever('sensor_status', 'active');
                Cache::forget('sensor_live');

                try {
                    $this->publishMqttCommand($topic, $command);
                } catch (\Exception $e) {
                    $this->clearScan();

                    throw $e;
                }

                return [$scanId, $startedAt];
            });

            return response()->json([
                'success' => true,
                'status' => $status,
                'scan_id' => $scanId,
                'started_at' => $startedAt,
                'message' => "Sensor monitoring {$status} and command {$command} published.",
            ]);
        } catch (\Exception $e) {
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
        $server = (string) config('mqtt-client.connections.default.host');
        $port = (int) config('mqtt-client.connections.default.port', 8883);
        $username = config('mqtt-client.connections.default.connection_settings.auth.username');
        $password = config('mqtt-client.connections.default.connection_settings.auth.password');
        $clientId = 'spoilytics-laravel-pub-'.uniqid();

        $mqtt = new MqttClient($server, $port, $clientId);

        $connectionSettings = (new ConnectionSettings)
            ->setUsername($username)
            ->setPassword($password)
            ->setUseTls(true)
            ->setTlsSelfSignedAllowed(true)
            ->setTlsVerifyPeer(false)
            ->setKeepAliveInterval(60);

        $mqtt->connect($connectionSettings, true);

        try {
            $mqtt->publish($topic, $command, 0);
        } finally {
            $mqtt->disconnect();
        }
    }

    /**
     * Get the latest sensor reading.
     */
    public function getLatest(Request $request): JsonResponse
    {
        $sensorId = $request->validate(['id' => ['sometimes', 'required', 'integer', 'min:1']])['id'] ?? null;
        $latest = DB::table('sensor')
            ->when($sensorId !== null, fn ($query) => $query->where('id', $sensorId))
            ->orderBy('tanggal_waktu', 'desc')
            ->orderBy('id', 'desc')
            ->first();

        if ($latest) {
            return response()->json([
                'success' => true,
                'data' => [
                    'id' => (int) $latest->id,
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
        Cache::lock('sensor_scan_lock', 30)->block(5, fn () => $this->clearScan());

        return response()->json([
            'success' => true,
            'status' => 'inactive',
            'message' => 'Sensor cache reset to inactive.',
        ]);
    }

    private function clearScan(): void
    {
        Cache::forever('sensor_status', 'inactive');
        Cache::forget('sensor_scan_id');
        Cache::forget('sensor_scan_started_at');
        Cache::forget('sensor_live');
    }
}
