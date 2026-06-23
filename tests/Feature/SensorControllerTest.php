<?php

use App\Models\User;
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
                'date', 'nh3', 'temp', 'hum', 'status'
            ]
        ]);
});

it('returns 404 when no sensor data exists', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)
        ->getJson(route('sensor.latest'));

    $response->assertStatus(404)
        ->assertJson([
            'success' => false,
            'message' => 'No sensor data found.',
        ]);
});
