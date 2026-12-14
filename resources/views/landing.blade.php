<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Spoilytics — Smart Food Detection System</title>
    <style>
    @import url('https://fonts.googleapis.com/css2?family=Barlow+Condensed:ital,wght@0,600;0,700;0,800;0,900;1,900&family=Barlow:wght@400;500;600&display=swap');

    *, *::before, *::after { margin:0; padding:0; box-sizing:border-box; }

    :root {
        --c-bg:     #040d1f;
        --c-blue:   #1565C0;
        --c-bright: #1976D2;
        --c-sky:    #42A5F5;
        --c-cyan:   #00B4D8;
        --c-green:  #00E676;
        --c-yellow: #FFD740;
        --c-red:    #FF5252;
        --c-white:  #ffffff;
        --c-panel:  rgba(8,25,65,0.75);
        --c-border: rgba(66,165,245,0.2);
        --c-text:   rgba(200,225,255,0.88);
        --c-muted:  rgba(120,170,230,0.6);
        --ease:     cubic-bezier(.4,0,.2,1);
        --r:        18px;
    }

    html { scroll-behavior: smooth; }

    body {
        font-family: 'Barlow', sans-serif;
        background: var(--c-bg);
        color: var(--c-text);
        overflow-x: hidden;
    }

    /* ═══ CANVAS BG ═══ */
    #bg-canvas {
        position: fixed; inset: 0;
        width: 100%; height: 100%;
        z-index: 0; pointer-events: none;
    }

    #particles-wrap {
        position: fixed; inset: 0;
        z-index: 1; pointer-events: none;
    }

    .ptcl {
        position: absolute;
        border-radius: 50%;
        background: rgba(66,165,245,0.55);
        opacity: 0;
        animation: rise linear infinite;
    }

    @keyframes rise {
        0%   { transform:translateY(0) scale(1);   opacity:0; }
        8%   { opacity:1; }
        90%  { opacity:0.3; }
        100% { transform:translateY(-105vh) scale(0.2); opacity:0; }
    }

    /* ═══ UTILITY ═══ */
    .container {
        max-width: 1180px;
        margin: 0 auto;
        padding: 0 28px;
    }

    .section { position: relative; z-index: 10; }

    .tag {
        display: inline-flex; align-items: center; gap: 7px;
        font-size: 0.72rem; font-weight: 700;
        letter-spacing: 0.15em; text-transform: uppercase;
        padding: 5px 14px;
        border-radius: 20px;
        border: 1px solid rgba(66,165,245,0.35);
        background: rgba(66,165,245,0.1);
        color: var(--c-sky);
        margin-bottom: 14px;
    }

    .tag-dot {
        width: 6px; height: 6px;
        border-radius: 50%;
        background: var(--c-sky);
        box-shadow: 0 0 8px var(--c-sky);
        animation: pulse-dot 2s ease-in-out infinite;
    }

    @keyframes pulse-dot {
        0%,100%{ transform:scale(1); opacity:1; }
        50%{ transform:scale(1.5); opacity:0.7; }
    }

    /* ═══════════════════════════════════════
       NAVBAR
    ═══════════════════════════════════════ */
    .navbar {
        position: fixed; top: 0; left: 0; right: 0;
        z-index: 200;
        padding: 0 0;
        transition: all 0.3s var(--ease);
    }

    .navbar.scrolled {
        background: rgba(4,13,31,0.92);
        backdrop-filter: blur(20px);
        box-shadow: 0 1px 0 var(--c-border), 0 4px 30px rgba(0,0,0,0.4);
    }

    .nav-inner {
        max-width: 1180px; margin: 0 auto;
        display: flex; align-items: center;
        padding: 16px 28px;
        gap: 32px;
    }

    .nav-logo {
        display: flex; align-items: center; gap: 10px;
        text-decoration: none;
    }

    .nav-logo img {
        width: 36px; height: auto;
        filter: drop-shadow(0 0 10px rgba(66,165,245,0.7));
    }

    .nav-logo-text {
        font-family: 'Barlow Condensed', sans-serif;
        font-weight: 900; font-style: italic;
        font-size: 1.25rem; letter-spacing: 0.04em;
        color: var(--c-white);
        text-shadow: 0 0 20px rgba(66,165,245,0.5);
    }

    .nav-links {
        display: flex; align-items: center;
        gap: 6px; margin-left: auto;
        list-style: none;
    }

    .nav-links a {
        padding: 8px 16px;
        border-radius: 9px;
        font-size: 0.88rem; font-weight: 500;
        color: var(--c-muted);
        text-decoration: none;
        transition: all 0.22s var(--ease);
        letter-spacing: 0.02em;
    }

    .nav-links a:hover { color: var(--c-white); background: rgba(255,255,255,0.05); }

    .nav-cta {
        padding: 9px 22px !important;
        background: linear-gradient(120deg, var(--c-blue), var(--c-bright)) !important;
        color: var(--c-white) !important;
        border-radius: 10px !important;
        font-weight: 600 !important;
        box-shadow: 0 4px 18px rgba(21,101,192,0.45) !important;
        transition: all 0.22s var(--ease) !important;
    }

    .nav-cta:hover {
        transform: translateY(-2px) !important;
        box-shadow: 0 8px 28px rgba(21,101,192,0.65) !important;
        background: rgba(255,255,255,0.05) !important;
    }

    /* ═══════════════════════════════════════
       HERO
    ═══════════════════════════════════════ */
    .hero {
        min-height: 100vh;
        display: flex; align-items: center;
        padding: 120px 0 80px;
        position: relative; z-index: 10;
        overflow: hidden;
    }

    .hero-inner {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 60px;
        align-items: center;
        width: 100%;
    }

    .hero-left { animation: slideL 1s cubic-bezier(.22,1,.36,1) both; }
    .hero-right { animation: slideR 1s cubic-bezier(.22,1,.36,1) 0.2s both; }

    @keyframes slideL {
        from { opacity:0; transform:translateX(-50px); }
        to   { opacity:1; transform:translateX(0); }
    }
    @keyframes slideR {
        from { opacity:0; transform:translateX(50px); }
        to   { opacity:1; transform:translateX(0); }
    }

    .hero-title {
        font-family: 'Barlow Condensed', sans-serif;
        font-weight: 900; font-style: italic;
        font-size: clamp(3.2rem, 7vw, 5.8rem);
        line-height: 0.92;
        letter-spacing: 0.02em;
        color: var(--c-white);
        margin-bottom: 20px;
        text-shadow:
            0 0 80px rgba(66,165,245,0.5),
            0 0 30px rgba(25,118,210,0.3),
            0 4px 20px rgba(0,0,0,0.5);
    }

    .hero-title span {
        background: linear-gradient(90deg, var(--c-sky), var(--c-cyan));
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
        filter: drop-shadow(0 0 20px rgba(66,165,245,0.6));
    }

    .hero-desc {
        font-size: 1.02rem;
        line-height: 1.7;
        color: var(--c-muted);
        margin-bottom: 32px;
        max-width: 480px;
    }

    .hero-btns {
        display: flex; gap: 14px; flex-wrap: wrap;
    }

    .btn-primary {
        padding: 14px 32px;
        border: none; border-radius: 13px;
        background: linear-gradient(120deg, #0d47a1, #1565C0 40%, #1976D2 70%, #1e88e5);
        color: #fff;
        font-family: 'Barlow Condensed', sans-serif;
        font-size: 1.05rem; font-weight: 800;
        letter-spacing: 0.14em; cursor: pointer;
        position: relative; overflow: hidden;
        transition: all 0.25s var(--ease);
        box-shadow: 0 6px 24px rgba(21,101,192,0.5), 0 1px 0 rgba(255,255,255,0.15) inset;
        text-decoration: none; display: inline-flex; align-items: center; gap: 8px;
    }

    .btn-primary::before {
        content: '';
        position: absolute; top:0; left:-120%;
        width:60%; height:100%;
        background: linear-gradient(105deg,transparent 20%,rgba(255,255,255,0.2) 50%,transparent 80%);
        transform: skewX(-18deg);
        transition: left 0.65s ease;
    }

    .btn-primary:hover { transform:translateY(-3px); box-shadow:0 12px 36px rgba(21,101,192,0.7); }
    .btn-primary:hover::before { left:140%; }

    .btn-outline {
        padding: 14px 28px;
        border-radius: 13px;
        border: 1px solid var(--c-border);
        background: rgba(255,255,255,0.04);
        color: var(--c-text);
        font-family: 'Barlow', sans-serif;
        font-size: 0.95rem; font-weight: 500;
        cursor: pointer;
        transition: all 0.25s var(--ease);
        text-decoration: none; display: inline-flex; align-items: center; gap: 8px;
    }

    .btn-outline:hover {
        border-color: rgba(66,165,245,0.45);
        color: var(--c-white);
        background: rgba(66,165,245,0.07);
    }

    /* Hero right: live demo card */
    .hero-card {
        background: var(--c-panel);
        backdrop-filter: blur(30px);
        border: 1px solid rgba(66,165,245,0.25);
        border-radius: 22px;
        padding: 26px 28px;
        box-shadow:
            0 40px 80px rgba(0,0,0,0.55),
            0 0 60px rgba(21,101,192,0.12),
            inset 0 1px 0 rgba(255,255,255,0.07);
        position: relative; overflow: hidden;
    }

    .hero-card::before {
        content:'';
        position:absolute; top:0; left:10%; right:10%; height:1px;
        background: linear-gradient(90deg,transparent,rgba(120,190,255,0.5),transparent);
    }

    .hero-card-head {
        display: flex; align-items: center;
        justify-content: space-between;
        margin-bottom: 20px;
    }

    .hero-card-title {
        font-size: 0.75rem; font-weight: 700;
        letter-spacing: 0.12em; text-transform: uppercase;
        color: var(--c-muted);
    }

    .live-badge {
        display: flex; align-items: center; gap: 6px;
        font-size: 0.68rem; font-weight: 700;
        letter-spacing: 0.1em;
        color: var(--c-green);
        background: rgba(0,230,118,0.1);
        border: 1px solid rgba(0,230,118,0.25);
        padding: 3px 10px; border-radius: 20px;
    }

    .live-dot {
        width: 6px; height: 6px;
        border-radius: 50%;
        background: var(--c-green);
        box-shadow: 0 0 8px var(--c-green);
        animation: pulse-dot 1.5s ease-in-out infinite;
    }

    .sensor-grid {
        display: grid; grid-template-columns: repeat(3,1fr);
        gap: 12px; margin-bottom: 20px;
    }

    .sensor-box {
        background: rgba(255,255,255,0.04);
        border: 1px solid rgba(66,165,245,0.15);
        border-radius: 13px; padding: 14px 12px;
        text-align: center;
        transition: all 0.22s var(--ease);
    }

    .sensor-box:hover { border-color: rgba(66,165,245,0.35); background:rgba(66,165,245,0.05); }

    .sensor-label {
        font-size: 0.65rem; font-weight: 700;
        letter-spacing: 0.1em; text-transform: uppercase;
        color: var(--c-muted); margin-bottom: 8px;
    }

    .sensor-val {
        font-family: 'Barlow Condensed', sans-serif;
        font-weight: 800; font-size: 2rem;
        color: var(--c-white); line-height: 1;
    }

    .sensor-unit {
        font-size: 0.75rem; font-weight: 600;
        color: var(--c-sky); margin-left: 2px;
    }

    .sensor-sub {
        font-size: 0.65rem; color: var(--c-muted);
        margin-top: 5px;
    }

    /* mini chart in card */
    .mini-chart-wrap { margin-bottom: 16px; }
    canvas.mini-cv { width:100% !important; height:70px !important; }

    .card-status {
        display: flex; align-items: center; gap: 8px;
        padding: 10px 14px;
        background: rgba(0,230,118,0.08);
        border: 1px solid rgba(0,230,118,0.2);
        border-radius: 10px;
        font-size: 0.82rem; font-weight: 500;
        color: rgba(0,230,118,0.9);
    }

    /* ═══════════════════════════════════════
       NOTIFICATION SECTION
    ═══════════════════════════════════════ */
    .notif-section {
        padding: 100px 0;
        position: relative; z-index: 10;
    }

    .section-head { text-align: center; margin-bottom: 56px; }

    .section-title {
        font-family: 'Barlow Condensed', sans-serif;
        font-weight: 900; font-style: italic;
        font-size: clamp(2.2rem, 5vw, 3.8rem);
        letter-spacing: 0.04em; line-height: 1;
        color: var(--c-white);
        text-shadow: 0 0 60px rgba(66,165,245,0.4);
        margin-bottom: 14px;
    }

    .section-desc {
        font-size: 0.95rem; color: var(--c-muted);
        max-width: 520px; margin: 0 auto; line-height: 1.7;
    }

    .notif-cards { display:flex; flex-direction:column; gap:14px; max-width:800px; margin:0 auto; }

    .notif-card {
        display: flex; gap: 16px; align-items: flex-start;
        background: var(--c-panel);
        backdrop-filter: blur(20px);
        border: 1px solid var(--c-border);
        border-radius: 16px;
        padding: 18px 22px;
        position: relative; overflow: hidden;
        transition: all 0.25s var(--ease);
        cursor: default;
    }

    .notif-card:hover { transform:translateX(6px); border-color: rgba(66,165,245,0.35); }
    .notif-card.warn  { border-left: 3px solid var(--c-yellow); }
    .notif-card.safe  { border-left: 3px solid var(--c-green); }
    .notif-card.alert { border-left: 3px solid var(--c-red); }

    .notif-card-icon {
        width:40px; height:40px; border-radius:12px;
        display:flex; align-items:center; justify-content:center;
        flex-shrink:0;
    }

    .notif-card-icon svg { width:20px; height:20px; fill:none; stroke-width:2; stroke-linecap:round; stroke-linejoin:round; }

    .nc-type {
        font-size:0.7rem; font-weight:700;
        letter-spacing:0.12em; text-transform:uppercase;
        margin-bottom:5px;
    }

    .nc-msg { font-size:0.9rem; line-height:1.5; color:var(--c-text); }

    /* ═══════════════════════════════════════
       FEATURES SECTION
    ═══════════════════════════════════════ */
    .features-section {
        padding: 100px 0;
        position: relative; z-index: 10;
    }

    /* Separator glow line */
    .glow-sep {
        width: 100%; height: 1px;
        background: linear-gradient(90deg, transparent, rgba(66,165,245,0.3), rgba(0,180,216,0.2), transparent);
        margin-bottom: 100px;
        position: relative; z-index: 10;
    }

    .features-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 20px;
    }

    .feat-card {
        background: var(--c-panel);
        backdrop-filter: blur(20px);
        border: 1px solid var(--c-border);
        border-radius: var(--r);
        padding: 28px 24px;
        position: relative; overflow: hidden;
        transition: all 0.28s var(--ease);
    }

    .feat-card::before {
        content:'';
        position:absolute; top:0; left:0; right:0; height:2px;
        background: linear-gradient(90deg, var(--c-sky), var(--c-cyan));
        transform: scaleX(0);
        transform-origin: left;
        transition: transform 0.35s var(--ease);
    }

    .feat-card:hover { transform:translateY(-6px); border-color:rgba(66,165,245,0.35); box-shadow:0 20px 50px rgba(0,0,0,0.4),0 0 30px rgba(21,101,192,0.12); }
    .feat-card:hover::before { transform:scaleX(1); }

    .feat-icon {
        width:50px; height:50px; border-radius:14px;
        background: linear-gradient(135deg, rgba(21,101,192,0.3), rgba(21,101,192,0.1));
        border: 1px solid rgba(66,165,245,0.2);
        display:flex; align-items:center; justify-content:center;
        margin-bottom:18px;
        transition: all 0.25s var(--ease);
    }

    .feat-card:hover .feat-icon {
        background: linear-gradient(135deg, rgba(21,101,192,0.5), rgba(21,101,192,0.2));
        box-shadow: 0 0 20px rgba(21,101,192,0.25);
    }

    .feat-icon svg { width:24px; height:24px; stroke:var(--c-sky); fill:none; stroke-width:1.8; stroke-linecap:round; stroke-linejoin:round; }

    .feat-title {
        font-family:'Barlow Condensed', sans-serif;
        font-weight:800; font-size:1.15rem;
        letter-spacing:0.04em;
        color:var(--c-white); margin-bottom:10px;
    }

    .feat-desc { font-size:0.86rem; color:var(--c-muted); line-height:1.65; }

    /* ═══════════════════════════════════════
       TEAM / BIODATA SECTION
    ═══════════════════════════════════════ */
    .team-section {
        padding: 100px 0;
        position: relative; z-index: 10;
    }

    .team-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 28px;
        max-width: 860px;
        margin: 0 auto;
    }

    .team-card {
        position: relative;
        background: linear-gradient(145deg, rgba(6,18,52,0.92) 0%, rgba(4,12,38,0.96) 100%);
        backdrop-filter: blur(30px);
        border: 1px solid rgba(66,165,245,0.22);
        border-radius: 22px;
        overflow: hidden;
        transition: all 0.3s var(--ease);
        box-shadow: 0 20px 60px rgba(0,0,0,0.45), 0 0 40px rgba(21,101,192,0.08);
    }

    .team-card:hover {
        transform: translateY(-8px);
        border-color: rgba(66,165,245,0.4);
        box-shadow: 0 30px 80px rgba(0,0,0,0.55), 0 0 60px rgba(21,101,192,0.18);
    }

    /* Conic spin border removed per user request */

    /* Top gradient banner */
    .card-banner {
        height: 90px;
        background: linear-gradient(135deg, rgba(21,101,192,0.55) 0%, rgba(0,180,216,0.3) 50%, rgba(21,101,192,0.2) 100%);
        position: relative; overflow: hidden;
    }

    .card-banner::after {
        content:'';
        position:absolute; inset:0;
        background: repeating-linear-gradient(
            45deg,
            rgba(255,255,255,0.02) 0px,
            rgba(255,255,255,0.02) 1px,
            transparent 1px,
            transparent 18px
        );
    }

    /* Decorative circles */
    .banner-circle {
        position:absolute;
        border-radius:50%;
        border: 1px solid rgba(66,165,245,0.2);
    }

    .bc1 { width:80px;height:80px; top:-20px; right:20px; }
    .bc2 { width:50px;height:50px; top:10px; right:60px; border-color:rgba(0,180,216,0.15); }

    .card-body { padding: 0 28px 28px; }

    /* Avatar floats over banner */
    .team-avatar-wrap {
        display:flex; align-items:flex-end;
        gap:16px;
        margin-top:-30px;
        margin-bottom:16px;
    }

    .team-avatar {
        width: 64px; height: 64px;
        border-radius: 16px;
        background: linear-gradient(135deg, var(--c-blue), var(--c-sky));
        display:flex; align-items:center; justify-content:center;
        font-family:'Barlow Condensed', sans-serif;
        font-weight:900; font-size:1.6rem;
        color:#fff;
        border: 3px solid rgba(4,13,31,0.9);
        box-shadow: 0 0 24px rgba(21,101,192,0.5);
        flex-shrink:0;
        position:relative; z-index:2;
        transition: box-shadow 0.3s;
    }

    .team-card:hover .team-avatar { box-shadow: 0 0 36px rgba(21,101,192,0.75), 0 0 60px rgba(66,165,245,0.3); }

    .team-role-badge {
        font-size:0.68rem; font-weight:700;
        letter-spacing:0.12em; text-transform:uppercase;
        padding: 4px 12px; border-radius:20px;
        background: rgba(66,165,245,0.12);
        border: 1px solid rgba(66,165,245,0.25);
        color: var(--c-sky);
        margin-bottom:4px;
        display:inline-block;
    }

    .team-name {
        font-family:'Barlow Condensed', sans-serif;
        font-weight:900; font-size:1.45rem;
        letter-spacing:0.03em;
        color:var(--c-white);
        line-height:1;
        margin-bottom:6px;
    }

    .team-nim {
        font-size:0.78rem; font-weight:600;
        color:var(--c-muted); letter-spacing:0.06em;
        margin-bottom:14px;
    }

    .team-divider {
        height:1px;
        background: linear-gradient(90deg, rgba(66,165,245,0.3), transparent);
        margin-bottom:14px;
    }

    .team-info-list {
        display:flex; flex-direction:column; gap:8px;
        margin-bottom:18px;
    }

    .team-info-row {
        display:flex; align-items:center; gap:10px;
        font-size:0.84rem;
    }

    .ti-icon {
        width:28px; height:28px; border-radius:8px;
        background:rgba(66,165,245,0.1);
        border:1px solid rgba(66,165,245,0.15);
        display:flex; align-items:center; justify-content:center;
        flex-shrink:0;
    }

    .ti-icon svg { width:14px; height:14px; stroke:var(--c-sky); fill:none; stroke-width:2; stroke-linecap:round; }

    .ti-label { color:var(--c-muted); flex-shrink:0; min-width:80px; font-size:0.78rem; }
    .ti-val   { color:var(--c-text); font-weight:500; }

    .team-skills {
        display:flex; flex-wrap:wrap; gap:6px;
        margin-bottom:18px;
    }

    .skill-tag {
        font-size:0.68rem; font-weight:700;
        letter-spacing:0.06em; text-transform:uppercase;
        padding: 4px 10px; border-radius:7px;
        background:rgba(255,255,255,0.05);
        border:1px solid rgba(255,255,255,0.08);
        color:var(--c-muted);
        transition: all 0.2s;
    }

    .team-card:hover .skill-tag { border-color:rgba(66,165,245,0.2); color:rgba(150,200,255,0.8); }

    .team-socials {
        display:flex; gap:8px;
    }

    .social-btn {
        width:34px; height:34px; border-radius:9px;
        background:rgba(255,255,255,0.04);
        border:1px solid rgba(255,255,255,0.08);
        display:flex; align-items:center; justify-content:center;
        cursor:pointer;
        transition: all 0.22s var(--ease);
        text-decoration:none;
    }

    .social-btn svg { width:16px; height:16px; stroke:var(--c-muted); fill:none; stroke-width:2; stroke-linecap:round; stroke-linejoin:round; }

    .social-btn:hover { background:rgba(66,165,245,0.12); border-color:rgba(66,165,245,0.3); }
    .social-btn:hover svg { stroke:var(--c-sky); }

    /* ═══════════════════════════════════════
       STATS STRIP
    ═══════════════════════════════════════ */
    .stats-strip {
        position:relative; z-index:10;
        padding:60px 0;
    }

    .stats-row {
        display:grid; grid-template-columns:repeat(4,1fr);
        gap:1px;
        background: var(--c-border);
        border-radius:18px; overflow:hidden;
        border:1px solid var(--c-border);
    }

    .stat-box {
        background: var(--c-panel);
        backdrop-filter:blur(20px);
        padding:28px 20px; text-align:center;
        transition: background 0.22s;
    }

    .stat-box:hover { background: rgba(8,25,65,0.95); }

    .stat-num {
        font-family:'Barlow Condensed', sans-serif;
        font-weight:900; font-size:2.8rem;
        line-height:1; color:var(--c-white);
        background: linear-gradient(90deg, var(--c-sky), var(--c-cyan));
        -webkit-background-clip:text; -webkit-text-fill-color:transparent; background-clip:text;
        margin-bottom:6px;
    }

    .stat-lbl { font-size:0.8rem; color:var(--c-muted); letter-spacing:0.06em; }

    /* ═══════════════════════════════════════
       FOOTER
    ═══════════════════════════════════════ */
    .footer {
        position:relative; z-index:10;
        border-top:1px solid var(--c-border);
        padding:40px 0 28px;
        text-align:center;
    }

    .footer-logo {
        display:flex; align-items:center; justify-content:center;
        gap:10px; margin-bottom:16px;
    }

    .footer-logo img { width:30px; filter:drop-shadow(0 0 8px rgba(66,165,245,0.6)); }

    .footer-logo-text {
        font-family:'Barlow Condensed', sans-serif;
        font-weight:900; font-style:italic;
        font-size:1.1rem; color:var(--c-white);
        text-shadow:0 0 16px rgba(66,165,245,0.4);
    }

    .footer-copy { font-size:0.78rem; color:var(--c-muted); letter-spacing:0.06em; }

    /* ═══════════════════════════════════════
       SCROLL REVEAL
    ═══════════════════════════════════════ */
    .reveal {
        opacity:0; transform:translateY(30px);
        transition: opacity 0.7s var(--ease), transform 0.7s var(--ease);
    }

    .reveal.visible { opacity:1; transform:translateY(0); }

    /* ═══════════════════════════════════════
       RESPONSIVE
    ═══════════════════════════════════════ */
    @media (max-width:900px) {
        .hero-inner { grid-template-columns:1fr; gap:40px; }
        .hero-right { order:-1; }
        .features-grid { grid-template-columns:repeat(2,1fr); }
        .team-grid { grid-template-columns:1fr; max-width:480px; }
        .stats-row { grid-template-columns:repeat(2,1fr); }
        .nav-links { gap:2px; }
        .nav-links li:not(:last-child) a { display:none; }
    }

    @media (max-width:600px) {
        .features-grid { grid-template-columns:1fr; }
        .hero-title { font-size:2.8rem; }
        .sensor-grid { grid-template-columns:1fr 1fr 1fr; gap:8px; }
        .sensor-val { font-size:1.5rem; }
        .stats-row { grid-template-columns:repeat(2,1fr); }
    }
    </style>
