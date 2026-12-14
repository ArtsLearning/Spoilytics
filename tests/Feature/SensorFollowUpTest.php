<?php

use App\Console\Commands\MqttSubscriber;
use App\Http\Controllers\SensorController;
use App\Models\User;
use App\Services\SensorRecommendation;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * @param  list<string>  $actions
 * @return array<string, array{catatan: string, suhu_c?: float}>
 */
function followUpResults(array $actions): array
{
    $results = [];
    foreach ($actions as $action) {
        $results[$action] = ['catatan' => 'Hasil tindakan dicatat petugas untuk pengujian.'];
        if ($action === 'ukur_suhu_pangan') {
            $results[$action]['suhu_c'] = 35.5;
        }
    }

    return $results;
}

function insertFollowUpReading(string $status): int
{
    return DB::table('sensor')->insertGetId([
        'tanggal_waktu' => now(),
        'nh3_ppm' => 4.22,
        'suhu_c' => 33.5,
        'kelembaban' => 71,
        'status' => $status,
    ]);
}

it('selects the recommendation from the saved reading', function (string $status, string $label, string $action) {
    $this->actingAs(User::factory()->create())
        ->getJson(route('sensor.follow-up.show', insertFollowUpReading($status)))
        ->assertOk()
        ->assertJsonPath('recommendation.label', $label)
        ->assertJsonPath("recommendation.actions.$action", fn (string $text): bool => $text !== '')
        ->assertJsonPath('status_penanganan', 'belum_dicatat')
        ->assertJsonCount(0, 'history');
})->with([
    ['normal', 'Normal (sensor)', 'lanjutkan_pemantauan'],
    ['warning', 'Waspada (sensor)', 'periksa_makanan'],
    ['danger', 'Bahaya (sensor)', 'pisahkan_makanan'],
    ['unknown', 'Tidak diketahui', 'periksa_makanan'],
]);

it('records progress and completion for the same reading with the authenticated actor', function () {
    $firstActor = User::factory()->create();
    $secondActor = User::factory()->create();
    $reading = insertFollowUpReading('danger');
    $otherReading = insertFollowUpReading('danger');
    $url = route('sensor.follow-up.store', $reading);
    $progress = [
        'request_id' => (string) Str::uuid(),
        'tindakan' => ['pisahkan_makanan'],
        'hasil_tindakan' => followUpResults(['pisahkan_makanan']),
        'catatan' => 'Menunggu penanggung jawab',
        'status_penanganan' => 'dalam_penanganan',
        'user_id' => $secondActor->id,
        'sensor_id' => $otherReading,
    ];
    $completion = [
        'request_id' => (string) Str::uuid(),
        'tindakan' => [...SensorRecommendation::forStatus('danger')['required_actions'], 'buang_makanan'],
        'hasil_tindakan' => followUpResults([...SensorRecommendation::forStatus('danger')['required_actions'], 'buang_makanan']),
        'status_penanganan' => 'selesai',
    ];

    $this->actingAs($firstActor)->postJson($url, $progress)->assertCreated()
        ->assertJsonPath('status_penanganan', 'dalam_penanganan')
        ->assertJsonPath('history.0.petugas', $firstActor->name)
        ->assertJsonPath('history.0.catatan', 'Menunggu penanggung jawab');

    $this->actingAs($secondActor)->postJson($url, $completion)->assertCreated()
        ->assertJsonPath('status_penanganan', 'selesai')
        ->assertJsonCount(2, 'history')
        ->assertJsonPath('history.1.petugas', $secondActor->name);

    $this->postJson($url, $completion)->assertOk()->assertJsonCount(2, 'history');
    $this->postJson($url, [...$completion, 'request_id' => (string) Str::uuid()])->assertConflict();
    $this->getJson(route('sensor.follow-up.show', $otherReading))->assertJsonCount(0, 'history');
    $this->assertDatabaseHas('tindak_lanjut_sensor', ['sensor_id' => $reading, 'user_id' => $firstActor->id]);
});

