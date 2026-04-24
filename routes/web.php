<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\LandingController;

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
    Route::get('/login',  [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
});

/*
|--------------------------------------------------------------------------
| PROTECTED — Wajib login
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [AuthController::class, 'dashboard'])->name('dashboard');
    Route::post('/logout',   [AuthController::class, 'logout'])->name('logout');

    // Profile update (AJAX)
    Route::post('/profile/username', [ProfileController::class, 'updateUsername'])->name('profile.username');
    Route::post('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
});