</head>
<body>

<!-- ══ CANVAS WAVE BG ══ -->
<canvas id="bg-canvas"></canvas>
<div id="particles-wrap"></div>

<!-- ══════════ NAVBAR ══════════ -->
<nav class="navbar" id="navbar">
    <div class="nav-inner">
        <a href="#" class="nav-logo">
            {{-- Ganti src dengan path logo Anda --}}
            <img src="{{ asset('images/logo_white.png') }}" alt="SP" onerror="this.style.display='none'">
            <span class="nav-logo-text">SPOILYTICS</span>
        </a>
        <ul class="nav-links">
            <li><a href="#notifikasi">Notifikasi</a></li>
            <li><a href="#fitur">Fitur</a></li>
            <li><a href="#tim">Tim</a></li>
            <li><a href="{{ route('login') }}" class="nav-cta">LOGIN</a></li>
        </ul>
    </div>
</nav>

<!-- ══════════ HERO ══════════ -->
<section class="hero section">
    <div class="container">
        <div class="hero-inner">
            <div class="hero-left">
                <div class="tag"><div class="tag-dot"></div>Sistem Monitoring Real-Time</div>
                <h1 class="hero-title">
                    SMART SYSTEM<br>
                    <span>FOOD DETECTION</span>
                </h1>
                <p class="hero-desc">
                    Hadir sebagai solusi cerdas, sistem pemantau makanan ini memanfaatkan teknologi sensor dan kecerdasan buatan untuk memantau tingkat kesegaran secara akurat, cepat, dan real-time.
                </p>
                <div class="hero-btns">
                    <a href="{{ route('login') }}" class="btn-primary">
                        <svg style="width:17px;height:17px;stroke:#fff;fill:none;stroke-width:2;stroke-linecap:round;" viewBox="0 0 24 24"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" y1="12" x2="3" y2="12"/></svg>
                        Masuk Dashboard
                    </a>
                    <a href="#fitur" class="btn-outline">
                        <svg style="width:17px;height:17px;stroke:currentColor;fill:none;stroke-width:2;stroke-linecap:round;" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><polyline points="8 12 12 16 16 12"/><line x1="12" y1="8" x2="12" y2="16"/></svg>
                        Pelajari Lebih
                    </a>
                </div>
            </div>

            <div class="hero-right">
                <div class="hero-card">
                    <div class="hero-card-head">
                        <div class="hero-card-title">Live Sensor Data</div>
                        <div class="live-badge"><div class="live-dot"></div>LIVE</div>
                    </div>

                    @php
                        $thresholdWaspada = (int) config('sensor.threshold_waspada');
                        $thresholdBahaya = (int) config('sensor.threshold_bahaya');
                    @endphp
                    <div class="sensor-grid">
                        <div class="sensor-box">
                            <div class="sensor-label">Kadar Gas (MQ-135)</div>
                            <div><span class="sensor-val">{{ $latestSensor ? number_format($latestSensor->nh3_ppm, 2) : '--' }}</span><span class="sensor-unit">ppm</span></div>
                            <div class="sensor-sub">Aman ≤ {{ $thresholdWaspada }} ppm · Waspada {{ $thresholdWaspada + 1 }}–{{ $thresholdBahaya - 1 }} · Berbahaya ≥ {{ $thresholdBahaya }}</div>
                        </div>
                        <div class="sensor-box">
                            <div class="sensor-label">Suhu</div>
                            <div><span class="sensor-val">{{ $latestSensor ? number_format($latestSensor->suhu_c, 1) : '--' }}</span><span class="sensor-unit">°C</span></div>
                            <div class="sensor-sub">Normal</div>
                        </div>
                        <div class="sensor-box">
                            <div class="sensor-label">Kelembaban</div>
                            <div><span class="sensor-val">{{ $latestSensor ? number_format($latestSensor->kelembaban, 1) : '--' }}</span><span class="sensor-unit">%</span></div>
                            <div class="sensor-sub">Normal</div>
                        </div>
                    </div>

                    <div class="mini-chart-wrap">
                        <canvas class="mini-cv" id="hero-chart"></canvas>
                    </div>

                    <div class="card-status" style="{{ $latestSensor && $latestSensor->status === 'danger' ? 'background: rgba(255,82,82,0.1); border-color: rgba(255,82,82,0.25); color: #FF5252;' : ($latestSensor && $latestSensor->status === 'warning' ? 'background: rgba(255,215,64,0.1); border-color: rgba(255,215,64,0.25); color: #FFD740;' : '') }}">
                        <div class="live-dot" style="{{ $latestSensor && $latestSensor->status === 'danger' ? 'background: #FF5252; box-shadow: 0 0 8px #FF5252;' : ($latestSensor && $latestSensor->status === 'warning' ? 'background: #FFD740; box-shadow: 0 0 8px #FFD740;' : '') }}"></div>
                        Status Makanan : 
                        @if($latestSensor)
                            @if($latestSensor->status === 'danger')
                                BERBAHAYA — Tidak Layak Konsumsi
                            @elseif($latestSensor->status === 'warning')
                                WASPADA — Perlu Perhatian
                            @elseif($latestSensor->status === 'normal')
                                AMAN — Pembacaan Sensor Normal
                            @else
                                BELUM DIKETAHUI — Periksa Hasil Sensor
                            @endif
                        @else
                            Menunggu Data...
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ══════════ STATS STRIP ══════════ -->
<div class="stats-strip section reveal">
    <div class="container">
        <div class="stats-row">
            <div class="stat-box"><div class="stat-num">99.8%</div><div class="stat-lbl">Akurasi Deteksi</div></div>
            <div class="stat-box"><div class="stat-num">3</div><div class="stat-lbl">Jenis Sensor</div></div>
            <div class="stat-box"><div class="stat-num">24/7</div><div class="stat-lbl">Monitoring</div></div>
            <div class="stat-box"><div class="stat-num">&lt;1s</div><div class="stat-lbl">Response Time</div></div>
        </div>
    </div>
