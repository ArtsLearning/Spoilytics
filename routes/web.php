<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SensorController;
use App\Http\Controllers\SensorFollowUpController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| LANDING PAGE — Publik, semua orang bisa akses
| Jika sudah login → redirect ke dashboard (dihandle di LandingController)
|--------------------------------------------------------------------------
*/
Route::get('/', [LandingController::class, 'index'])->name('landing');

/*
|--------------------------------------------------------------------------
| AUTH — Hanya untuk tamu (belum login)
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
});

/*
|--------------------------------------------------------------------------
| PROTECTED — Wajib login
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [AuthController::class, 'dashboard'])->name('dashboard');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Profile update (AJAX)
    Route::post('/profile/username', [ProfileController::class, 'updateUsername'])->name('profile.username');
    Route::post('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    // Sensor Start/Stop Controls
    Route::post('/sensor/toggle', [SensorController::class, 'toggle'])->name('sensor.toggle');
    Route::post('/sensor/reset', [SensorController::class, 'reset'])->name('sensor.reset');
    Route::get('/sensor/status', [SensorController::class, 'getStatus'])->name('sensor.status'); // 🌟 Tetap pakai yang ini untuk AJAX polling
    Route::get('/sensor/live', [SensorController::class, 'getLive'])->name('sensor.live');
    Route::get('/sensor/latest', [SensorController::class, 'getLatest'])->name('sensor.latest');
    Route::get('/sensor/notifications', [SensorController::class, 'getNotifications'])->name('sensor.notifications');
    Route::get('/sensor/{sensorId}/tindak-lanjut', [SensorFollowUpController::class, 'show'])->whereNumber('sensorId')->name('sensor.follow-up.show');
    Route::post('/sensor/{sensorId}/tindak-lanjut', [SensorFollowUpController::class, 'store'])->whereNumber('sensorId')->name('sensor.follow-up.store');
});
