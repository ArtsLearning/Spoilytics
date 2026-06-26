<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard — Spoilytics</title>
    @vite(['resources/css/app.css', 'resources/css/dashboard.css', 'resources/js/app.js'])
    <meta name="csrf-token" content="{{ csrf_token() }}">
</head>
<body>

@php
    $sensorRows = \Illuminate\Support\Facades\DB::table('sensor')
        ->orderBy('tanggal_waktu', 'desc')
        ->get();

    $latestSensor = $sensorRows->first();

    $totalWarning = $sensorRows
        ->whereIn('status', ['warning', 'danger'])
        ->count();

    $sensorJson = $sensorRows->map(function ($row) {
        return [
            'date' => \Carbon\Carbon::parse($row->tanggal_waktu, config('app.timezone'))->format('d/m/Y H:i:s'),
            'nh3' => (float) $row->nh3_ppm,
            'temp' => (float) $row->suhu_c,
            'hum' => (float) $row->kelembaban,
            'status' => $row->status,
        ];
    })->values();

    $notifRows = \Illuminate\Support\Facades\DB::table('notifikasi')
        ->orderBy('tanggal_waktu', 'desc')
        ->get();

    $notifBadgeCount = $notifRows
        ->whereIn('kategori', ['waspada', 'bahaya'])
        ->count();

    $sensorStatus = \Illuminate\Support\Facades\Cache::get('sensor_status', 'inactive');
@endphp

<canvas id="bg"></canvas>

<!-- ══════════════ MOBILE TOP NAVBAR ══════════════ -->
<div class="mobile-navbar">
    <div class="mob-logo">
        <a href="{{ route('landing') }}" style="display:block; text-decoration:none;">
            <img src="{{ asset('images/logo_white.png') }}" alt="Spoilytics">
        </a>
    </div>

    <!-- Dropdown trigger -->
    <div class="mob-menu-btn" id="mob-menu-btn" onclick="toggleMobMenu()">
        <svg id="mob-menu-icon" viewBox="0 0 24 24">
            <line x1="3" y1="6"  x2="21" y2="6"/>
            <line x1="3" y1="12" x2="21" y2="12"/>
            <line x1="3" y1="18" x2="21" y2="18"/>
        </svg>
        <div class="mob-badge">{{ $notifBadgeCount }}</div>
    </div>
</div>

<!-- Overlay klik luar -->
<div class="mob-overlay" id="mob-overlay" onclick="closeMobMenu()"></div>

<!-- ── DROPDOWN ── -->
<div class="mob-dropdown" id="mob-dropdown">

    <!-- User / Profile -->
    <div class="mob-dd-user" onclick="closeMobMenu(); openProfile();">
        <div class="mob-dd-avatar" id="mob-init">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</div>
        <div class="mob-dd-info">
            <div class="mob-dd-name" id="mob-name">{{ auth()->user()->name }}</div>
            <div class="mob-dd-role">Administrator</div>
        </div>
        <svg class="mob-dd-edit" viewBox="0 0 24 24">
            <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
            <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
        </svg>
    </div>

    <!-- Nav links -->
    <div class="mob-dd-section">
        <div class="mob-dd-label">Navigasi</div>

        <a href="#" class="mob-dd-item active" id="mob-nav-dashboard"
           onclick="showPage('dashboard', this); closeMobMenu(); return false;">
            <svg class="mob-dd-icon" viewBox="0 0 24 24">
                <rect x="3" y="3" width="7" height="7" rx="1"/>
                <rect x="14" y="3" width="7" height="7" rx="1"/>
                <rect x="3" y="14" width="7" height="7" rx="1"/>
                <rect x="14" y="14" width="7" height="7" rx="1"/>
            </svg>
            Dashboard
        </a>

        <a href="#" class="mob-dd-item" id="mob-nav-notifikasi"
           onclick="showPage('notifikasi', this); closeMobMenu(); return false;">
            <svg class="mob-dd-icon" viewBox="0 0 24 24">
                <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/>
                <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
            </svg>
            Notifikasi
            @if($notifBadgeCount > 0)
            <span class="mob-notif-badge">{{ $notifBadgeCount }}</span>
            @endif
        </a>

        <a href="#" class="mob-dd-item" id="mob-nav-datasensor"
           onclick="showPage('datasensor', this); closeMobMenu(); return false;">
            <svg class="mob-dd-icon" viewBox="0 0 24 24">
                <polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>
            </svg>
            Data Sensor
        </a>
    </div>

    <div class="mob-dd-sep"></div>

    <!-- Logout -->
    <div class="mob-dd-section" style="padding-top:4px">
        <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button type="submit" class="mob-dd-logout">
                <svg viewBox="0 0 24 24">
                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                    <polyline points="16 17 21 12 16 7"/>
                    <line x1="21" y1="12" x2="9" y2="12"/>
                </svg>
                Logout
            </button>
        </form>
    </div>

</div>