</div>

<div class="glow-sep"></div>

<!-- ══════════ SYSTEM NOTIFICATION ══════════ -->
<section class="notif-section section" id="notifikasi">
    <div class="container">
        <div class="section-head reveal">
            <div class="tag" style="display:inline-flex"><div class="tag-dot"></div>Sistem Notifikasi</div>
            <div class="section-title">SYSTEM NOTIFICATION</div>
            <p class="section-desc">Setiap perubahan kondisi makanan menghasilkan notifikasi dengan timestamp otomatis untuk tindakan cepat dan tepat.</p>
        </div>

        <div class="notif-cards">
            <div class="notif-card warn reveal">
                <div class="notif-card-icon" style="background:rgba(255,215,64,0.1)">
                    <svg style="stroke:#FFD740" viewBox="0 0 24 24"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                </div>
                <div>
                    <div class="nc-type" style="color:#FFD740">⚠ PERINGATAN AKTIF</div>
                    <div class="nc-msg">Peningkatan level aktif dan siap mendeteksi perubahan kondisi makanan secara real-time dengan notifikasi instan.</div>
                </div>
            </div>

            <div class="notif-card safe reveal">
                <div class="notif-card-icon" style="background:rgba(0,230,118,0.1)">
                    <svg style="stroke:#00E676" viewBox="0 0 24 24"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                </div>
                <div>
                    <div class="nc-type" style="color:#00E676">● STATUS : AMAN</div>
                    <div class="nc-msg">Hasil deteksi smen makanan dapat di konsumsi — semua parameter sensor dalam batas normal yang aman.</div>
                </div>
            </div>

            <div class="notif-card warn reveal">
                <div class="notif-card-icon" style="background:rgba(255,215,64,0.1)">
                    <svg style="stroke:#FFD740" viewBox="0 0 24 24"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                </div>
                <div>
                    <div class="nc-type" style="color:#FFD740">▲ STATUS : WASPADA</div>
                    <div class="nc-msg">Hasil deteksi menunjukkan ada peningkatan gas, perlu pemantauan segera sebelum kondisi memburuk.</div>
                </div>
            </div>

            <div class="notif-card alert reveal">
                <div class="notif-card-icon" style="background:rgba(255,82,82,0.1)">
                    <svg style="stroke:#FF5252" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                </div>
                <div>
                    <div class="nc-type" style="color:#FF5252">✕ STATUS : BERBAHAYA</div>
                    <div class="nc-msg">Sensor mendeteksi bahaya kritis, segera lakukan tindakan evakuasi dan pembuangan makanan yang terkontaminasi.</div>
                </div>
            </div>
        </div>
    </div>