it('allows precautionary disposal to be recorded even when the sensor is normal', function () {
    $reading = insertFollowUpReading('normal');

    $this->actingAs(User::factory()->create())
        ->postJson(route('sensor.follow-up.store', $reading), [
            'request_id' => (string) Str::uuid(),
            'tindakan' => [...SensorRecommendation::forStatus('normal')['required_actions'], 'tunda_konsumsi', 'buang_makanan'],
            'hasil_tindakan' => followUpResults([...SensorRecommendation::forStatus('normal')['required_actions'], 'tunda_konsumsi', 'buang_makanan']),
            'catatan' => 'Riwayat penyimpanan tidak aman meskipun sensor normal.',
            'status_penanganan' => 'selesai',
        ])->assertCreated();

    $this->assertDatabaseHas('sensor', ['id' => $reading, 'status' => 'normal']);
});

it('exposes traceable guidance without treating sensor readings as a food safety test', function (string $status) {
    $recommendation = $this->actingAs(User::factory()->create())
        ->getJson(route('sensor.follow-up.show', insertFollowUpReading($status)))
        ->assertOk()
        ->assertJsonPath('recommendation.rule_id', 'follow-up.'.$status)
        ->assertJsonPath('recommendation.rule_version', '2026-12-07.1')
        ->assertJsonCount(7, 'recommendation.references')
        ->assertJsonPath('recommendation.references.0.id', 'CATERING-2023')
        ->assertJsonPath('recommendation.references.1.id', 'CHICKEN-2024')
        ->json('recommendation');

    expect($recommendation['label'])->not->toBe('Aman')
        ->and($recommendation['limitations'])->toContain('bukan uji patogen', 'tidak dievaluasi otomatis')
        ->and($recommendation['completion_notice'])->toContain('bukan sertifikasi pangan aman')
        ->and(implode(' ', $recommendation['guidance']))->toContain('4 °C', '2 jam', '1 jam', '32,2 °C')
        ->and($recommendation['actions'])->toHaveKeys(['tunda_konsumsi', 'buang_makanan']);
})->with(['normal', 'warning', 'danger', 'unknown']);

it('requires every mandatory action for completion but allows partial progress', function (string $status, array $required) {
    $reading = insertFollowUpReading($status);
    $url = route('sensor.follow-up.store', $reading);
    $this->actingAs(User::factory()->create());

    $this->getJson(route('sensor.follow-up.show', $reading))
        ->assertJsonPath('recommendation.required_actions', $required);

    foreach ($required as $missing) {
        $this->postJson($url, [
            'request_id' => (string) Str::uuid(),
            'tindakan' => array_values(array_diff($required, [$missing])),
            'status_penanganan' => 'selesai',
        ])->assertUnprocessable()->assertJsonValidationErrors('tindakan');
    }

    $this->assertDatabaseCount('tindak_lanjut_sensor', 0);
    $this->postJson($url, [
        'request_id' => (string) Str::uuid(),
        'tindakan' => [$required[0]],
        'hasil_tindakan' => followUpResults([$required[0]]),
        'status_penanganan' => 'dalam_penanganan',
    ])->assertCreated()->assertJsonPath('history.0.action_codes', [$required[0]]);

    $this->postJson($url, [
        'request_id' => (string) Str::uuid(),
        'tindakan' => $required,
        'hasil_tindakan' => followUpResults($required),
        'status_penanganan' => 'selesai',
    ])->assertCreated()->assertJsonPath('status_penanganan', 'selesai');
})->with([
    ['normal', ['periksa_makanan', 'periksa_penyimpanan', 'ukur_suhu_pangan', 'lanjutkan_pemantauan']],
    ['warning', ['tunda_konsumsi', 'pisahkan_makanan', 'periksa_makanan', 'periksa_penyimpanan', 'ukur_suhu_pangan', 'hubungi_penanggung_jawab']],
    ['danger', ['tunda_konsumsi', 'pisahkan_makanan', 'hubungi_penanggung_jawab', 'periksa_makanan', 'periksa_penyimpanan', 'ukur_suhu_pangan']],
    ['unknown', ['tunda_konsumsi', 'periksa_sensor', 'periksa_makanan', 'periksa_penyimpanan', 'ukur_suhu_pangan', 'hubungi_penanggung_jawab']],
]);