<!-- ══════════════ DESKTOP SIDEBAR ══════════════ -->
<nav class="sidebar" id="sidebar">
    <a href="{{ route('landing') }}" class="sb-brand" style="text-decoration:none;">
        <img src="{{ asset('images/logo_white.png') }}" alt="SP">
        <span class="sb-brand-text">SPOILYTICS</span>
    </a>

    <div class="sb-nav">
        <a href="#" class="sb-item active" onclick="showPage('dashboard',this); return false;">
            <svg class="sb-icon" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
            Dashboard
            <div class="sb-dot" style="margin-left:auto"></div>
        </a>
        <a href="#" class="sb-item" onclick="showPage('notifikasi',this); return false;">
            <svg class="sb-icon" viewBox="0 0 24 24"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
            Notifikasi
            @if($notifBadgeCount > 0)
            <span style="margin-left:auto;background:rgba(255,82,82,0.2);color:#FF5252;font-size:.65rem;font-weight:700;padding:2px 7px;border-radius:20px;border:1px solid rgba(255,82,82,0.3)">{{ $notifBadgeCount }}</span>
            @endif
        </a>
        <a href="#" class="sb-item" onclick="showPage('datasensor',this); return false;">
            <svg class="sb-icon" viewBox="0 0 24 24"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
            Data Sensor
        </a>
    </div>

    <div class="sb-bottom">
        <div class="sb-profile" onclick="openProfile()">
            <div class="sb-avatar" id="sb-init">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</div>
            <div class="sb-profile-info">
                <div class="sb-profile-name" id="sb-name">{{ auth()->user()->name }}</div>
                <div class="sb-profile-role">Admin</div>
            </div>
            <svg class="sb-profile-edit" viewBox="0 0 24 24"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
        </div>

        <form action="{{ route('logout') }}" method="POST" class="logout-form">
            @csrf
            <button type="submit" class="logout-btn">
                <svg style="width:15px;height:15px;stroke:currentColor;fill:none;stroke-width:2;stroke-linecap:round;" viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                Logout
            </button>
        </form>
    </div>
</nav>