</section>

<div class="glow-sep"></div>

<!-- ══════════ FEATURES ══════════ -->
<section class="features-section section" id="fitur">
    <div class="container">
        <div class="section-head reveal">
            <div class="tag" style="display:inline-flex"><div class="tag-dot"></div>Teknologi Unggulan</div>
            <div class="section-title">FITUR APLIKASI</div>
            <p class="section-desc">Beragam fitur yang tersedia siap untuk Anda gunakan demi mendukung kebutuhan Anda.</p>
        </div>

        <div class="features-grid">
            <div class="feat-card reveal">
                <div class="feat-icon">
                    <svg viewBox="0 0 24 24"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></svg>
                </div>
                <div class="feat-title">Deteksi Akurat</div>
                <div class="feat-desc">Sensor gas MQ-135 mendeteksi secara realtime, perhitungan otomatis saat melebihi level.</div>
            </div>

            <div class="feat-card reveal">
                <div class="feat-icon">
                    <svg viewBox="0 0 24 24"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                </div>
                <div class="feat-title">Sistem Notifikasi</div>
                <div class="feat-desc">Notifikasi berjenjang dengan timestamp lengkap di setiap perubahan kondisi untuk respon cepat.</div>
            </div>

            <div class="feat-card reveal">
                <div class="feat-icon">
                    <svg viewBox="0 0 24 24"><polyline points="23 6 13.5 15.5 8.5 10.5 1 18"/><polyline points="17 6 23 6 23 12"/></svg>
                </div>
                <div class="feat-title">Grafik Real-Time</div>
                <div class="feat-desc">Visualisasi data sensor secara grafik yang terperinci secara otomatis dan dapat dipantau kapan saja.</div>
            </div>

            <div class="feat-card reveal">
                <div class="feat-icon">
                    <svg viewBox="0 0 24 24"><path d="M14.5 10c-.83 0-1.5-.67-1.5-1.5v-5c0-.83.67-1.5 1.5-1.5s1.5.67 1.5 1.5v5c0 .83-.67 1.5-1.5 1.5z"/><path d="M20.5 10H19V8.5c0-.83.67-1.5 1.5-1.5s1.5.67 1.5 1.5-.67 1.5-1.5 1.5z"/><path d="M9.5 14c.83 0 1.5.67 1.5 1.5v5c0 .83-.67 1.5-1.5 1.5S8 21.33 8 20.5v-5c0-.83.67-1.5 1.5-1.5z"/><path d="M3.5 14H5v1.5c0 .83-.67 1.5-1.5 1.5S2 16.33 2 15.5 2.67 14 3.5 14z"/><path d="M14 14.5c0-.83.67-1.5 1.5-1.5h5c.83 0 1.5.67 1.5 1.5s-.67 1.5-1.5 1.5h-5c-.83 0-1.5-.67-1.5-1.5z"/><path d="M15.5 19H14v1.5c0 .83.67 1.5 1.5 1.5s1.5-.67 1.5-1.5-.67-1.5-1.5-1.5z"/><path d="M10 9.5C10 8.67 9.33 8 8.5 8h-5C2.67 8 2 8.67 2 9.5S2.67 11 3.5 11h5c.83 0 1.5-.67 1.5-1.5z"/><path d="M8.5 5H10V3.5C10 2.67 9.33 2 8.5 2S7 2.67 7 3.5 7.67 5 8.5 5z"/></svg>
                </div>
                <div class="feat-title">Riwayat Deteksi</div>
                <div class="feat-desc">Seluruh pembacaan sensor tersimpan bersama timestampnya pada database untuk keperluan audit dan analisa.</div>
            </div>

            <div class="feat-card reveal">
                <div class="feat-icon">
                    <svg viewBox="0 0 24 24"><ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"/><path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"/></svg>
                </div>
                <div class="feat-title">Penyimpanan Data</div>
                <div class="feat-desc">Data yang tersimpan dari riwayat deteksi dapat di unduh sebagai kebutuhan keperluan lebih lanjut.</div>
            </div>

            <div class="feat-card reveal">
                <div class="feat-icon">
                    <svg viewBox="0 0 24 24"><path d="M2.22 2.22a.75.75 0 0 0 0 1.06l1.36 1.36A9.955 9.955 0 0 0 2 10c0 5.52 4.48 10 10 10 2.31 0 4.44-.79 6.13-2.1l1.43 1.43a.75.75 0 1 0 1.06-1.06L3.28 2.22a.75.75 0 0 0-1.06 0z"/><path d="M10.59 6.1A4 4 0 0 1 15.9 11.4"/><path d="M10 2C5.3 2 1.4 5.4.2 10"/><path d="M17.8 7A9.97 9.97 0 0 1 20 13.5"/></svg>
                </div>
                <div class="feat-title">Monitoring Suhu</div>
                <div class="feat-desc">Sensor suhu memantau lingkungan untuk mencegah pertumbuhan bakteri dan menjaga kualitas makanan.</div>
            </div>
        </div>
    </div>
