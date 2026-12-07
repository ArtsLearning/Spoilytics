<?php

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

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
        'catatan' => 'Menunggu penanggung jawab',
        'status_penanganan' => 'dalam_penanganan',
        'user_id' => $secondActor->id,
        'sensor_id' => $otherReading,
    ];
    $completion = [
        'request_id' => (string) Str::uuid(),
        'tindakan' => ['buang_makanan'],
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
            'tindakan' => ['tunda_konsumsi', 'buang_makanan'],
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
        ->assertJsonPath('recommendation.rule_version', '2026-12-06.1')
        ->assertJsonCount(5, 'recommendation.references')
        ->assertJsonPath('recommendation.references.0.id', 'WHO-2006')
        ->assertJsonPath('recommendation.references.1.id', 'FDA-2023')
        ->json('recommendation');

    expect($recommendation['label'])->not->toBe('Aman')
        ->and($recommendation['limitations'])->toContain('bukan uji patogen', 'tidak dievaluasi otomatis')
        ->and($recommendation['completion_notice'])->toContain('bukan sertifikasi pangan aman')
        ->and(implode(' ', $recommendation['guidance']))->toContain('4 °C', '2 jam', '1 jam', '32,2 °C')
        ->and($recommendation['actions'])->toHaveKeys(['tunda_konsumsi', 'buang_makanan']);
})->with(['normal', 'warning', 'danger', 'unknown']);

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