<!-- ══════════════ MAIN ══════════════ -->
<main class="main">

    <!-- PAGE: DASHBOARD -->
    <div class="page active" id="page-dashboard">
        <div class="page-header">
            <div>
                <div class="page-title">Food Monitoring</div>
                <div class="page-sub">Real-time sensor analytics &amp; monitoring</div>
                <div style="margin-top: 14px;">
                    <button id="btn-toggle-monitor" class="monitor-btn-large {{ $sensorStatus === 'active' ? 'active' : 'inactive' }}" onclick="toggleMonitor()" {{ $sensorStatus === 'active' ? 'disabled' : '' }}>
                        <span class="monitor-dot"></span>
                        <span class="monitor-btn-text">
                            @if($sensorStatus === 'active')
                                MEMINDAI MAKANAN...
                            @else
                                MULAI MONITORING MAKANAN
                            @endif
                        </span>
                    </button>
                </div>
            </div>
            <div class="page-date" id="live-time">--/--/---- --:--</div>
        </div>

        <div class="status-bar">
            <div class="status-dot"></div>
            <div class="status-text" id="status-food-text">
                @php
                    if (($latestSensor->status ?? 'normal') === 'danger') {
                        $statusLabel = 'BAHAYA';
                        $statusDesc = 'Kadar Gas Berbahaya, Makanan Tidak Layak Dikonsumsi';
                    } elseif (($latestSensor->status ?? 'normal') === 'warning') {
                        $statusLabel = 'WASPADA';
                        $statusDesc = 'Kadar Gas Mulai Meningkat, Perlu Pemeriksaan';
                    } else {
                        $statusLabel = 'AMAN';
                        $statusDesc = 'Kadar Gas Normal, Makanan Layak Dikonsumsi';
                    }
                @endphp

                <b>STATUS MAKANAN : {{ $statusLabel }}</b> — {{ $statusDesc }}
            </div>
            <div class="status-time" id="status-time">--/--/---- --:--</div>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-label">Gas Amonia / NH3</div>
                <div><span class="stat-value" id="val-nh3">{{ $latestSensor->nh3_ppm ?? '-' }}</span><span class="stat-unit">ppm</span></div>
                <div class="stat-change">Dalam batas normal &lt;80 ppm</div>
            </div>
            <div class="stat-card green">
                <div class="stat-label">Suhu Ruangan</div>
                <div><span class="stat-value" id="val-temp">{{ $latestSensor->suhu_c ?? '-' }}</span><span class="stat-unit">°C</span></div>
                <div class="stat-change">Optimal 30–35 °C</div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Kelembaban</div>
                <div><span class="stat-value" id="val-hum">{{ $latestSensor->kelembaban ?? '-' }}</span><span class="stat-unit">%</span></div>
                <div class="stat-change">Kelembaban relatif</div>
            </div>
            <div class="stat-card yellow">
                <div class="stat-label">Total Peringatan</div>
                <div><span class="stat-value" id="val-warning">{{ $totalWarning }}</span></div>
                <div class="stat-change">Perlu perhatian</div>
            </div>
        </div>

        <div class="charts-grid">
            <div class="chart-card">
                <div class="chart-header">
                    <div class="chart-title">Tren Gas Amonia (NH3)</div>
                    <div class="chart-legend">
                        <div class="legend-item"><div class="legend-dot" style="background:#42A5F5"></div>NH3</div>
                        <div class="legend-item"><div class="legend-dot" style="background:#00E676"></div>Batas</div>
                    </div>
                </div>
                <canvas class="chart" id="chart-gas"></canvas>
            </div>
            <div class="chart-card">
                <div class="chart-header">
                    <div class="chart-title">Tren Suhu &amp; Kelembaban</div>
                    <div class="chart-legend">
                        <div class="legend-item"><div class="legend-dot" style="background:#FFD740"></div>Suhu</div>
                        <div class="legend-item"><div class="legend-dot" style="background:#00B4D8"></div>Kelembaban</div>
                    </div>
                </div>
                <canvas class="chart" id="chart-temp"></canvas>
            </div>
        </div>

        <div class="table-card">
            <div class="table-header">
                <div class="table-title">Data Sensor Terbaru</div>
                <div class="table-badge">Live data</div>
            </div>
            <table>
                <thead><tr><th>Tanggal</th><th>NH3 (ppm)</th><th>Suhu (°C)</th><th>Kelembaban (%)</th><th>Status</th></tr></thead>
                <tbody id="dashboard-table"></tbody>
            </table>
        </div>
    </div>

    <!-- PAGE: NOTIFIKASI -->
    <div class="page" id="page-notifikasi">
        <div class="page-header">
            <div>
                <div class="page-title">Notifikasi Sistem</div>
                <div class="page-sub">Peringatan dan informasi sensor terkini</div>
            </div>
        </div>

        <div class="notif-tabs">
            <button class="notif-tab active" onclick="filterNotif('semua',this)">Semua</button>
            <button class="notif-tab" onclick="filterNotif('peringatan',this)">Peringatan</button>
            <button class="notif-tab" onclick="filterNotif('aman',this)">Aman</button>
            <button class="notif-tab" onclick="filterNotif('waspada',this)">Waspada</button>
            <button class="notif-tab" onclick="filterNotif('bahaya',this)">Bahaya</button>
        </div>

        <div class="notif-list" id="notif-list">
            @forelse($notifRows as $notif)
                @php
                    $itemClass = match ($notif->kategori) {
                        'bahaya' => 'danger-item',
                        'waspada' => 'warning-item',
                        default => 'info-item',
                    };
                    $iconClass = match ($notif->kategori) {
                        'bahaya' => 'dan-icon',
                        'waspada' => 'warn-icon',
                        default => 'inf-icon',
                    };
                    $typeClass = match ($notif->kategori) {
                        'bahaya' => 'dan',
                        'waspada' => 'warn',
                        default => 'inf',
                    };
                    $iconStroke = match ($notif->kategori) {
                        'bahaya' => '#FF5252',
                        'waspada' => '#FFD740',
                        default => '#42A5F5',
                    };
                    $notifDate = \Carbon\Carbon::parse($notif->tanggal_waktu, config('app.timezone'))->format('d/m/Y H:i:s');
                @endphp
                <div class="notif-item {{ $itemClass }}" data-cat="{{ $notif->kategori }}">
                    <div class="notif-icon {{ $iconClass }}">
                        @if($notif->kategori === 'bahaya')
                            <svg style="stroke:{{ $iconStroke }}" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                        @elseif($notif->kategori === 'waspada')
                            <svg style="stroke:{{ $iconStroke }}" viewBox="0 0 24 24"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                        @else
                            <svg style="stroke:{{ $iconStroke }}" viewBox="0 0 24 24"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                        @endif
                    </div>
                    <div style="flex:1">
                        <div class="notif-type {{ $typeClass }}">{{ $notif->judul }}</div>
                        <div class="notif-msg">{{ $notif->pesan }}</div>
                        <div class="notif-meta"><span>{{ $notifDate }}</span><span>{{ $notif->sumber }}</span></div>
                    </div>
                </div>
            @empty
                <div class="notif-item info-item">
                    <div class="notif-icon inf-icon">
                        <svg style="stroke:#42A5F5" viewBox="0 0 24 24"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                    </div>
                    <div style="flex:1">
                        <div class="notif-type inf">BELUM ADA NOTIFIKASI</div>
                        <div class="notif-msg">Notifikasi akan muncul otomatis saat data sensor masuk.</div>
                    </div>
                </div>
            @endforelse
        </div>
    </div>

    <!-- PAGE: DATA SENSOR -->
    <div class="page" id="page-datasensor">
        <div class="page-header">
            <div>
                <div class="page-title">Data Sensor</div>
                <div class="page-sub">Riwayat pembacaan sensor lengkap</div>
            </div>
            <span style="font-size:.72rem;color:var(--c-muted-light);background:var(--c-card-surface);border:1px solid var(--c-card-border);padding:5px 12px;border-radius:8px;letter-spacing:.05em;white-space:nowrap">{{ $sensorRows->count() }} data</span>
        </div>

        <div class="sensor-toolbar">
            <div class="search-wrap">
                <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                <input type="text" class="sensor-search" placeholder="Cari data sensor..." id="sensor-search" oninput="filterSensor(this.value)">
            </div>
            <div class="sensor-filter-wrap">
                <div class="sensor-filter" onclick="toggleSensorFilterDropdown(event)">
                    <svg viewBox="0 0 24 24"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/></svg>
                    <span id="active-filter-label">Filter</span>
                </div>
                <div class="sensor-filter-dropdown" id="sensor-filter-dropdown">
                    <div class="filter-opt active" onclick="setSensorStatusFilter('semua', 'Filter', this)">Semua Status</div>
                    <div class="filter-opt" onclick="setSensorStatusFilter('normal', 'Aman', this)">● Normal / Aman</div>
                    <div class="filter-opt" onclick="setSensorStatusFilter('warning', 'Waspada', this)">⚠ Waspada</div>
                    <div class="filter-opt" onclick="setSensorStatusFilter('danger', 'Bahaya', this)">✕ Bahaya</div>
                </div>
            </div>
        </div>

        <div class="table-card" style="overflow-x:auto">
            <table>
                <thead><tr><th>#</th><th>Tanggal &amp; Waktu</th><th>NH3</th><th>Suhu</th><th>Kelembaban</th><th>Status</th></tr></thead>
                <tbody id="sensor-table"></tbody>
            </table>
        </div>
    </div>

