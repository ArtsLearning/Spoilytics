<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $sensorIdType = preg_replace('/\(\d+\)/', '', Schema::getColumnType('sensor', 'id', true));

        Schema::create('tindak_lanjut_sensor', function (Blueprint $table) use ($sensorIdType) {
            $table->id();
            match ($sensorIdType) {
                'int', 'integer' => $table->integer('sensor_id'),
                'int unsigned', 'integer unsigned' => $table->unsignedInteger('sensor_id'),
                'bigint' => $table->bigInteger('sensor_id'),
                default => $table->unsignedBigInteger('sensor_id'),
            };
            $table->foreign('sensor_id')->references('id')->on('sensor')->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->uuid('request_id');
            $table->json('tindakan');
            $table->text('catatan')->nullable();
            $table->string('status_penanganan', 20);
            $table->timestamp('created_at');
            $table->index(['sensor_id', 'id']);
            $table->unique(['sensor_id', 'user_id', 'request_id'], 'tindak_lanjut_sensor_request_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tindak_lanjut_sensor');
    }
};