</section>

<div class="glow-sep"></div>

<!-- ══════════ TEAM / BIODATA ══════════ -->
<section class="team-section section" id="tim">
    <div class="container">
        <div class="section-head reveal">
            <div class="tag" style="display:inline-flex"><div class="tag-dot"></div>Developer Team</div>
            <div class="section-title">TIM PENGEMBANG</div>
            <p class="section-desc">Kenali para pengembang di balik sistem deteksi makanan cerdas ini.</p>
        </div>

        <div class="team-grid">

            <!-- ══ CARD 1 — Muhammad Arthur Putra Guntur ══ -->
            <div class="team-card reveal">
                <div class="card-banner">
                    <div class="banner-circle bc1"></div>
                    <div class="banner-circle bc2"></div>
                    <!-- floating name on banner -->
                    <div style="position:absolute;bottom:12px;left:20px;font-family:'Barlow Condensed',sans-serif;font-weight:900;font-size:0.75rem;letter-spacing:0.18em;text-transform:uppercase;color:rgba(255,255,255,0.25);z-index:1">Full-Stack Developer</div>
                </div>
                <div class="card-body">
                    <div class="team-avatar-wrap">
                        <div class="team-avatar" style="font-size:1.3rem">MA</div>
                        <div>
                            <div class="team-role-badge">Full-Stack Developer</div>
                            <div style="font-size:0.68rem;color:var(--c-muted);margin-top:2px;letter-spacing:0.04em">Spoilytics Project</div>
                        </div>
                    </div>

                    <div class="team-name">MUHAMMAD ARTHUR<br>PUTRA GUNTUR</div>
                    <div class="team-nim">NIM: <!-- isi NIM Arthur di sini --></div>

                    <div class="team-divider"></div>

                    <div class="team-info-list">
                        <div class="team-info-row">
                            <div class="ti-icon"><svg viewBox="0 0 24 24"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07A19.5 19.5 0 0 1 4.69 12 19.79 19.79 0 0 1 1.6 3.4 2 2 0 0 1 3.57 1.24h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L7.91 8.79a16 16 0 0 0 6 6l.87-.87a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 21.46 16z"/></svg></div>
                            <span class="ti-label">Telepon</span>
                            <span class="ti-val">+62 <!-- isi nomor --></span>
                        </div>
                        <div class="team-info-row">
                            <div class="ti-icon"><svg viewBox="0 0 24 24"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg></div>
                            <span class="ti-label">Email</span>
                            <span class="ti-val"><!-- isi email arthur --></span>
                        </div>
                        <div class="team-info-row">
                            <div class="ti-icon"><svg viewBox="0 0 24 24"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg></div>
                            <span class="ti-label">Jurusan</span>
                            <span class="ti-val">Teknik Informatika</span>
                        </div>
                        <div class="team-info-row">
                            <div class="ti-icon"><svg viewBox="0 0 24 24"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg></div>
                            <span class="ti-label">Kota</span>
                            <span class="ti-val"><!-- isi kota --></span>
                        </div>
                    </div>

                    <div style="font-size:0.7rem;font-weight:700;letter-spacing:0.1em;text-transform:uppercase;color:var(--c-muted);margin-bottom:8px">Keahlian</div>
                    <div class="team-skills">
                        <span class="skill-tag">Laravel</span>
                        <span class="skill-tag">PHP</span>
                        <span class="skill-tag">JavaScript</span>
                        <span class="skill-tag">MySQL</span>
                        <span class="skill-tag">IoT</span>
                        <span class="skill-tag">HTML/CSS</span>
                    </div>

                    <div class="team-socials">
                        <a href="https://github.com/ArtsLearning-" target="_blank" class="social-btn" title="GitHub">
                            <svg viewBox="0 0 24 24"><path d="M9 19c-5 1.5-5-2.5-7-3m14 6v-3.87a3.37 3.37 0 0 0-.94-2.61c3.14-.35 6.44-1.54 6.44-7A5.44 5.44 0 0 0 20 4.77 5.07 5.07 0 0 0 19.91 1S18.73.65 16 2.48a13.38 13.38 0 0 0-7 0C6.27.65 5.09 1 5.09 1A5.07 5.07 0 0 0 5 4.77a5.44 5.44 0 0 0-1.5 3.78c0 5.42 3.3 6.61 6.44 7A3.37 3.37 0 0 0 9 18.13V22"/></svg>
                        </a>
                        <a href="https://www.linkedin.com/in/muhammad-arthur-putra-guntur-704247352/" target="_blank" class="social-btn" title="LinkedIn">
                            <svg viewBox="0 0 24 24"><path d="M16 8a6 6 0 0 1 6 6v7h-4v-7a2 2 0 0 0-2-2 2 2 0 0 0-2 2v7h-4v-7a6 6 0 0 1 6-6z"/><rect x="2" y="9" width="4" height="12"/><circle cx="4" cy="4" r="2"/></svg>
                        </a>
                        <a href="https://www.instagram.com/mhdtur_kc/" target="_blank" class="social-btn" title="Instagram">
                            <svg viewBox="0 0 24 24"><rect x="2" y="2" width="20" height="20" rx="5" ry="5"/><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"/><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"/></svg>
                        </a>
                    </div>
                </div>
            </div>

            <!-- ══ CARD 2 — Muhammad Deza Awdino ══ -->
            <div class="team-card reveal">
                <div class="card-banner" style="background:linear-gradient(135deg,rgba(0,180,216,0.45) 0%,rgba(21,101,192,0.35) 50%,rgba(0,180,216,0.2) 100%)">
                    <div class="banner-circle bc1" style="border-color:rgba(0,180,216,0.2)"></div>
                    <div class="banner-circle bc2" style="border-color:rgba(66,165,245,0.15)"></div>
                    <div style="position:absolute;bottom:12px;left:20px;font-family:'Barlow Condensed',sans-serif;font-weight:900;font-size:0.75rem;letter-spacing:0.18em;text-transform:uppercase;color:rgba(255,255,255,0.25);z-index:1">Hardware Engineer</div>
                </div>
                <div class="card-body">
                    <div class="team-avatar-wrap">
                        <div class="team-avatar" style="background:linear-gradient(135deg,#00838F,#00B4D8);font-size:1.3rem">MD</div>
                        <div>
                            <div class="team-role-badge" style="background:rgba(0,180,216,0.12);border-color:rgba(0,180,216,0.25);color:#00B4D8">Hardware Engineer</div>
                            <div style="font-size:0.68rem;color:var(--c-muted);margin-top:2px;letter-spacing:0.04em">Spoilytics Project</div>
                        </div>
                    </div>

                    <div class="team-name">MUHAMMAD DEZA<br>AWDINO</div>
                    <div class="team-nim">NIM: <!-- isi NIM Deza di sini --></div>

                    <div class="team-divider" style="background:linear-gradient(90deg,rgba(0,180,216,0.3),transparent)"></div>

                    <div class="team-info-list">
                        <div class="team-info-row">
                            <div class="ti-icon"><svg viewBox="0 0 24 24"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07A19.5 19.5 0 0 1 4.69 12 19.79 19.79 0 0 1 1.6 3.4 2 2 0 0 1 3.57 1.24h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L7.91 8.79a16 16 0 0 0 6 6l.87-.87a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 21.46 16z"/></svg></div>
                            <span class="ti-label">Telepon</span>
                            <span class="ti-val">+62 <!-- isi nomor --></span>
                        </div>
                        <div class="team-info-row">
                            <div class="ti-icon"><svg viewBox="0 0 24 24"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg></div>
                            <span class="ti-label">Email</span>
                            <span class="ti-val"><!-- isi email deza --></span>
                        </div>
                        <div class="team-info-row">
                            <div class="ti-icon"><svg viewBox="0 0 24 24"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg></div>
                            <span class="ti-label">Jurusan</span>
                            <span class="ti-val">Teknik Informatika</span>
                        </div>
                        <div class="team-info-row">
                            <div class="ti-icon"><svg viewBox="0 0 24 24"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg></div>
                            <span class="ti-label">Kota</span>
                            <span class="ti-val"><!-- isi kota --></span>
                        </div>
                    </div>

                    <div style="font-size:0.7rem;font-weight:700;letter-spacing:0.1em;text-transform:uppercase;color:var(--c-muted);margin-bottom:8px">Keahlian</div>
                    <div class="team-skills">
                        <span class="skill-tag">Arduino</span>
                        <span class="skill-tag">Sensor MQ-135</span>
                        <span class="skill-tag">Hardware</span>
                        <span class="skill-tag">IoT</span>
                        <span class="skill-tag">Python</span>
                        <span class="skill-tag">Wiring</span>
                    </div>

                    <div class="team-socials">
                        <a href="https://github.com/dinoslebew" target="_blank" class="social-btn" title="GitHub">
                            <svg viewBox="0 0 24 24"><path d="M9 19c-5 1.5-5-2.5-7-3m14 6v-3.87a3.37 3.37 0 0 0-.94-2.61c3.14-.35 6.44-1.54 6.44-7A5.44 5.44 0 0 0 20 4.77 5.07 5.07 0 0 0 19.91 1S18.73.65 16 2.48a13.38 13.38 0 0 0-7 0C6.27.65 5.09 1 5.09 1A5.07 5.07 0 0 0 5 4.77a5.44 5.44 0 0 0-1.5 3.78c0 5.42 3.3 6.61 6.44 7A3.37 3.37 0 0 0 9 18.13V22"/></svg>
                        </a>
                        <a href="https://www.linkedin.com/in/muhammad-deza-awdino-558525384/" target="_blank" class="social-btn" title="LinkedIn">
                            <svg viewBox="0 0 24 24"><path d="M16 8a6 6 0 0 1 6 6v7h-4v-7a2 2 0 0 0-2-2 2 2 0 0 0-2 2v7h-4v-7a6 6 0 0 1 6-6z"/><rect x="2" y="9" width="4" height="12"/><circle cx="4" cy="4" r="2"/></svg>
                        </a>
                        <a href="https://www.instagram.com/dezaawdino" target="_blank" class="social-btn" title="Instagram">
                            <svg viewBox="0 0 24 24"><rect x="2" y="2" width="20" height="20" rx="5" ry="5"/><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"/><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"/></svg>
                        </a>
                    </div>
                </div>
            </div>

        </div>
    </div>