</main>

<!-- PROFILE POPUP -->
<div class="overlay" id="overlay" onclick="closeProfileOutside(event)">
    <div class="profile-popup">
        <div class="popup-head">
            <div class="popup-avatar" id="pop-init">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</div>
            <div class="popup-head-info">
                <div class="popup-head-name" id="pop-name">{{ auth()->user()->name }}</div>
                <div class="popup-head-role">Administrator</div>
            </div>
            <button class="popup-close" onclick="closeProfile()">✕</button>
        </div>
        <div class="popup-body">
            <div class="popup-tabs">
                <button class="popup-tab active" onclick="switchTab('username',this)">Ubah Username</button>
                <button class="popup-tab" onclick="switchTab('password',this)">Ubah Password</button>
            </div>
            <div class="popup-panel active" id="tab-username">
                <div class="pop-field">
                    <label>Username Saat Ini</label>
                    <div class="pop-input-wrap">
                        <svg viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                        <input class="pop-input" type="text" id="cur-username" value="{{ auth()->user()->name }}" readonly style="color:var(--c-muted)">
                    </div>
                </div>
                <div class="pop-field">
                    <label>Username Baru</label>
                    <div class="pop-input-wrap">
                        <svg viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                        <input class="pop-input" type="text" id="new-username" placeholder="Masukkan username baru...">
                    </div>
                    <div class="pop-hint">Minimal 3 karakter, hanya huruf, angka, dan underscore.</div>
                </div>
                <button class="pop-save" onclick="saveUsername()">SIMPAN USERNAME</button>
                <div class="pop-alert" id="alert-username"></div>
            </div>
            <div class="popup-panel" id="tab-password">
                <div class="pop-field">
                    <label>Password Lama</label>
                    <div class="pop-input-wrap">
                        <svg viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                        <input class="pop-input" type="password" id="old-password" placeholder="Password saat ini...">
                    </div>
                </div>
                <div class="pop-field">
                    <label>Password Baru</label>
                    <div class="pop-input-wrap">
                        <svg viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                        <input class="pop-input" type="password" id="new-password" placeholder="Password baru..." oninput="checkStrength(this.value)">
                    </div>
                    <div class="pop-strength">
                        <div class="strength-bar" id="s1"></div><div class="strength-bar" id="s2"></div>
                        <div class="strength-bar" id="s3"></div><div class="strength-bar" id="s4"></div>
                    </div>
                    <div class="pop-hint" id="strength-label">Masukkan password untuk cek kekuatan</div>
                </div>
                <div class="pop-field">
                    <label>Konfirmasi Password Baru</label>
                    <div class="pop-input-wrap">
                        <svg viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                        <input class="pop-input" type="password" id="confirm-password" placeholder="Ulangi password baru...">
                    </div>
                </div>
                <button class="pop-save" onclick="savePassword()">SIMPAN PASSWORD</button>
                <div class="pop-alert" id="alert-password"></div>
            </div>
        </div>
    </div>
</div>