it('requires action results and a measured temperature without changing the detection status', function () {
    $reading = insertFollowUpReading('warning');
    $url = route('sensor.follow-up.store', $reading);
    $this->actingAs(User::factory()->create());
    $payload = [
        'request_id' => (string) Str::uuid(),
        'tindakan' => ['ukur_suhu_pangan'],
        'status_penanganan' => 'dalam_penanganan',
    ];
    $this->postJson($url, $payload)->assertUnprocessable()
        ->assertJsonValidationErrors('hasil_tindakan.ukur_suhu_pangan.catatan');
    $this->postJson($url, [...$payload, 'hasil_tindakan' => ['ukur_suhu_pangan' => ['catatan' => 'Diukur dengan probe.']]])
        ->assertUnprocessable()->assertJsonValidationErrors('hasil_tindakan.ukur_suhu_pangan.suhu_c');
    $this->postJson($url, [...$payload, 'hasil_tindakan' => followUpResults(['ukur_suhu_pangan'])])
        ->assertCreated()->assertJsonPath('history.0.hasil_tindakan.ukur_suhu_pangan.suhu_c', 35.5);

    $required = SensorRecommendation::forStatus('warning')['required_actions'];
    $this->postJson($url, [
        'request_id' => (string) Str::uuid(),
        'tindakan' => $required,
        'hasil_tindakan' => followUpResults($required),
        'status_penanganan' => 'selesai',
    ])->assertCreated();
    $this->assertDatabaseHas('sensor', ['id' => $reading, 'status' => 'warning', 'nh3_ppm' => 4.22]);
    $newReading = insertFollowUpReading('danger');
    $this->getJson(route('sensor.latest', ['id' => $newReading]))->assertJsonPath('data.status', 'danger');
    $this->assertDatabaseHas('sensor', ['id' => $reading, 'status' => 'warning']);
});

it('holds unknown statuses for assessment rather than falling back to normal', function () {
    $this->actingAs(User::factory()->create())
        ->getJson(route('sensor.follow-up.show', insertFollowUpReading('invalid-status')))
        ->assertOk()
        ->assertJsonPath('recommendation.rule_id', 'follow-up.unknown')
        ->assertJsonPath('recommendation.tone', 'warning')
        ->assertJsonPath('recommendation.actions.periksa_sensor', 'Memeriksa perangkat dan mengulang pembacaan sensor');
});

it('validates allowed actions and protects follow-up routes', function () {
    $reading = insertFollowUpReading('normal');
    $url = route('sensor.follow-up.store', $reading);
    $payload = [
        'request_id' => (string) Str::uuid(),
        'tindakan' => ['nyatakan_aman'],
        'status_penanganan' => 'selesai',
    ];

    $this->getJson($url)->assertUnauthorized();
    $this->postJson($url, $payload)->assertUnauthorized();
    $this->actingAs(User::factory()->create())->postJson($url, $payload)->assertUnprocessable()
        ->assertJsonValidationErrors('tindakan.0');
    $this->postJson($url, [...$payload, 'tindakan' => []])->assertUnprocessable()
        ->assertJsonValidationErrors('tindakan');
    $this->getJson(route('sensor.follow-up.show', $reading + 1))->assertNotFound();
    $this->assertDatabaseCount('tindak_lanjut_sensor', 0);
});

it('renders the follow-up dialog and current handling status in the dashboard', function () {
    $this->withoutVite();
    $reading = insertFollowUpReading('warning');
    $this->actingAs(User::factory()->create());
    $this->postJson(route('sensor.follow-up.store', $reading), [
        'request_id' => (string) Str::uuid(),
        'tindakan' => ['periksa_makanan'],
        'hasil_tindakan' => followUpResults(['periksa_makanan']),
        'status_penanganan' => 'dalam_penanganan',
    ])->assertCreated();

    $this->get(route('dashboard'))->assertOk()
        ->assertSee('id="sensor-follow-up"', escape: false)
        ->assertSee('data-references', escape: false)
        ->assertSee('data-completion-notice', escape: false)
        ->assertSee('Simpan dan tutup tindak lanjut')
        ->assertDontSee('Optimal 30–35 °C')
        ->assertDontSee('Dalam batas normal &lt;80 ppm', escape: false)
        ->assertSee('"status_penanganan":"dalam_penanganan"', escape: false);
});

