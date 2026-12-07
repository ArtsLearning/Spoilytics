<?php

namespace App\Services;

class SensorRecommendation
{
    private const ACTIONS = [
        'periksa_penyimpanan' => 'Memeriksa kondisi dan riwayat penyimpanan',
        'periksa_makanan' => 'Memeriksa tanda kerusakan pada makanan',
        'ukur_suhu_pangan' => 'Mengukur suhu pangan dengan termometer pangan yang sesuai',
        'periksa_sensor' => 'Memeriksa perangkat dan mengulang pembacaan sensor',
        'tunda_konsumsi' => 'Menunda konsumsi makanan',
        'pisahkan_makanan' => 'Memisahkan makanan dari stok lain',
        'hubungi_penanggung_jawab' => 'Melaporkan hasil ke penanggung jawab',
        'buang_makanan' => 'Membuang makanan',
        'lanjutkan_pemantauan' => 'Melanjutkan pemantauan',
    ];

    private const REFERENCES = [
        [
            'id' => 'WHO-2006',
            'title' => 'WHO — Five keys to safer food manual (2006)',
            'url' => 'https://www.who.int/publications/i/item/9789241594639',
            'scope' => 'Prinsip kebersihan, pemisahan pangan mentah dan matang, pemasakan, suhu penyimpanan, serta air dan bahan baku yang aman; bukan ambang NH3.',
        ],
        [
            'id' => 'FDA-2023',
            'title' => 'FDA — Are You Storing Food Safely? (2023)',
            'url' => 'https://www.fda.gov/consumers/consumer-updates/are-you-storing-food-safely',
            'scope' => 'Pangan yang memerlukan pendinginan: suhu kulkas, batas waktu di luar pendinginan, dan keterbatasan pemeriksaan tampilan atau bau.',
        ],
        [
            'id' => 'MAVANI-2024',
            'title' => 'Mavani et al. (2024) — Determining food safety in canned food using fuzzy logic based on sulphur dioxide, benzoic acid and sorbic acid concentration',
            'url' => 'https://doi.org/10.1016/j.heliyon.2024.e26273',
            'scope' => 'Preseden metode IF–THEN yang dapat dijelaskan dan berbasis regulasi. Studi fuzzy pada pengawet pangan kaleng, bukan validasi aturan diskret aplikasi atau ambang NH3.',
        ],
        [
            'id' => 'DUAN-2023',
            'title' => 'Duan et al. (2023) — Implementation of the HACCP System for Apple Juice Concentrate Based on Patulin Prevention and Control',
            'url' => 'https://doi.org/10.3390/foods12040786',
            'scope' => 'Bagian 3.5–3.6 dan Tabel 2 menghubungkan pemantauan, tindakan korektif, penanggung jawab, dan catatan. Batas patulin pada konsentrat jus apel tidak berlaku untuk NH3.',
        ],
        [
            'id' => 'ELMOUGY-2023',
            'title' => 'El-Mougy et al. (2023) — Hazard Analysis and Critical Control Point (HACCP) Application to Dry-Cured Pastrami in Egyptian Pastrami Factories',
            'url' => 'https://doi.org/10.3390/foods12152927',
            'scope' => 'Tabel 4 menghubungkan batas kritis, pemantauan, tindakan korektif, verifikasi, dan pencatatan untuk pastrami. Mendukung struktur alur, bukan batas keamanan universal.',
        ],
    ];

    public static function normalizeStatus(mixed $status): string
    {
        return match (is_string($status) ? strtolower(trim($status)) : '') {
            'normal', 'aman' => 'normal',
            'warning', 'waspada' => 'warning',
            'danger', 'bahaya' => 'danger',
            default => 'unknown',
        };
    }