<!-- MONITORING SUCCESS POPUP -->
<div id="monitoring-popup" class="monitoring-popup">
    <div class="popup-icon">✓</div>
    <div class="popup-content">
        <div class="popup-title">Monitoring Berhasil</div>
        <div class="popup-desc">Data sensor terbaru telah diterima dan diperbarui.</div>
    </div>
</div>

<script>
/* ── Wave canvas ── */
(function(){
    const cv=document.getElementById('bg'),ctx=cv.getContext('2d');
    let W,H,f=0;
    const WV=[
        {y:.72,amp:.06,freq:1.3,spd:.30,ph:0.0,r:21,g:101,b:192,a:.50},
        {y:.76,amp:.05,freq:1.8,spd:.45,ph:1.1,r:13,g:71,b:161,a:.38},
        {y:.80,amp:.04,freq:2.2,spd:.58,ph:2.3,r:66,g:165,b:245,a:.24},
        {y:.84,amp:.03,freq:2.8,spd:.72,ph:0.7,r:0,g:180,b:216,a:.18},
        {y:.66,amp:.04,freq:1.0,spd:.22,ph:3.0,r:25,g:118,b:210,a:.15},
    ];
    function resize(){W=cv.width=window.innerWidth;H=cv.height=window.innerHeight;}
    resize();window.addEventListener('resize',resize);
    (function draw(){
        f++;const t=f*.012;
        ctx.clearRect(0,0,W,H);
        const bg=ctx.createLinearGradient(0,0,0,H);
        bg.addColorStop(0,'#030c1c');bg.addColorStop(1,'#030a18');
        ctx.fillStyle=bg;ctx.fillRect(0,0,W,H);
        const bl=ctx.createRadialGradient(W*.1,H*.5,0,W*.1,H*.5,W*.55);
        bl.addColorStop(0,'rgba(21,101,192,0.22)');bl.addColorStop(1,'transparent');
        ctx.fillStyle=bl;ctx.fillRect(0,0,W,H);
        for(const w of WV){
            ctx.beginPath();ctx.moveTo(0,H);
            for(let x=0;x<=W;x++){const nx=x/W;const y=w.y*H+Math.sin(nx*Math.PI*2*w.freq+t*w.spd+w.ph)*w.amp*H+Math.sin(nx*Math.PI*2*w.freq*.6+t*w.spd*1.3+w.ph*1.7)*w.amp*H*.4;ctx.lineTo(x,y);}
            ctx.lineTo(W,H);ctx.closePath();
            const wg=ctx.createLinearGradient(0,(w.y-w.amp)*H,0,H);
            wg.addColorStop(0,`rgba(${w.r},${w.g},${w.b},${w.a})`);
            wg.addColorStop(1,`rgba(${w.r},${w.g},${w.b},0.02)`);
            ctx.fillStyle=wg;ctx.fill();
        }
        const vig=ctx.createRadialGradient(W/2,H/2,H*.04,W/2,H/2,H*.88);
        vig.addColorStop(0,'transparent');vig.addColorStop(1,'rgba(1,4,14,0.65)');
        ctx.fillStyle=vig;ctx.fillRect(0,0,W,H);
        requestAnimationFrame(draw);
    })();
})();

/* ── Clock ── */
function updateTime(){
    const n=new Date();
    const opts={timeZone:'Asia/Jakarta',day:'2-digit',month:'2-digit',year:'numeric'};
    const timeOpts={timeZone:'Asia/Jakarta',hour:'2-digit',minute:'2-digit',second:'2-digit',hour12:false};
    const s=n.toLocaleDateString('id-ID',opts)+' '+n.toLocaleTimeString('id-ID',timeOpts);
    ['live-time','status-time'].forEach(id=>{const e=document.getElementById(id);if(e)e.textContent=s;});
}
updateTime();setInterval(updateTime,30000);

/* ── Mobile dropdown ── */
let mobOpen = false;

function toggleMobMenu(){
    mobOpen = !mobOpen;
    document.getElementById('mob-dropdown').classList.toggle('open', mobOpen);
    document.getElementById('mob-overlay').classList.toggle('open', mobOpen);
    // Ganti ikon hamburger ↔ X
    const icon = document.getElementById('mob-menu-icon');
    if(mobOpen){
        icon.innerHTML='<line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>';
    } else {
        icon.innerHTML='<line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/>';
    }
}

function closeMobMenu(){
    mobOpen = false;
    document.getElementById('mob-dropdown').classList.remove('open');
    document.getElementById('mob-overlay').classList.remove('open');
    document.getElementById('mob-menu-icon').innerHTML='<line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/>';
}

/* ── Nav ── */
function showPage(id, el){
    document.querySelectorAll('.page').forEach(p=>p.classList.remove('active'));
    // desktop sidebar
    document.querySelectorAll('.sb-item').forEach(i=>i.classList.remove('active'));
    // mobile dropdown items
    document.querySelectorAll('.mob-dd-item').forEach(i=>i.classList.remove('active'));
    document.getElementById('page-'+id).classList.add('active');
    if(el) el.classList.add('active');
    // sync both navs
    const desktopMap={dashboard:0,notifikasi:1,datasensor:2};
    const sbItems=document.querySelectorAll('.sb-item');
    if(sbItems[desktopMap[id]]) sbItems[desktopMap[id]].classList.add('active');
}