it('resolves the completed scan by its reading id and does not reuse readings on reset', function () {
    $reading = insertFollowUpReading('warning');
    insertFollowUpReading('danger');
    $scanId = (string) Str::uuid();
    $cancelledId = (string) Str::uuid();
    Cache::forever('sensor_scan_id', $cancelledId);
    Cache::forever('sensor_status', 'active');
    Cache::put('sensor_scan_result:'.$scanId, $reading, 60);

    $this->actingAs(User::factory()->create())
        ->getJson(route('sensor.status', ['scan_id' => $scanId]))->assertExactJson([
            'status' => 'inactive', 'sensor_id' => $reading,
        ]);
    $this->getJson(route('sensor.latest', ['id' => $reading]))->assertJsonPath('data.id', $reading)
        ->assertJsonPath('data.status', 'warning');
    $this->getJson(route('sensor.status', ['scan_id' => $cancelledId]))->assertJsonPath('status', 'active');
    $this->postJson(route('sensor.reset'))->assertOk();
    $this->getJson(route('sensor.status', ['scan_id' => $cancelledId]))->assertExactJson([
        'status' => 'inactive', 'sensor_id' => null,
    ]);
});

it('completes an end-to-end live scan and links the scan_id to notifications and follow-up recommendations', function () {
    $user = User::factory()->create();

    $this->partialMock(SensorController::class, function ($mock) {
        $mock->shouldAllowMockingProtectedMethods()
            ->shouldReceive('publishMqttCommand')
            ->once()
            ->with('spoilytics/sensor/control', 'START');
    });

    $toggle = $this->actingAs($user)
        ->postJson(route('sensor.toggle'), ['status' => 'active'])
        ->assertSuccessful()
        ->assertJson(['success' => true, 'status' => 'active'])
        ->json();

    expect($toggle['scan_id'])->toBeUuid()
        ->and($toggle['started_at'])->not->toBeEmpty();

    $subscriber = new MqttSubscriber;

    expect($subscriber->processMessage(json_encode([
        'nh3' => 240,
        'suhu' => 29.5,
        'kelembaban' => 71,
        'status' => 'WASPADA',
        'is_scan_finished' => false,
    ])))->toBeTrue();

    $this->getJson(route('sensor.live'))
        ->assertSuccessful()
        ->assertJson(['scanning' => true, 'nh3' => 240.0, 'status' => 'warning']);

    $this->getJson(route('sensor.status', ['scan_id' => $toggle['scan_id']]))
        ->assertExactJson(['status' => 'active', 'sensor_id' => null]);

    expect($subscriber->processMessage(json_encode([
        'nh3' => 255,
        'suhu' => 30.0,
        'kelembaban' => 72,
        'status' => 'WASPADA',
        'is_scan_finished' => true,
    ])))->toBeTrue();

    $statusResponse = $this->getJson(route('sensor.status', ['scan_id' => $toggle['scan_id']]))
        ->assertSuccessful()
        ->assertJsonPath('status', 'inactive')
        ->json();

    $sensorId = $statusResponse['sensor_id'];
    expect($sensorId)->toBeInt();

    $this->getJson(route('sensor.live'))
        ->assertExactJson(['scanning' => false]);

    $this->getJson(route('sensor.notifications'))
        ->assertSuccessful()
        ->assertJsonPath('badge_count', 1)
        ->assertJsonPath('notifications.0.kategori', 'waspada');

    $this->getJson(route('sensor.follow-up.show', $sensorId))
        ->assertSuccessful()
        ->assertJsonPath('recommendation.rule_id', 'follow-up.warning');
});
