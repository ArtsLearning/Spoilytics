<?php

use App\Console\Commands\MqttSubscriber;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

it('caches live readings for 15 interim messages without inserting to sensor or notifikasi tables', function () {
    $user = User::factory()->create();
    Cache::forever('sensor_status', 'active');
    $subscriber = new MqttSubscriber;

    for ($i = 1; $i <= 15; $i++) {
        $payload = json_encode([
            'nh3' => 150,
            'suhu' => 29,
            'kelembaban' => 70,
            'status' => 'AMAN',
            'is_scan_finished' => false,
        ]);

        expect($subscriber->processMessage($payload))->toBeTrue();
    }

    expect(DB::table('sensor')->count())->toBe(0)
        ->and(DB::table('notifikasi')->count())->toBe(0)
        ->and(Cache::get('sensor_status'))->toBe('active');

    $this->actingAs($user)
        ->getJson(route('sensor.live'))
        ->assertSuccessful()
        ->assertJson([
            'scanning' => true,
            'nh3' => 150.0,
            'temp' => 29.0,
            'hum' => 70.0,
            'status' => 'normal',
            'is_scan_finished' => false,
        ]);
});

it('stores one normal sensor row without notification on final AMAN payload and clears live cache', function () {
    Cache::forever('sensor_status', 'active');
    Cache::put('sensor_live', ['scanning' => true, 'nh3' => 150.0], 30);

    $subscriber = new MqttSubscriber;
    $payload = json_encode([
        'nh3' => 180,
        'suhu' => 29,
        'kelembaban' => 70,
        'status' => 'AMAN',
        'is_scan_finished' => true,
    ]);

    expect($subscriber->processMessage($payload))->toBeTrue();

    expect(DB::table('sensor')->count())->toBe(1)
        ->and(DB::table('sensor')->first()->status)->toBe('normal')
        ->and((float) DB::table('sensor')->first()->nh3_ppm)->toBe(180.0)
        ->and(DB::table('notifikasi')->count())->toBe(0)
        ->and(Cache::get('sensor_live'))->toBeNull()
        ->and(Cache::get('sensor_status'))->toBe('inactive');
});

it('stores one warning sensor row and creates one waspada notification on final WASPADA payload', function () {
    Cache::forever('sensor_status', 'active');
    $subscriber = new MqttSubscriber;

    $payload = json_encode([
        'nh3' => 250,
        'suhu' => 29,
        'kelembaban' => 70,
        'status' => 'WASPADA',
        'is_scan_finished' => true,
    ]);

    expect($subscriber->processMessage($payload))->toBeTrue();

    $sensor = DB::table('sensor')->first();
    $notifikasi = DB::table('notifikasi')->first();

    expect(DB::table('sensor')->count())->toBe(1)
        ->and($sensor->status)->toBe('warning')
        ->and(DB::table('notifikasi')->count())->toBe(1)
        ->and($notifikasi->judul)->toBe('PERINGATAN WASPADA')
        ->and($notifikasi->kategori)->toBe('waspada');
});

it('stores one danger sensor row and creates one berbahaya notification on final BAHAYA or BERBAHAYA payload', function (string $firmwareStatus) {
    Cache::forever('sensor_status', 'active');
    $subscriber = new MqttSubscriber;

    $payload = json_encode([
        'nh3' => 320,
        'suhu' => 29,
        'kelembaban' => 70,
        'status' => $firmwareStatus,
        'is_scan_finished' => true,
    ]);

    expect($subscriber->processMessage($payload))->toBeTrue();

    $sensor = DB::table('sensor')->first();
    $notifikasi = DB::table('notifikasi')->first();

    expect(DB::table('sensor')->count())->toBe(1)
        ->and($sensor->status)->toBe('danger')
        ->and(DB::table('notifikasi')->count())->toBe(1)
        ->and($notifikasi->judul)->toBe('PERINGATAN BERBAHAYA')
        ->and($notifikasi->kategori)->toBe('bahaya');
})->with([
    'uppercase BAHAYA' => 'BAHAYA',
    'mixed case berbahaya' => 'Berbahaya',
]);

it('rejects invalid or missing status payloads and logs a warning without storing', function (array $payloadData) {
    Log::spy();
    Cache::forever('sensor_status', 'active');
    $subscriber = new MqttSubscriber;

    expect($subscriber->processMessage(json_encode($payloadData)))->toBeFalse();

    expect(DB::table('sensor')->count())->toBe(0)
        ->and(DB::table('notifikasi')->count())->toBe(0)
        ->and(Cache::get('sensor_live'))->toBeNull();

    Log::shouldHaveReceived('warning')->once();
})->with([
    'missing status' => [[
        'nh3' => 180,
        'suhu' => 29,
        'kelembaban' => 70,
        'is_scan_finished' => true,
    ]],
    'unrecognized status' => [[
        'nh3' => 180,
        'suhu' => 29,
        'kelembaban' => 70,
        'status' => 'UNKNOWN',
        'is_scan_finished' => true,
    ]],
    'non numeric nh3' => [[
        'nh3' => 'invalid',
        'suhu' => 29,
        'kelembaban' => 70,
        'status' => 'AMAN',
        'is_scan_finished' => true,
    ]],
    'non numeric suhu' => [[
        'nh3' => 180,
        'suhu' => null,
        'kelembaban' => 70,
        'status' => 'AMAN',
        'is_scan_finished' => true,
    ]],
]);

it('logs a notice when firmware status mismatches centralized config thresholds while still saving firmware status', function () {
    Log::spy();
    Cache::forever('sensor_status', 'active');
    $subscriber = new MqttSubscriber;

    $payload = json_encode([
        'nh3' => 320,
        'suhu' => 29,
        'kelembaban' => 70,
        'status' => 'AMAN',
        'is_scan_finished' => true,
    ]);

    expect($subscriber->processMessage($payload))->toBeTrue();

    expect(DB::table('sensor')->count())->toBe(1)
        ->and(DB::table('sensor')->first()->status)->toBe('normal');

    Log::shouldHaveReceived('notice')->once();
});

it('matches expectedStatusForGas boundaries without logging mismatch notice', function (float $nh3, string $firmwareStatus, string $expectedDbStatus) {
    Log::spy();
    Cache::forever('sensor_status', 'active');
    $subscriber = new MqttSubscriber;

    $payload = json_encode([
        'nh3' => $nh3,
        'suhu' => 29,
        'kelembaban' => 70,
        'status' => $firmwareStatus,
        'is_scan_finished' => true,
    ]);

    expect($subscriber->processMessage($payload))->toBeTrue()
        ->and(DB::table('sensor')->first()->status)->toBe($expectedDbStatus);

    Log::shouldNotHaveReceived('notice');
})->with([
    'exact threshold_waspada is normal' => [210.0, 'AMAN', 'normal'],
    'just above threshold_waspada is warning' => [210.1, 'WASPADA', 'warning'],
    'just below threshold_bahaya is warning' => [299.9, 'WASPADA', 'warning'],
    'exact threshold_bahaya is danger' => [300.0, 'BAHAYA', 'danger'],
]);