    /**
     * @return array{
     *     label: string, tone: string, headline: string, steps: list<string>, actions: array<string, string>,
     *     rule_id: string, rule_version: string, rationale: string, limitations: string, completion_notice: string,
     *     guidance: list<string>, references: list<array{id: string, title: string, url: string, scope: string}>
     * }
     */
    public static function forStatus(?string $status): array
    {
        $normalizedStatus = self::normalizeStatus($status);

        [$label, $tone, $headline, $steps, $actions] = match ($normalizedStatus) {
            'normal' => [
                'Normal (sensor)', 'normal', 'Tidak ada peringatan perangkat; keamanan pangan belum dipastikan',
                [
                    'Periksa jenis pangan, petunjuk penyimpanan, serta riwayat waktu dan suhu sebelum penyajian. Pembacaan normal tidak menggantikan pemeriksaan ini. [FDA-2023]',
                    'Lanjutkan pemantauan, jaga kebersihan, dan pisahkan pangan mentah dari pangan matang. [WHO-2006]',
                ],
                ['lanjutkan_pemantauan', 'periksa_penyimpanan', 'periksa_makanan', 'ukur_suhu_pangan', 'tunda_konsumsi', 'pisahkan_makanan', 'hubungi_penanggung_jawab', 'buang_makanan'],
            ],
            'warning' => [
                'Waspada (sensor)', 'warning', 'Tahan penyajian sementara dan periksa penyimpanan',
                [
                    'Sebagai tindakan kehati-hatian aplikasi, tunda konsumsi atau distribusi dan pisahkan pangan yang diperiksa dari stok siap saji. Jangan mencicipi untuk menguji keamanan.',
                    'Periksa tanda kerusakan, riwayat waktu dan suhu, serta ukur suhu pangan dengan termometer pangan yang sesuai. Bau atau tampilan normal tidak membuktikan keamanan. [FDA-2023]',
                    'Laporkan hasil kepada penanggung jawab untuk keputusan penanganan sesuai SOP. Jangan melepas pangan hanya karena pembacaan ulang menjadi normal.',
                ],
                ['tunda_konsumsi', 'periksa_makanan', 'periksa_penyimpanan', 'ukur_suhu_pangan', 'pisahkan_makanan', 'hubungi_penanggung_jawab', 'buang_makanan'],
            ],
            'danger' => [
                'Bahaya (sensor)', 'danger', 'Jangan sajikan; pisahkan dan laporkan untuk penilaian',
                [
                    'Sebagai tindakan kehati-hatian aplikasi, hentikan penyajian atau distribusi pangan yang diperiksa, pisahkan dan beri tanda agar tidak digunakan. Jangan mencicipinya.',
                    'Segera laporkan kepada penanggung jawab. Catat riwayat penyimpanan dan hasil pemeriksaan; status perangkat saja tidak membuktikan keberadaan patogen atau menentukan pembuangan otomatis.',
                    'Jika pangan tampak rusak, riwayat penyimpanan tidak aman, atau keamanannya diragukan, jangan dikonsumsi dan buang sesuai SOP. [FDA-2023]',
                ],
                ['tunda_konsumsi', 'pisahkan_makanan', 'periksa_penyimpanan', 'ukur_suhu_pangan', 'hubungi_penanggung_jawab', 'buang_makanan'],
            ],
            default => [
                'Tidak diketahui', 'warning', 'Data belum dapat dinilai; jangan anggap pangan aman',
                [
                    'Sebagai tindakan kehati-hatian aplikasi, tunda penyajian sampai penanggung jawab menilai keamanan berdasarkan riwayat penyimpanan dan pemeriksaan pangan, bukan hanya hasil sensor.',
                    'Periksa perangkat dan ulangi pengukuran. Jangan gunakan pembacaan yang tidak dikenal sebagai dasar menyatakan pangan aman.',
                    'Periksa kondisi pangan serta riwayat waktu dan suhu tanpa mencicipi. Bila keamanannya diragukan, jangan dikonsumsi. [FDA-2023]',
                ],
                ['tunda_konsumsi', 'periksa_sensor', 'periksa_makanan', 'periksa_penyimpanan', 'ukur_suhu_pangan', 'hubungi_penanggung_jawab', 'buang_makanan'],
            ],
        };

        return [
            'label' => $label,
            'tone' => $tone,
            'headline' => $headline,
            'steps' => $steps,
            'actions' => array_intersect_key(self::ACTIONS, array_flip($actions)),
            'rule_id' => 'follow-up.'.$normalizedStatus,
            'rule_version' => '2026-12-06.1',
            'rationale' => 'Aturan IF–THEN aplikasi memilih langkah kehati-hatian dari status perangkat yang tersimpan. MAVANI-2024 memberi preseden inferensi fuzzy berbasis aturan; DUAN-2023 dan ELMOUGY-2023 mendukung alur pemantauan, tindakan korektif, verifikasi, dan pencatatan. Aplikasi ini memakai aturan diskret, bukan fuzzy. Pedoman mendukung isi panduan; pemetaan status ke tindakan adalah rancangan aplikasi yang masih memerlukan validasi ahli.',
            'limitations' => 'NH3, suhu sensor, dan kelembapan bukan uji patogen atau jaminan layak konsumsi. Suhu sensor belum tentu suhu inti pangan. Jenis pangan dan lama penyimpanan belum dicatat oleh sistem, sehingga batas waktu–suhu tidak dievaluasi otomatis. Ambang NH3 perangkat bukan standar WHO/FDA yang telah divalidasi.',
            'completion_notice' => 'Centang hanya tindakan yang sudah dilakukan. Status selesai berarti pencatatan tindak lanjut ditutup, bukan sertifikasi pangan aman atau izin penyajian.',
            'guidance' => [
                'Panduan berlaku juga saat sensor normal: jangan gunakan tampilan, bau, atau rasa sebagai bukti keamanan. Jangan mencicipi pangan yang diragukan; bila tampak rusak atau keamanannya diragukan, jangan dikonsumsi dan buang sesuai SOP. [FDA-2023]',
                'Untuk pangan yang memerlukan pendinginan, termasuk sisa makanan: simpan kulkas pada 4 °C atau lebih rendah dan periksa dengan termometer kulkas. Ini bukan ambang suhu sensor untuk semua jenis pangan. [FDA-2023]',
                'Untuk pangan yang memerlukan pendinginan: masukkan ke pendinginan dalam 2 jam; batasnya 1 jam bila suhu udara sekitar lebih dari 32,2 °C (90 °F). Bila batas terlampaui, jangan dikonsumsi dan buang sesuai SOP. Riwayat waktu harus diperiksa petugas, bukan disimpulkan dari satu pembacaan. [FDA-2023]',
                'Jaga kebersihan, pisahkan mentah dan matang, masak dengan saksama, pertahankan suhu yang aman, serta gunakan air dan bahan baku yang aman. Terapkan SOP khusus jenis pangan; panduan ini bukan sertifikasi kepatuhan WHO, BGN, atau HACCP. [WHO-2006]',
            ],
            'references' => self::REFERENCES,
        ];
    }

    public static function actionLabel(string $action): string
    {
        return self::ACTIONS[$action] ?? $action;
    }
}
