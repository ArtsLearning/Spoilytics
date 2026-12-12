<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class NotifikasiService
{
    /**
     * @return array{judul: string, pesan: string, kategori: string}
     */
    public static function buildContent(float $nh3, float $suhu, float $kelembaban, string $status): array
    {
        $detail = sprintf(
            'Gas: %s ppm · Suhu: %s°C · Kelembaban: %s%%',
            rtrim(rtrim(number_format($nh3, 2, '.', ''), '0'), '.'),
            rtrim(rtrim(number_format($suhu, 1, '.', ''), '0'), '.'),
            rtrim(rtrim(number_format($kelembaban, 1, '.', ''), '0'), '.'),
        );

        return match ($status) {
            'danger' => [
                'judul' => 'PERINGATAN BERBAHAYA',
                'pesan' => "Kadar gas melampaui batas aman! {$detail}",
                'kategori' => 'bahaya',
            ],
            'warning' => [
                'judul' => 'PERINGATAN WASPADA',
                'pesan' => "Peningkatan kadar gas pada ruang penyimpanan. {$detail}",
                'kategori' => 'waspada',
            ],
            default => [
                'judul' => 'SISTEM AMAN',
                'pesan' => "Semua parameter dalam batas normal. {$detail}",
                'kategori' => 'aman',
            ],
        };
    }

    public static function createFromSensor(
        int $sensorId,
        float $nh3,
        float $suhu,
        float $kelembaban,
        string $status,
        mixed $tanggalWaktu = null,
        string $sumber = 'Sensor A1'
    ): void {
        $content = self::buildContent($nh3, $suhu, $kelembaban, $status);
        $waktu = $tanggalWaktu
            ? Carbon::parse($tanggalWaktu, config('app.timezone'))
            : now();

        DB::table('notifikasi')->insert([
            'sensor_id' => $sensorId,
            'judul' => $content['judul'],
            'pesan' => $content['pesan'],
            'kategori' => $content['kategori'],
            'sumber' => $sumber,
            'tanggal_waktu' => $waktu,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
