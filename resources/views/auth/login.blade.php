<!DOCTYPE html>
<html lang="en">
<head>
        {{-- Favicon / Logo Tab --}}
        <link rel="icon" type="image/png" href="{{ asset('images/logo_blue.png') }}">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Spoilytics — Login</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Barlow+Condensed:ital,wght@0,700;0,800;0,900;1,900&family=Barlow:wght@400;500;600&display=swap');

        *, *::before, *::after { margin: 0; padding: 0; box-sizing: border-box; }

        :root {
            --c-bg:           #040d1f;
            --c-blue:         #1565C0;
            --c-bright:       #1976D2;
            --c-sky:          #42A5F5;
            --c-cyan:         #00B4D8;
            --c-white:        #ffffff;
            --c-input:        rgba(255,255,255,0.07);
            --c-input-focus:  rgba(255,255,255,0.13);
            --card-radius:    28px;
            --ease:           cubic-bezier(.4,0,.2,1);
        }

        html, body { height: 100%; width: 100%; }

        body {
            font-family: 'Barlow', sans-serif;
            background: var(--c-bg);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            position: relative;
        }

        /* ════════════════════════════════
           CANVAS + PARTICLES
        ════════════════════════════════ */
        #bg {
            position: fixed;
            inset: 0;
            width: 100%; height: 100%;
            z-index: 0;
        }

        #particles {
            position: fixed;
            inset: 0;
            z-index: 1;
            pointer-events: none;
        }

        .p {
            position: absolute;
            bottom: -4px;
            border-radius: 50%;
            background: rgba(66,165,245,0.65);
            opacity: 0;
            animation: rise linear infinite;
        }

        @keyframes rise {
            0%   { transform: translateY(0) scale(1);   opacity: 0; }
            8%   { opacity: 1; }
            88%  { opacity: 0.3; }
            100% { transform: translateY(-105vh) scale(0.2); opacity: 0; }
        }

        /* ════════════════════════════════
           LAYOUT
        ════════════════════════════════ */
        .wrapper {
            position: relative;
            z-index: 10;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 72px;
            width: 100%;
            min-height: 100vh;
            padding: 40px 24px;
        }

        /* ════════════════════════════════
           LEFT — BRAND
        ════════════════════════════════ */
        .brand {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0;
            animation: slideL 0.9s cubic-bezier(.22,1,.36,1) both;
            text-align: center;
            position: relative;
            top: -38px;
        }

        @keyframes slideL {
            from { opacity: 0; transform: translateX(-55px); }
            to   { opacity: 1; transform: translateX(0); }
        }

        .brand-logo {
            width: 112px;
            height: auto;
            margin: 0 auto 18px;
            filter:
                drop-shadow(0 0 16px rgba(66,165,245,0.9))
                drop-shadow(0 0 50px rgba(25,118,210,0.6));
            animation: logoGlow 3s ease-in-out infinite;
        }

        @keyframes logoGlow {
            0%,100% { filter: drop-shadow(0 0 16px rgba(66,165,245,0.9)) drop-shadow(0 0 50px rgba(25,118,210,0.5)); }
            50%      { filter: drop-shadow(0 0 28px rgba(66,165,245,1))   drop-shadow(0 0 80px rgba(25,118,210,0.9)); }
        }

        .brand-name {
            font-family: 'Barlow Condensed', sans-serif;
            font-weight: 900;
            font-style: italic;
            font-size: clamp(4.2rem, 8.5vw, 7rem);
            letter-spacing: 0.03em;
            line-height: 0.88;
            color: #fff;
            -webkit-text-stroke: 1.5px rgba(66,165,245,0.25);
            text-shadow:
                0 0 90px rgba(66,165,245,0.75),
                0 0 30px rgba(25,118,210,0.55),
                0 0 6px  rgba(255,255,255,0.35),
                0 5px 22px rgba(0,0,0,0.65);
            position: relative;
            display: inline-block;
            margin-inline: auto;
        }

        /* Glowing underline bar */
        .brand-name::after {
            content: '';
            display: block;
            margin-top: 10px;
            height: 3px;
            width: 100%;
            border-radius: 3px;
            background: linear-gradient(90deg, var(--c-sky), var(--c-cyan), rgba(0,180,216,0));
            box-shadow: 0 0 14px var(--c-sky), 0 0 30px var(--c-cyan);
            animation: barGlow 3s ease-in-out infinite;
        }

        @keyframes barGlow {
            0%,100% { opacity: 0.8; box-shadow: 0 0 10px var(--c-sky); }
            50%      { opacity: 1;   box-shadow: 0 0 24px var(--c-cyan), 0 0 50px var(--c-sky); }
        }

        .brand-sub {
            margin-top: 16px;
            font-size: 0.78rem;
            font-weight: 600;
            letter-spacing: 0.28em;
            text-transform: uppercase;
            color: rgba(66,165,245,0.6);
            margin-inline: auto;
        }

        /* ── BACK BUTTON ── */
        .btn-back {
            position: absolute;
            top: 24px; left: 24px;
            display: inline-flex; align-items: center; gap: 6px;
            padding: 8px 16px;
            border-radius: 20px;
            background: rgba(255,255,255,0.05);
            border: 1px solid rgba(255,255,255,0.15);
            color: rgba(255,255,255,0.7);
            font-size: 0.85rem; font-weight: 600; text-decoration: none;
            transition: all 0.25s var(--ease);
            z-index: 100;
        }
        .btn-back svg {
            width: 16px; height: 16px; fill: none; stroke: currentColor; stroke-width: 2.5; stroke-linecap: round; stroke-linejoin: round;
        }
        .btn-back:hover {
            background: rgba(66,165,245,0.15);
            border-color: rgba(66,165,245,0.3);
            color: #fff;
            transform: translateX(-3px);
        }

        /* ════════════════════════════════
           RIGHT — CARD
        ════════════════════════════════ */
        .card {
            position: relative;
            width: 100%;
            max-width: 448px;
            border-radius: var(--card-radius);
            padding: 22px 34px 24px;
            background: rgba(255,255,255,0.96);
            backdrop-filter: blur(18px) saturate(1.2);
            -webkit-backdrop-filter: blur(18px) saturate(1.2);
            border: 1px solid rgba(13, 71, 161, 0.14);
            box-shadow:
                0 0 0 1px rgba(255,255,255,0.55) inset,
                0 50px 120px rgba(0,0,0,0.35),
                0 0  70px rgba(21,101,192,0.14),
                0 0 140px rgba(21,101,192,0.06);
            animation: cardUp 1s cubic-bezier(.22,1,.36,1) 0.18s both;
            overflow: hidden;
        }

        /* Top edge glow line */
        .card::after {
            content: '';
            position: absolute;
            top: 0; left: 12%; right: 12%;
            height: 1px;
            background: linear-gradient(90deg, transparent, rgba(13,71,161,0.22), transparent);
        }

        /* Removed rotating highlight (user request) */

        @keyframes cardUp {
            from { opacity: 0; transform: translateY(44px) scale(0.95); }
            to   { opacity: 1; transform: translateY(0) scale(1); }
        }

        /* ── Card logo ── */
        .card-logo-wrap {
            display: flex;
            justify-content: center;
            margin-bottom: 10px;
        }

        .card-logo {
            width: min(570px, 100%);
            height: auto;
            /* show blue logo as-is (no invert) */
            filter:
                drop-shadow(0 6px 22px rgba(0, 0, 0, 0.35))
                drop-shadow(0 0 34px rgba(66,165,245,0.25));
            animation: logoBob 4s ease-in-out infinite;
        }

        @keyframes logoBob {
            0%,100% { transform: translateY(0);   }
            50%      { transform: translateY(-7px); }
        }

        /* ── Divider ── */
        .divider {
            height: 1px;
            background: linear-gradient(90deg, transparent, rgba(13,71,161,0.18), transparent);
            margin-bottom: 12px;
        }

        /* ── Form ── */
        .login-form {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .field {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .field label {
            font-size: 0.75rem;
            font-weight: 600;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            color: rgba(10,22,48,0.70);
        }

        .input-box {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-box .ico {
            position: absolute;
            left: 14px;
            width: 16px; height: 16px;
            pointer-events: none;
            stroke: rgba(13,71,161,0.42);
            fill: none;
            stroke-width: 2;
            stroke-linecap: round;
            stroke-linejoin: round;
            transition: stroke 0.3s var(--ease);
            z-index: 2;
        }

        .field input {
            width: 100%;
            padding: 11px 14px 11px 42px;
            border-radius: 12px;
            border: 1px solid rgba(66,165,245,0.18);
            background: #ffffff;
            font-family: 'Barlow', sans-serif;
            font-size: 0.95rem;
            color: #0a1630;
            outline: none;
            transition: all 0.3s var(--ease);
        }

        .field input::placeholder { color: rgba(10,22,48,0.35); }

        .field input:focus {
            border-color: rgba(66,165,245,0.55);
            background: #ffffff;
            box-shadow:
                0 0 0 3px rgba(66,165,245,0.11),
                0 0 24px rgba(66,165,245,0.07);
        }

        .input-box:focus-within .ico {
            stroke: rgba(66,165,245,0.9);
        }

        .err {
            font-size: 0.74rem;
            color: #ef5350;
        }

        /* ── Checkbox ── */
        .remember {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .remember input[type="checkbox"] {
            appearance: none;
            -webkit-appearance: none;
            width: 17px; height: 17px;
            border: 1.5px solid rgba(13,71,161,0.28);
            border-radius: 5px;
            background: rgba(10,22,48,0.04);
            cursor: pointer;
            position: relative;
            transition: all 0.25s var(--ease);
            flex-shrink: 0;
        }

        .remember input[type="checkbox"]:checked {
            background: var(--c-bright);
            border-color: var(--c-bright);
            box-shadow: 0 0 10px rgba(25,118,210,0.5);
        }

        .remember input[type="checkbox"]:checked::after {
            content: '';
            position: absolute;
            top: 1px; left: 4px;
            width: 5px; height: 8px;
            border: 2px solid #fff;
            border-top: none; border-left: none;
            transform: rotate(45deg);
        }

        .remember label {
            font-size: 0.84rem;
            color: rgba(10,22,48,0.62);
            cursor: pointer;
            user-select: none;
        }

        /* ── LOGIN BUTTON — the showstopper ── */
        .btn-login {
            margin-top: 6px;
            position: relative;
            width: 100%;
            padding: 14px 22px;
            border: none;
            border-radius: 14px;
            cursor: pointer;
            overflow: hidden;
            font-family: 'Barlow Condensed', sans-serif;
            font-size: 1.25rem;
            font-weight: 800;
            letter-spacing: 0.24em;
            color: #fff;
            background: linear-gradient(120deg, #0d47a1, #1565C0 40%, #1976D2 70%, #1e88e5);
            box-shadow:
                0 6px 28px rgba(21,101,192,0.55),
                0 1px 0 rgba(255,255,255,0.18) inset,
                0 -2px 0 rgba(0,0,0,0.25) inset;
            transition: transform 0.25s var(--ease), box-shadow 0.25s var(--ease);
        }

        /* Glowing bottom border pulse */
        .btn-login::before {
            content: '';
            position: absolute;
            bottom: 0; left: 15%; right: 15%;
            height: 2px;
            background: linear-gradient(90deg, transparent, rgba(66,165,245,0.9), transparent);
            border-radius: 2px;
            box-shadow: 0 0 12px rgba(66,165,245,0.8);
            animation: btnLine 2.5s ease-in-out infinite;
        }

        @keyframes btnLine {
            0%,100% { opacity: 0.5; left: 15%; right: 15%; }
            50%      { opacity: 1;   left: 5%;  right: 5%; }
        }

        /* Shimmer sweep */
        .btn-login::after {
            content: '';
            position: absolute;
            top: 0; left: -120%;
            width: 60%; height: 100%;
            background: linear-gradient(
                105deg,
                transparent 20%,
                rgba(255,255,255,0.2) 50%,
                transparent 80%
            );
            transform: skewX(-18deg);
            transition: left 0.65s ease;
        }

        .btn-login:hover {
            transform: translateY(-4px);
            box-shadow:
                0 14px 44px rgba(21,101,192,0.75),
                0 1px 0 rgba(255,255,255,0.22) inset;
        }

        .btn-login:hover::after { left: 140%; }

        .btn-login:active {
            transform: translateY(-1px);
            box-shadow: 0 4px 18px rgba(21,101,192,0.5);
        }

        /* ════════════════════════════════
           RESPONSIVE
        ════════════════════════════════ */
        @media (max-width: 880px) {
            .wrapper {
                flex-direction: column;
                gap: 30px;
                padding: 50px 20px 44px;
            }

            .brand {
                flex-direction: row;
                align-items: center;
                gap: 16px;
                width: 100%;
                justify-content: center;
                top: 0;
            }

            .brand-logo   { width: 68px; margin-bottom: 0; }
            .brand-name   { font-size: clamp(2.6rem, 10vw, 4rem); }
            .brand-name::after { display: none; }
            .brand-sub    { display: none; }

            .card { padding: 20px 18px 20px; }
            .card-logo { width: min(420px, 100%); }
        }

        @media (max-width: 400px) {
            .card { padding: 18px 14px 18px; }
            .card-logo { width: min(390px, 100%); }
            .brand-name { font-size: 2.4rem; }
        }
    </style>
</head>
<body>

    <canvas id="bg"></canvas>
    <div id="particles"></div>

    <div class="wrapper">

        <!-- BACK BUTTON -->
        <a href="{{ route('landing') }}" class="btn-back" title="Kembali ke Beranda">
            <svg viewBox="0 0 24 24"><polyline points="15 18 9 12 15 6"/></svg>
            Kembali
        </a>

        <!-- BRAND -->
        <div class="brand">
            <img src="{{ asset('images/logo_white.png') }}" alt="SP" class="brand-logo">
            <h1 class="brand-name">SPOILYTICS</h1>
            <p class="brand-sub">Analytics &nbsp;·&nbsp; Intelligence &nbsp;·&nbsp; Precision</p>
        </div>

        <!-- CARD -->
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

    <script>
    /* ════ WAVE CANVAS ════ */
    (function(){
        const cv  = document.getElementById('bg');
        const ctx = cv.getContext('2d');
        let W, H, frame = 0;

        const WAVES = [
            { y: 0.68, amp: 0.10, freq: 1.3, spd: 0.38, ph: 0.0, r:21,  g:101, b:192, a: 0.60 },
            { y: 0.72, amp: 0.08, freq: 1.7, spd: 0.52, ph: 1.1, r:13,  g:71,  b:161, a: 0.45 },
            { y: 0.76, amp: 0.07, freq: 2.1, spd: 0.66, ph: 2.3, r:66,  g:165, b:245, a: 0.30 },
            { y: 0.80, amp: 0.06, freq: 2.5, spd: 0.80, ph: 0.7, r:0,   g:180, b:216, a: 0.22 },
            { y: 0.62, amp: 0.06, freq: 1.0, spd: 0.28, ph: 3.0, r:25,  g:118, b:210, a: 0.18 },
            { y: 0.84, amp: 0.05, freq: 3.0, spd: 0.95, ph: 1.8, r:100, g:180, b:255, a: 0.14 },
        ];

        function resize(){
            W = cv.width  = window.innerWidth;
            H = cv.height = window.innerHeight;
        }
        resize();
        window.addEventListener('resize', resize);

        function draw(){
            frame++;
            const t = frame * 0.012;

            ctx.clearRect(0, 0, W, H);

            /* Base gradient */
            const bg = ctx.createLinearGradient(0,0,0,H);
            bg.addColorStop(0,   '#030c1c');
            bg.addColorStop(0.5, '#050f22');
            bg.addColorStop(1,   '#030a18');
            ctx.fillStyle = bg;
            ctx.fillRect(0,0,W,H);

            /* Left ambient blob */
            const blob = ctx.createRadialGradient(W*0.12, H*0.52, 0, W*0.12, H*0.52, W*0.65);
            blob.addColorStop(0,   'rgba(21,101,192,0.30)');
            blob.addColorStop(0.45,'rgba(13,55,160,0.12)');
            blob.addColorStop(1,   'transparent');
            ctx.fillStyle = blob;
            ctx.fillRect(0,0,W,H);

            /* Centre-top shimmer */
            const sh = ctx.createRadialGradient(W*0.5, H*0.08, 0, W*0.5, H*0.08, W*0.38);
            sh.addColorStop(0, 'rgba(66,165,245,0.10)');
            sh.addColorStop(1, 'transparent');
            ctx.fillStyle = sh;
            ctx.fillRect(0,0,W,H);

            /* Waves */
            for(const w of WAVES){
                ctx.beginPath();
                ctx.moveTo(0, H);

                for(let x = 0; x <= W; x++){
                    const nx = x / W;
                    /* Two-sine combo for organic, non-repeating wave */
                    const y = w.y * H
                        + Math.sin(nx * Math.PI * 2 * w.freq + t * w.spd + w.ph) * w.amp * H
                        + Math.sin(nx * Math.PI * 2 * w.freq * 0.6 + t * w.spd * 1.3 + w.ph * 1.7) * w.amp * H * 0.4;
                    ctx.lineTo(x, y);
                }

                ctx.lineTo(W, H);
                ctx.closePath();

                const wg = ctx.createLinearGradient(0, (w.y - w.amp) * H, 0, H);
                wg.addColorStop(0,   `rgba(${w.r},${w.g},${w.b},${w.a})`);
                wg.addColorStop(0.6, `rgba(${w.r},${w.g},${w.b},${(w.a*0.4).toFixed(2)})`);
                wg.addColorStop(1,   `rgba(${w.r},${w.g},${w.b},0.03)`);
                ctx.fillStyle = wg;
                ctx.fill();
            }

            /* Vignette */
            const vig = ctx.createRadialGradient(W/2,H/2,H*0.05, W/2,H/2,H*0.9);
            vig.addColorStop(0,'transparent');
            vig.addColorStop(1,'rgba(1,5,16,0.72)');
            ctx.fillStyle = vig;
            ctx.fillRect(0,0,W,H);

            requestAnimationFrame(draw);
        }

        draw();
    })();

    /* ════ FLOATING PARTICLES ════ */
    (function(){
        const wrap = document.getElementById('particles');
        const N = 30;
        for(let i = 0; i < N; i++){
            const el  = document.createElement('div');
            el.className = 'p';
            const sz  = Math.random() * 3 + 1;
            Object.assign(el.style, {
                width:              sz + 'px',
                height:             sz + 'px',
                left:               (Math.random() * 100) + '%',
                animationDelay:     (Math.random() * 20) + 's',
                animationDuration:  (13 + Math.random() * 16) + 's',
            });
            wrap.appendChild(el);
        }
    })();
    </script>

</body>
</html>