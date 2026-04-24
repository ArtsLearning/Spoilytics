<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * Tampilkan halaman dashboard.
     * Data sensor bisa ditambahkan di sini dari model / DB.
     */
    public function index()
    {
        // Contoh: kirim data sensor dari DB ke view
        // $sensorData = \App\Models\SensorReading::latest()->take(10)->get();
        // return view('dashboard', compact('sensorData'));

        return view('dashboard');
    }
}