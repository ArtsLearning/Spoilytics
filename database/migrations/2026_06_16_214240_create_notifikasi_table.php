<?php

use App\Services\NotifikasiService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifikasi', function (Blueprint $table) {
            $table->id();

            // Foreign key ke tabel sensor
            $table->foreignId('sensor_id')
                ->constrained('sensor')
                ->cascadeOnDelete();

            $table->string('judul');
            $table->text('pesan');
            $table->string('kategori');
            $table->string('sumber')->default('Sensor A1');
            $table->timestamp('tanggal_waktu');
            $table->timestamps();

            $table->index('kategori');
            $table->index('tanggal_waktu');
        });

        // Generate notifikasi dari data sensor yang sudah ada
        if (Schema::hasTable('sensor')) {
            DB::table('sensor')
                ->orderBy('id')
                ->get()
                ->each(function ($sensor) {
                    NotifikasiService::createFromSensor(
                        (int) $sensor->id,
                        (float) $sensor->nh3_ppm,
                        (float) $sensor->suhu_c,
                        (float) $sensor->kelembaban,
                        (string) $sensor->status,
                        $sensor->tanggal_waktu
                    );
                });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('notifikasi');
    }
};