/* ── Sensor data dari database ── */
const sensorData = @json($sensorJson);

function statusBadge(s){
    if(s==='normal') return '<span class="badge normal">● NORMAL</span>';
    if(s==='warning') return '<span class="badge warning">⚠ WASPADA</span>';
    return '<span class="badge danger">✕ BAHAYA</span>';
}

function renderTables(data){
    const dt=document.getElementById('dashboard-table');
    const st=document.getElementById('sensor-table');

    if(dt) {
        dt.innerHTML = data.slice(0,5).map(r =>
            `<tr>
                <td>${r.date}</td>
                <td>${r.nh3} ppm</td>
                <td>${r.temp}°C</td>
                <td>${r.hum}%</td>
                <td>${statusBadge(r.status)}</td>
            </tr>`
        ).join('');
    }

    if(st) {
        st.innerHTML = data.map((r,i) =>
            `<tr>
                <td style="color:var(--c-muted-light)">${i+1}</td>
                <td>${r.date}</td>
                <td>${r.nh3} ppm</td>
                <td>${r.temp}°C</td>
                <td>${r.hum}%</td>
                <td>${statusBadge(r.status)}</td>
            </tr>`
        ).join('');
    }
}

renderTables(sensorData);

let currentSearchQuery = '';
let activeStatusFilter = 'semua';

function toggleSensorFilterDropdown(e) {
    if (e) e.stopPropagation();
    document.getElementById('sensor-filter-dropdown').classList.toggle('open');
}

function setSensorStatusFilter(status, label, el) {
    activeStatusFilter = status;
    document.getElementById('active-filter-label').textContent = label;
    
    document.querySelectorAll('.filter-opt').forEach(opt => opt.classList.remove('active'));
    if (el) el.classList.add('active');
    
    document.getElementById('sensor-filter-dropdown').classList.remove('open');
    filterSensorData();
}

function filterSensor(q) {
    currentSearchQuery = q;
    filterSensorData();
}

function filterSensorData() {
    let filtered = sensorData;
    
    if (activeStatusFilter !== 'semua') {
        filtered = filtered.filter(r => r.status === activeStatusFilter);
    }
    
    if (currentSearchQuery) {
        filtered = filtered.filter(r => 
            Object.values(r).join(' ').toLowerCase().includes(currentSearchQuery.toLowerCase())
        );
    }
    
    renderTables(filtered);
}

// Close dropdown clicking outside
document.addEventListener('click', function(e) {
    const dropdown = document.getElementById('sensor-filter-dropdown');
    const filterBtn = document.querySelector('.sensor-filter');
    if (dropdown && dropdown.classList.contains('open')) {
        if (!dropdown.contains(e.target) && !filterBtn.contains(e.target)) {
            dropdown.classList.remove('open');
        }
    }
});

function filterNotif(cat,el){
    document.querySelectorAll('.notif-tab').forEach(t=>t.classList.remove('active'));
    el.classList.add('active');
    document.querySelectorAll('.notif-item').forEach(item=>{
        const c = item.dataset.cat;
        const show = cat==='semua'
            || c===cat
            || (cat==='peringatan' && (c==='waspada' || c==='bahaya'));
        item.style.display = show ? '' : 'none';
    });
}

/* ── Mini Charts ── */
let renderCharts;
(function(){
    function sparkLine(id,datasets,n){
        const cv=document.getElementById(id);if(!cv)return;
        const ctx=cv.getContext('2d');
        const W=cv.offsetWidth||400,H=130;cv.width=W;cv.height=H;
        const allV=datasets.flatMap(d=>d.data);
        const mn=Math.min(...allV)*.9,mx=Math.max(...allV)*1.05;
        const xp=i=>5+(i/(n-1))*(W-10);
        const yp=v=>10+(1-(v-mn)/(mx-mn))*(H-20);
        for(const ds of datasets){
            ctx.beginPath();ds.data.forEach((v,i)=>i?ctx.lineTo(xp(i),yp(v)):ctx.moveTo(xp(i),yp(v)));
            ctx.strokeStyle=ds.color;ctx.lineWidth=2.2;ctx.lineJoin='round';ctx.lineCap='round';
            ctx.shadowColor=ds.color;ctx.shadowBlur=8;ctx.stroke();ctx.shadowBlur=0;
            ctx.lineTo(xp(n-1),H);ctx.lineTo(xp(0),H);ctx.closePath();
            const gr=ctx.createLinearGradient(0,0,0,H);
            gr.addColorStop(0,ds.color.replace('rgb','rgba').replace(')',',0.18)'));
            gr.addColorStop(1,ds.color.replace('rgb','rgba').replace(')',',0)'));
            ctx.fillStyle=gr;ctx.fill();
        }
    }
    
    renderCharts = function() {
        const chartData = sensorData.slice(0, 8).reverse();
        const nh3Data = chartData.map(r => r.nh3);
        const tempData = chartData.map(r => r.temp);
        const humData = chartData.map(r => r.hum);
        const batasNh3 = chartData.map(() => 80);
        const chartLength = chartData.length || 1;

        sparkLine('chart-gas',[
            {data: nh3Data.length ? nh3Data : [0], color:'#42A5F5'},
            {data: batasNh3.length ? batasNh3 : [80], color:'#00E676'}
        ], chartLength);

        sparkLine('chart-temp',[
            {data: tempData.length ? tempData : [0], color:'#FFD740'},
            {data: humData.length ? humData : [0], color:'#00B4D8'}
        ], chartLength);
    };

    renderCharts();
})();