</section>

<!-- ══════════ FOOTER ══════════ -->
<footer class="footer section">
    <div class="container">
        <div class="footer-logo">
            <img src="{{ asset('images/logo_white.png') }}" alt="SP" onerror="this.style.display='none'">
            <span class="footer-logo-text">SPOILYTICS</span>
        </div>
        <div class="footer-copy">copyright © spoilytics 2025</div>
    </div>
</footer>

<!-- ══════════ SCRIPTS ══════════ -->
<script>
/* ── Wave canvas ── */
(function(){
    const cv = document.getElementById('bg-canvas');
    const ctx = cv.getContext('2d');
    let W, H, f = 0;
    const WV = [
        {y:.70,amp:.07,freq:1.3,spd:.30,ph:0.0, r:21, g:101,b:192,a:.55},
        {y:.74,amp:.06,freq:1.8,spd:.44,ph:1.1, r:13, g:71, b:161,a:.42},
        {y:.78,amp:.05,freq:2.2,spd:.58,ph:2.3, r:66, g:165,b:245,a:.28},
        {y:.82,amp:.04,freq:2.8,spd:.72,ph:0.7, r:0,  g:180,b:216,a:.20},
        {y:.64,amp:.05,freq:1.0,spd:.22,ph:3.0, r:25, g:118,b:210,a:.16},
        {y:.86,amp:.03,freq:3.2,spd:.90,ph:1.8, r:100,g:180,b:255,a:.12},
    ];
    function resize(){ W = cv.width = window.innerWidth; H = cv.height = window.innerHeight; }
    resize(); window.addEventListener('resize', resize);
    (function draw(){
        f++; const t = f * 0.012;
        ctx.clearRect(0,0,W,H);
        const bg = ctx.createLinearGradient(0,0,0,H);
        bg.addColorStop(0,'#030c1c'); bg.addColorStop(1,'#030a18');
        ctx.fillStyle = bg; ctx.fillRect(0,0,W,H);
        const bl = ctx.createRadialGradient(W*.12,H*.5,0,W*.12,H*.5,W*.6);
        bl.addColorStop(0,'rgba(21,101,192,0.25)'); bl.addColorStop(1,'transparent');
        ctx.fillStyle = bl; ctx.fillRect(0,0,W,H);
        for(const w of WV){
            ctx.beginPath(); ctx.moveTo(0,H);
            for(let x=0;x<=W;x++){
                const nx=x/W;
                const y=w.y*H+Math.sin(nx*Math.PI*2*w.freq+t*w.spd+w.ph)*w.amp*H
                            +Math.sin(nx*Math.PI*2*w.freq*.6+t*w.spd*1.3+w.ph*1.7)*w.amp*H*.4;
                ctx.lineTo(x,y);
            }
            ctx.lineTo(W,H); ctx.closePath();
            const wg=ctx.createLinearGradient(0,(w.y-w.amp)*H,0,H);
            wg.addColorStop(0,`rgba(${w.r},${w.g},${w.b},${w.a})`);
            wg.addColorStop(1,`rgba(${w.r},${w.g},${w.b},0.02)`);
            ctx.fillStyle=wg; ctx.fill();
        }
        const vig=ctx.createRadialGradient(W/2,H/2,H*.04,W/2,H/2,H*.9);
        vig.addColorStop(0,'transparent'); vig.addColorStop(1,'rgba(1,4,14,0.68)');
        ctx.fillStyle=vig; ctx.fillRect(0,0,W,H);
        requestAnimationFrame(draw);
    })();
})();

