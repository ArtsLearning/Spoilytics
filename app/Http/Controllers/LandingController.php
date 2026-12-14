<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;

class LandingController extends Controller
{
    /**
     * Tampilkan halaman landing page.
     * Jika sudah login, redirect langsung ke dashboard.
     */
    public function index()
    {
        if (auth()->check()) {
            return redirect()->route('dashboard');
        }

        $latestSensor = DB::table('sensor')
            ->orderBy('tanggal_waktu', 'desc')
            ->first();

        return view('landing', compact('latestSensor'));
    }
}
