<?php

namespace App\Http\Controllers;

use App\Services\SensorRecommendation;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SensorFollowUpController extends Controller
{
    public function show(int $sensorId): JsonResponse
    {
        $sensor = DB::table('sensor')->find($sensorId);
        abort_if($sensor === null, 404);

        return response()->json([
            'recommendation' => SensorRecommendation::forStatus($sensor->status),
            'request_id' => (string) Str::uuid(),
            ...$this->history($sensorId),
        ]);
    }

    public function store(Request $request, int $sensorId): JsonResponse
    {
        $created = DB::transaction(function () use ($request, $sensorId): bool {
            $sensor = DB::table('sensor')->lockForUpdate()->find($sensorId);
            abort_if($sensor === null, 404);

            $recommendation = SensorRecommendation::forStatus($sensor->status);
            $resultRules = [];
            foreach (array_keys($recommendation['actions']) as $action) {
                $resultRules["hasil_tindakan.$action"] = ['sometimes', 'array:catatan,suhu_c'];
                $resultRules["hasil_tindakan.$action.catatan"] = ['required_with:hasil_tindakan.'.$action, 'string', 'max:1000'];
                $resultRules["hasil_tindakan.$action.suhu_c"] = ['nullable', 'numeric', 'between:-50,150'];
            }

            $data = $request->validate([
                ...$resultRules,
                'hasil_tindakan' => ['sometimes', 'array:'.implode(',', array_keys($recommendation['actions']))],
                'request_id' => ['required', 'uuid'],
                'tindakan' => ['required', 'array', 'list', 'min:1', 'max:'.count($recommendation['actions'])],
                'tindakan.*' => ['required', 'string', 'distinct', Rule::in(array_keys($recommendation['actions']))],
                'catatan' => ['nullable', 'string', 'max:1000'],
                'status_penanganan' => ['required', Rule::in(['dalam_penanganan', 'selesai'])],
            ]);

            $userId = $request->user()->getAuthIdentifier();
            $isRetry = DB::table('tindak_lanjut_sensor')
                ->where('sensor_id', $sensorId)
                ->where('user_id', $userId)
                ->where('request_id', $data['request_id'])
                ->exists();

            if ($isRetry) {
                return false;
            }

            $lastStatus = DB::table('tindak_lanjut_sensor')->where('sensor_id', $sensorId)->latest('id')->value('status_penanganan');
            abort_if($lastStatus === 'selesai', 409, 'Tindak lanjut ini sudah diselesaikan.');

            if ($data['status_penanganan'] === 'selesai' && array_diff($recommendation['required_actions'], $data['tindakan']) !== []) {
                throw ValidationException::withMessages([
                    'tindakan' => 'Selesaikan dan konfirmasi semua langkah wajib sebelum menutup tindak lanjut.',
                ]);
            }

            $results = $data['hasil_tindakan'] ?? [];
            foreach ($data['tindakan'] as $action) {
                if (trim($results[$action]['catatan'] ?? '') === '') {
                    throw ValidationException::withMessages([
                        "hasil_tindakan.$action.catatan" => 'Isi hasil pelaksanaan untuk setiap tindakan yang dikonfirmasi.',
                    ]);
                }
                if ($action === 'ukur_suhu_pangan' && ! isset($results[$action]['suhu_c'])) {
                    throw ValidationException::withMessages([
                        "hasil_tindakan.$action.suhu_c" => 'Isi suhu pangan yang diukur dengan termometer.',
                    ]);
                }
            }
            if (array_diff(array_keys($results), $data['tindakan']) !== []) {
                throw ValidationException::withMessages([
                    'hasil_tindakan' => 'Hasil hanya boleh dicatat untuk tindakan yang dikonfirmasi.',
                ]);
            }

            DB::table('tindak_lanjut_sensor')->insert([
                'sensor_id' => $sensorId,
                'user_id' => $userId,
                'request_id' => $data['request_id'],
                'tindakan' => json_encode($data['tindakan'], JSON_THROW_ON_ERROR),
                'hasil_tindakan' => json_encode($results, JSON_THROW_ON_ERROR),
                'catatan' => $data['catatan'] ?? null,
                'status_penanganan' => $data['status_penanganan'],
                'created_at' => now(),
            ]);

            return true;
        });

        return response()->json([
            'request_id' => (string) Str::uuid(),
            ...$this->history($sensorId),
        ], $created ? 201 : 200);
    }

    /**
     * @return array{status_penanganan: string, history: list<array{petugas: string, waktu: string, action_codes: list<string>, tindakan: list<string>, hasil_tindakan: array<string, array{catatan: string, suhu_c?: float|null}>, catatan: ?string, status_penanganan: string}>}
     */
    private function history(int $sensorId): array
    {
        $history = DB::table('tindak_lanjut_sensor as catatan')
            ->join('users', 'users.id', '=', 'catatan.user_id')
            ->where('catatan.sensor_id', $sensorId)
            ->orderBy('catatan.id')
            ->get(['users.name as petugas', 'catatan.created_at', 'catatan.tindakan', 'catatan.hasil_tindakan', 'catatan.catatan', 'catatan.status_penanganan'])
            ->map(fn (object $entry): array => [
                'petugas' => $entry->petugas,
                'waktu' => Carbon::parse($entry->created_at)->format('d/m/Y H:i:s'),
                'action_codes' => json_decode($entry->tindakan, true, flags: JSON_THROW_ON_ERROR),
                'tindakan' => array_map(SensorRecommendation::actionLabel(...), json_decode($entry->tindakan, true, flags: JSON_THROW_ON_ERROR)),
                'hasil_tindakan' => json_decode($entry->hasil_tindakan ?? '{}', true, flags: JSON_THROW_ON_ERROR),
                'catatan' => $entry->catatan,
                'status_penanganan' => $entry->status_penanganan,
            ]);

        return [
            'status_penanganan' => $history->last()['status_penanganan'] ?? 'belum_dicatat',
            'history' => $history->all(),
        ];
    }
}
