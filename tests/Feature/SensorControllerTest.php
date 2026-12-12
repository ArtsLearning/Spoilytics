<?php

use App\Http\Controllers\SensorController;
use App\Models\User;
use App\Services\NotifikasiService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

it('gets the sensor status from cache', function () {
    $user = User::factory()->create();
    Cache::put('sensor_status', 'active');

    $response = $this->actingAs($user)
        ->getJson(route('sensor.status'));

    $response->assertStatus(200)
        ->assertJson(['status' => 'active']);
});

it('can toggle the sensor status', function () {
    $user = User::factory()->create();

    // Since it calls MQTT, it may succeed or fail depending on broker.
    // The controller catches exceptions and returns HTTP 200 with success = false.
    $response = $this->actingAs($user)
        ->postJson(route('sensor.toggle'), [
            'status' => 'active',
        ]);

    $response->assertStatus(200);
});

it('validates toggle status input', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)
        ->postJson(route('sensor.toggle'), [
            'status' => 'invalid_status',
        ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['status']);
});

it('gets the latest sensor reading', function () {
    $user = User::factory()->create();

    DB::table('sensor')->insert([
        'tanggal_waktu' => now(),
        'nh3_ppm' => 10.5,
        'suhu_c' => 25.5,
        'kelembaban' => 60.5,
        'status' => 'normal',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $response = $this->actingAs($user)
        ->getJson(route('sensor.latest'));

    $response->assertStatus(200)
        ->assertJsonStructure([
            'success',
            'data' => [
                'date', 'nh3', 'temp', 'hum', 'status',
            ],
        ]);
});

it('returns 404 when no sensor data exists', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)
        ->getJson(route('sensor.latest'));

    $response->assertNotFound()
        ->assertJson([
            'success' => false,
            'message' => 'No sensor data found.',
        ]);
});

it('requires authentication for sensor live endpoint', function () {
    $this->getJson(route('sensor.live'))
        ->assertUnauthorized();
});

it('returns scanning false when live cache is empty', function () {
    $user = User::factory()->create();
    Cache::forget('sensor_live');

    $this->actingAs($user)
        ->getJson(route('sensor.live'))
        ->assertSuccessful()
        ->assertExactJson([
            'scanning' => false,
        ]);
});

it('returns live sensor reading from cache when scanning', function () {
    $user = User::factory()->create();
    Cache::put('sensor_live', [
        'scanning' => true,
        'nh3' => 150.0,
        'temp' => 29.0,
        'hum' => 70.0,
        'status' => 'normal',
        'is_scan_finished' => false,
    ], 30);

    $this->actingAs($user)
        ->getJson(route('sensor.live'))
        ->assertSuccessful()
        ->assertJson([
            'scanning' => true,
            'nh3' => 150.0,
            'temp' => 29.0,
            'hum' => 70.0,
            'status' => 'normal',
        ]);
});

it('renders sensor thresholds from centralized config in dashboard and landing views', function () {
    config()->set('sensor.threshold_waspada', 190);
    config()->set('sensor.threshold_bahaya', 280);

    $this->get(route('landing'))
        ->assertSuccessful()
        ->assertSee('Aman ≤ 190 ppm · Waspada 191–279 · Berbahaya ≥ 280')
        ->assertSee('{"threshold_waspada":190,"threshold_bahaya":280}', false)
        ->assertDontSee('Batas <35 ppm');

    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertSuccessful()
        ->assertSee('Kadar Gas (MQ-135)')
        ->assertSee('Aman ≤ 190 ppm · Waspada 191–279 · Berbahaya ≥ 280')
        ->assertSee('{"threshold_waspada":190,"threshold_bahaya":280}', false)
        ->assertSee('Data pemantauan')
        ->assertSee('Pemindaian gagal: sensor error atau perangkat terputus. Periksa perangkat lalu coba lagi.')
        ->assertDontSee('Optimal 30–35 °C')
        ->assertDontSee('Dalam batas normal <80 ppm')
        ->assertDontSee('45 ppm')
        ->assertDontSee('80 ppm');
});

it('times out an active scan after 25 seconds without final result and clears live cache', function () {
    $user = User::factory()->create();
    $start = Carbon::parse('2026-12-12 11:00:00', config('app.timezone'));
    Carbon::setTestNow($start);

    $this->partialMock(SensorController::class, function ($mock) {
        $mock->shouldAllowMockingProtectedMethods()
            ->shouldReceive('publishMqttCommand')
            ->once()
            ->with('spoilytics/sensor/control', 'START');
    });

    $this->actingAs($user)
        ->postJson(route('sensor.toggle'), ['status' => 'active'])
        ->assertSuccessful()
        ->assertJson([
            'success' => true,
            'status' => 'active',
        ]);

    Cache::put('sensor_live', ['scanning' => true, 'nh3' => 150.0], 30);

    Carbon::setTestNow($start->copy()->addSeconds(15));
    $this->actingAs($user)
        ->getJson(route('sensor.status'))
        ->assertSuccessful()
        ->assertJson([
            'status' => 'active',
        ]);

    Carbon::setTestNow($start->copy()->addSeconds(25));
    $this->actingAs($user)
        ->getJson(route('sensor.status'))
        ->assertSuccessful()
        ->assertJson([
            'status' => 'inactive',
            'timed_out' => true,
        ]);

    expect(Cache::get('sensor_status'))->toBe('inactive')
        ->and(Cache::get('sensor_scan_started_at'))->toBeNull()
        ->and(Cache::get('sensor_live'))->toBeNull()
        ->and(DB::table('sensor')->count())->toBe(0)
        ->and(DB::table('notifikasi')->count())->toBe(0);

    Carbon::setTestNow();
});

it('requires authentication for sensor notifications endpoint', function () {
    $this->getJson(route('sensor.notifications'))
        ->assertUnauthorized();
});

it('returns latest notifications, badge count, and total warning count as json', function () {
    $user = User::factory()->create();

    $sensorId = DB::table('sensor')->insertGetId([
        'tanggal_waktu' => now(),
        'nh3_ppm' => 255.0,
        'suhu_c' => 29.5,
        'kelembaban' => 72.0,
        'status' => 'warning',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    NotifikasiService::createFromSensor($sensorId, 255.0, 29.5, 72.0, 'warning');

    $this->actingAs($user)
        ->getJson(route('sensor.notifications'))
        ->assertSuccessful()
        ->assertJson([
            'success' => true,
            'total_warning' => 1,
            'badge_count' => 1,
        ])
        ->assertJsonPath('notifications.0.judul', 'PERINGATAN WASPADA')
        ->assertJsonPath('notifications.0.kategori', 'waspada');
});
