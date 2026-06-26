<!DOCTYPE html>
<html lang="en">
<head>
    {{-- Favicon / Logo Tab --}}
    <link rel="icon" type="image/png" href="{{ asset('images/logo_blue.png') }}">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Spoilytics — Login</title>
    @vite(['resources/css/login.css', 'resources/js/login.js'])
</head>
<body>

    <canvas id="bg"></canvas>
    <div id="particles"></div>

    <div class="wrapper">

        <a href="{{ route('landing') }}" class="btn-back" title="Kembali ke Beranda">
            <svg viewBox="0 0 24 24"><polyline points="15 18 9 12 15 6"/></svg>
            Kembali
        </a>

        <div class="brand">
            <img src="{{ asset('images/logo_white.png') }}" alt="SP" class="brand-logo">
            <h1 class="brand-name">SPOILYTICS</h1>
            <p class="brand-sub">Analytics &nbsp;·&nbsp; Intelligence &nbsp;·&nbsp; Precision</p>
        </div>

        <div class="card">
            <div class="card-logo-wrap">
                <img src="{{ asset('images/logo_blue.png') }}" alt="Spoilytics Logo" class="card-logo">
            </div>

            <div class="divider"></div>

            <form method="POST" action="{{ route('login.post') }}" class="login-form">
                @csrf

                <div class="field">
                    <label for="email">Username</label>
                    <div class="input-box">
                        <svg class="ico" viewBox="0 0 24 24">
                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                            <circle cx="12" cy="7" r="4"/>
                        </svg>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            value="{{ old('email') }}"
                            placeholder="abcd...."
                            autocomplete="username"
                            required
                        >
                    </div>
                    @error('email')
                        <small class="err">⚠ {{ $message }}</small>
                    @enderror
                </div>

                <div class="field">
                    <label for="password">Password</label>
                    <div class="input-box">
                        <svg class="ico" viewBox="0 0 24 24">
                            <rect x="3" y="11" width="18" height="11" rx="2"/>
                            <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                        </svg>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="••••••••"
                            autocomplete="current-password"
                            required
                        >
                    </div>
                    @error('password')
                        <small class="err">⚠ {{ $message }}</small>
                    @enderror
                </div>

                <div class="remember">
                    <input type="checkbox" name="remember" id="remember">
                    <label for="remember">Remember me</label>
                </div>

                <button type="submit" class="btn-login">LOGIN</button>

            </form>
        </div>
    </div>

</body>
</html>