/* ── Particles ── */
(function(){
    const wrap=document.getElementById('particles-wrap');
    for(let i=0;i<28;i++){
        const el=document.createElement('div');
        el.className='ptcl';
        const sz=Math.random()*3+1;
        Object.assign(el.style,{
            width:sz+'px', height:sz+'px',
            left:(Math.random()*100)+'%',
            animationDelay:(Math.random()*20)+'s',
            animationDuration:(12+Math.random()*16)+'s',
        });
        wrap.appendChild(el);
    }
})();

/* ── Navbar scroll ── */
window.addEventListener('scroll',()=>{
    document.getElementById('navbar').classList.toggle('scrolled', window.scrollY > 30);
});

/* ── Hero mini chart ── */
(function(){
    const cv=document.getElementById('hero-chart');
    if(!cv) return;
    const ctx=cv.getContext('2d');
    const W=cv.offsetWidth||400, H=70;
    cv.width=W; cv.height=H;
    const sensorConfig = @json(config('sensor'));
    // Data ilustrasi untuk pratinjau grafik pada hero (skala ratusan ppm MQ-135)
    const data=[152,178,165,218,204,236,215,258,224,195,242];
    const limit=Number(sensorConfig.threshold_waspada);
    const mn=Math.min(...data,limit)*.9, mx=Math.max(...data,limit)*1.05;
    const n=data.length;
    function xp(i){ return (i/(n-1))*W; }
    function yp(v){ return H - ((v-mn)/(mx-mn))*H*.85 - H*.05; }
    // limit line
    ctx.beginPath();
    for(let i=0;i<n;i++) i===0?ctx.moveTo(xp(i),yp(limit)):ctx.lineTo(xp(i),yp(limit));
    ctx.strokeStyle='rgba(255,215,64,0.4)'; ctx.lineWidth=1; ctx.setLineDash([4,4]); ctx.stroke(); ctx.setLineDash([]);
    // data line
    ctx.beginPath();
    data.forEach((v,i)=>i===0?ctx.moveTo(xp(i),yp(v)):ctx.lineTo(xp(i),yp(v)));
    ctx.strokeStyle='#42A5F5'; ctx.lineWidth=2.2; ctx.lineJoin='round'; ctx.lineCap='round';
    ctx.shadowColor='#42A5F5'; ctx.shadowBlur=8; ctx.stroke(); ctx.shadowBlur=0;
    ctx.lineTo(W,H); ctx.lineTo(0,H); ctx.closePath();
    const gr=ctx.createLinearGradient(0,0,0,H);
    gr.addColorStop(0,'rgba(66,165,245,0.22)'); gr.addColorStop(1,'rgba(66,165,245,0)');
    ctx.fillStyle=gr; ctx.fill();
    // dots
    data.forEach((v,i)=>{
        ctx.beginPath(); ctx.arc(xp(i),yp(v),3,0,Math.PI*2);
        ctx.fillStyle=v>limit?'#FFD740':'#42A5F5';
        ctx.shadowColor=v>limit?'#FFD740':'#42A5F5';
        ctx.shadowBlur=6; ctx.fill(); ctx.shadowBlur=0;
    });
})();