/* ── Profile popup ── */
function openProfile(){document.getElementById('overlay').classList.add('open');document.body.style.overflow='hidden';}
function closeProfile(){document.getElementById('overlay').classList.remove('open');document.body.style.overflow='';}
function closeProfileOutside(e){if(e.target===document.getElementById('overlay'))closeProfile();}
function switchTab(name,el){
    document.querySelectorAll('.popup-tab').forEach(t=>t.classList.remove('active'));
    document.querySelectorAll('.popup-panel').forEach(p=>p.classList.remove('active'));
    el.classList.add('active');document.getElementById('tab-'+name).classList.add('active');
}

function showAlert(id,type,msg){
    const el=document.getElementById(id);
    el.className='pop-alert '+type;el.textContent=msg;el.style.display='block';
    setTimeout(()=>{el.style.display='none';},4000);
}

function saveUsername(){
    const val=document.getElementById('new-username').value.trim();
    if(!val||val.length<3)return showAlert('alert-username','error','Username minimal 3 karakter.');
    if(!/^[a-zA-Z0-9_]+$/.test(val))return showAlert('alert-username','error','Hanya huruf, angka, dan underscore.');
    fetch('/profile/username',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]').content},body:JSON.stringify({name:val})})
    .then(r=>r.json()).then(d=>{
        if(d.success){
            ['sb-name','pop-name','mob-name'].forEach(id=>{const e=document.getElementById(id);if(e)e.textContent=val;});
            ['sb-init','pop-init','mob-init'].forEach(id=>{const e=document.getElementById(id);if(e)e.textContent=val[0].toUpperCase();});
            document.getElementById('cur-username').value=val;
            document.getElementById('new-username').value='';
            showAlert('alert-username','success','✓ Username berhasil diubah!');
        } else showAlert('alert-username','error',d.message||'Gagal mengubah username.');
    }).catch(()=>showAlert('alert-username','error','Terjadi kesalahan, coba lagi.'));
}

function savePassword(){
    const old=document.getElementById('old-password').value;
    const nw=document.getElementById('new-password').value;
    const cf=document.getElementById('confirm-password').value;
    if(!old||!nw||!cf)return showAlert('alert-password','error','Semua field harus diisi.');
    if(nw!==cf)return showAlert('alert-password','error','Konfirmasi password tidak cocok.');
    if(nw.length<6)return showAlert('alert-password','error','Password minimal 6 karakter.');
    fetch('/profile/password',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]').content},body:JSON.stringify({old_password:old,new_password:nw,new_password_confirmation:cf})})
    .then(r=>r.json()).then(d=>{
        if(d.success){['old-password','new-password','confirm-password'].forEach(id=>document.getElementById(id).value='');resetStrength();showAlert('alert-password','success','✓ Password berhasil diubah!');}
        else showAlert('alert-password','error',d.message||'Password lama salah.');
    }).catch(()=>showAlert('alert-password','error','Terjadi kesalahan, coba lagi.'));
}

function checkStrength(v){
    ['s1','s2','s3','s4'].forEach(id=>document.getElementById(id).className='strength-bar');
    if(!v){document.getElementById('strength-label').textContent='Masukkan password untuk cek kekuatan';return;}
    let sc=0;
    if(v.length>=6)sc++;if(v.length>=10)sc++;
    if(/[A-Z]/.test(v)&&/[0-9]/.test(v))sc++;if(/[^A-Za-z0-9]/.test(v))sc++;
    const lbl=['','Lemah','Sedang','Kuat','Sangat Kuat'];
    const cls=['','weak','medium','strong','strong'];
    for(let i=0;i<sc;i++)document.getElementById(['s1','s2','s3','s4'][i]).className='strength-bar '+cls[sc];
    document.getElementById('strength-label').textContent='Kekuatan: '+(lbl[sc]||'');
}

function resetStrength(){
    ['s1','s2','s3','s4'].forEach(id=>document.getElementById(id).className='strength-bar');
    document.getElementById('strength-label').textContent='Masukkan password untuk cek kekuatan';
}