/* ── Scroll reveal ── */
const revEls = document.querySelectorAll('.reveal');
const revObs = new IntersectionObserver((entries)=>{
    entries.forEach(e=>{
        if(e.isIntersecting){ e.target.classList.add('visible'); revObs.unobserve(e.target); }
    });
},{threshold:0.12});
revEls.forEach(el=>revObs.observe(el));

/* ── Animate stat numbers ── */
function animateNum(el, target, suffix=''){
    let cur=0; const dur=1800; const start=Date.now();
    const isFloat = target%1!==0;
    function tick(){
        const p=Math.min((Date.now()-start)/dur,1);
        const ease=1-Math.pow(1-p,4);
        cur=target*ease;
        el.textContent=(isFloat?cur.toFixed(1):Math.floor(cur))+suffix;
        if(p<1) requestAnimationFrame(tick);
    }
    tick();
}

const statsObs=new IntersectionObserver((entries)=>{
    entries.forEach(e=>{
        if(!e.isIntersecting) return;
        const nums=e.target.querySelectorAll('.stat-num');
        nums.forEach(n=>{
            const txt=n.textContent;
            if(txt.includes('%')) animateNum(n,parseFloat(txt),'%');
            else if(txt==='24/7'||txt==='<1s') {}
            else if(!isNaN(parseFloat(txt))) animateNum(n,parseFloat(txt));
        });
        statsObs.unobserve(e.target);
    });
},{threshold:0.3});

document.querySelectorAll('.stats-row').forEach(el=>statsObs.observe(el));
</script>

</body>
</html>