// ==========================================
// KODE MONITORING SENSOR SINKRON HARDWARE
// ==========================================
let intervalCek = null; 

function toggleMonitor() {
    const btn = document.getElementById('btn-toggle-monitor');
    const textEl = btn.querySelector('.monitor-btn-text');
    if (!btn) return;
    
    // Kunci tombol saat pemindaian dimulai agar tidak bisa diklik dobel
    btn.disabled = true;
    btn.className = 'monitor-btn-large active';
    textEl.textContent = 'MEMINDAI MAKANAN...';
    
    // 1. Kirim instruksi ke backend Laravel untuk diteruskan ke MQTT (START)
    fetch('/sensor/toggle', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
        },
        body: JSON.stringify({ status: 'active' })
    })
    .then(r => r.json())
    .then(d => {
        if (!d.success) {
            throw new Error(d.message || 'Gagal memulai monitoring.');
        }
        
        console.log("Sensor aktif di backend. Mulai polling status cache...");
        
        // Bersihkan interval lama jika masih menggantung
        if (intervalCek) clearInterval(intervalCek); 
        
        // 2. POLLING REAL-TIME: Cek status cache di server setiap 1.5 detik
        intervalCek = setInterval(() => {
            fetch('/sensor/status')
                .then(response => response.json())
                .then(cacheData => {
                    console.log("Status cache saat ini:", cacheData.status);
                    
                    // Jika MqttSubscriber di Laravel sudah mengubah cache menjadi 'inactive'
                    // Artinya hardware Arduino sudah sukses mengirimkan data terbaru ke database
                    if (cacheData.status === 'inactive') {
                        clearInterval(intervalCek); // Hentikan polling AJAX
                        intervalCek = null;
                        
                        // Kembalikan tombol ke keadaan semula (Hijau / Inactive)
                        btn.disabled = false;
                        btn.className = 'monitor-btn-large inactive';
                        textEl.textContent = 'MULAI MONITORING MAKANAN';
                        
                        // Ambil data terbaru dari database dan update visual dashboard secara instan
                        fetchLatestSensorData();
                    }
                })
                .catch(err => console.log("Gagal mengambil status cache:", err));
        }, 1500);
    })
    .catch(err => {
        // Jika gagal konek ke backend/MQTT, kembalikan tombol ke normal
        btn.disabled = false;
        btn.className = 'monitor-btn-large inactive';
        textEl.textContent = 'MULAI MONITORING MAKANAN';
        console.error(err);
        alert("Gagal memproses pemindaian: " + err.message);
    });
}

function fetchLatestSensorData() {
    fetch('/sensor/latest')
    .then(r => r.json())
    .then(res => {
        if (res.success && res.data) {
            const data = res.data;
            
            // 1. Update text angka pada card sensor
            document.getElementById('val-nh3').textContent = data.nh3;
            document.getElementById('val-temp').textContent = data.temp;
            document.getElementById('val-hum').textContent = data.hum;
            
            // 2. Update teks status makanan di panel atas
            let label = 'AMAN', desc = 'Kadar Gas Normal, Makanan Layak Dikonsumsi';
            if (data.status === 'danger') {
                label = 'BAHAYA';
                desc = 'Kadar Gas Berbahaya, Makanan Tidak Layak Dikonsumsi';
            } else if (data.status === 'warning') {
                label = 'WASPADA';
                desc = 'Kadar Gas Mulai Meningkat, Perlu Pemeriksaan';
            }
            document.getElementById('status-food-text').innerHTML = `<b>STATUS MAKANAN : ${label}</b> — ${desc}`;
            
            // 3. Update warna lingkaran kedip status makanan
            const dot = document.querySelector('.status-dot');
            if (dot) {
                if (data.status === 'danger') {
                    dot.style.background = 'var(--c-red)';
                    dot.style.boxShadow = '0 0 8px var(--c-red)';
                } else if (data.status === 'warning') {
                    dot.style.background = 'var(--c-yellow)';
                    dot.style.boxShadow = '0 0 8px var(--c-yellow)';
                } else {
                    dot.style.background = 'var(--c-green)';
                    dot.style.boxShadow = '0 0 8px var(--c-green)';
                }
            }
            
            // 4. Masukkan data ke tabel log dan perbarui grafiknya secara instan
            if (typeof sensorData !== 'undefined') {
                sensorData.unshift(data);
                renderTables(sensorData);
            }
            
            if (typeof renderCharts === 'function') {
                renderCharts();
            }
            
            // 5. Munculkan popup sukses melayang di pojok kanan bawah
            const popup = document.getElementById('monitoring-popup');
            if (popup) {
                popup.classList.add('show');
                setTimeout(() => { popup.classList.remove('show'); }, 4000);
            }
        }
    })
    .catch(err => console.error("Gagal memperbarui komponen dashboard:", err));
}
</script>
</body>
</html>