<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard — Spoilytics</title>
    @vite(['resources/css/app.css', 'resources/css/dashboard.css', 'resources/js/app.js'])
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Barlow+Condensed:ital,wght@0,600;0,700;0,800;0,900;1,900&family=Barlow:wght@400;500;600&display=swap');

        *, *::before, *::after { margin: 0; padding: 0; box-sizing: border-box; }

        :root {
            --c-bg:       #040d1f;
            --c-sidebar:  #050f28;
            --c-panel:    rgba(8,25,65,0.78);
            --c-border:   rgba(66,165,245,0.18);
            --c-blue:     #1565C0;
            --c-bright:   #1976D2;
            --c-sky:      #81D4FA;
            --c-cyan:     #00B4D8;
            --c-green:    #00E676;
            --c-yellow:   #FFD740;
            --c-red:      #FF5252;
            --c-white:    #ffffff;
            --c-text:     #ffffff;
            --c-muted:    #e0e0e0;
            --c-card-surface: rgba(255,255,255,0.50);
            --c-card-border:  rgba(13,71,161,0.14);
            --c-on-light:     #0f1f3d;
            --c-muted-light:  #0f1f3d;
            --sb-width:   220px;
            --ease:       cubic-bezier(.4,0,.2,1);
            --radius:     16px;
        }

        html, body { height: 100%; width: 100%; }

        body {
            font-family: 'Barlow', sans-serif;
            background: var(--c-bg);
            color: var(--c-text);
            display: flex;
            overflow: hidden;
        }

        /* ══ CANVAS BG ══ */
        #bg {
            position: fixed; inset: 0;
            width: 100%; height: 100%;
            z-index: 0; pointer-events: none;
        }

        /* ══════════════════════════════════
           DESKTOP SIDEBAR
        ══════════════════════════════════ */
        .sidebar {
            position: fixed; top: 0; left: 0;
            width: var(--sb-width);
            height: 100vh;
            background: linear-gradient(180deg, rgba(5,15,40,0.97) 0%, rgba(4,10,30,0.99) 100%);
            backdrop-filter: blur(20px);
            border-right: 1px solid var(--c-border);
            display: flex;
            flex-direction: column;
            z-index: 100;
            box-shadow: 4px 0 40px rgba(0,0,0,0.5), 1px 0 0 rgba(66,165,245,0.06);
        }

        .sidebar::before {
            content: '';
            position: absolute; top: 0; left: 0; right: 0; height: 180px;
            background: radial-gradient(ellipse at 50% 0%, rgba(21,101,192,0.22) 0%, transparent 70%);
            pointer-events: none;
        }

        .sb-brand {
            display: flex; align-items: center; gap: 10px;
            padding: 24px 20px 20px;
            border-bottom: 1px solid var(--c-border);
        }

        .sb-brand img { width: 38px; height: auto; filter: drop-shadow(0 0 10px rgba(66,165,245,0.7)); }

        .sb-brand-text {
            font-family: 'Barlow Condensed', sans-serif;
            font-weight: 900; font-style: italic;
            font-size: 1.3rem; letter-spacing: 0.04em;
            color: var(--c-white);
            text-shadow: 0 0 20px rgba(66,165,245,0.5);
        }

        .sb-nav {
            flex: 1; padding: 20px 12px;
            display: flex; flex-direction: column; gap: 4px;
        }

        .sb-item {
            display: flex; align-items: center; gap: 12px;
            padding: 11px 14px; border-radius: 12px;
            cursor: pointer; text-decoration: none;
            color: var(--c-muted); font-weight: 500;
            font-size: 0.92rem; letter-spacing: 0.02em;
            transition: all 0.25s var(--ease);
            position: relative; overflow: hidden;
        }

        .sb-item::before {
            content: '';
            position: absolute; inset: 0;
            background: linear-gradient(90deg, rgba(21,101,192,0.15), transparent);
            opacity: 0; transition: opacity 0.25s var(--ease); border-radius: 12px;
        }

        .sb-item:hover { color: var(--c-white); background: rgba(255,255,255,0.05); }
        .sb-item:hover::before { opacity: 1; }

        .sb-item.active {
            color: var(--c-white);
            background: linear-gradient(90deg, rgba(21,101,192,0.35), rgba(21,101,192,0.1));
            border: 1px solid rgba(66,165,245,0.25);
            box-shadow: 0 0 20px rgba(21,101,192,0.15), inset 1px 0 0 rgba(66,165,245,0.4);
        }

        .sb-item.active .sb-dot { background: var(--c-sky); box-shadow: 0 0 8px var(--c-sky); }

        .sb-dot {
            width: 8px; height: 8px; border-radius: 50%;
            background: rgba(120,170,230,0.3); flex-shrink: 0; transition: all 0.25s;
        }

        .sb-icon {
            width: 18px; height: 18px; stroke: currentColor; fill: none;
            stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; flex-shrink: 0;
        }

        .sb-bottom { padding: 16px 12px; border-top: 1px solid var(--c-border); }

        .sb-profile {
            display: flex; align-items: center; gap: 10px;
            padding: 10px 12px; border-radius: 12px;
            cursor: pointer; transition: all 0.25s var(--ease); margin-bottom: 10px;
        }

        .sb-profile:hover { background: rgba(255,255,255,0.06); }

        .sb-avatar {
            width: 36px; height: 36px; border-radius: 10px;
            background: linear-gradient(135deg, var(--c-blue), var(--c-sky));
            display: flex; align-items: center; justify-content: center;
            font-family: 'Barlow Condensed', sans-serif;
            font-weight: 800; font-size: 1rem; color: #fff;
            flex-shrink: 0; box-shadow: 0 0 16px rgba(21,101,192,0.4);
        }

        .sb-profile-info { flex: 1; min-width: 0; }

        .sb-profile-name {
            font-size: 0.88rem; font-weight: 600; color: var(--c-white);
            white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
        }

        .sb-profile-role { font-size: 0.72rem; color: var(--c-muted); letter-spacing: 0.06em; }

        .sb-profile-edit {
            width: 14px; height: 14px; stroke: var(--c-muted);
            fill: none; stroke-width: 2; stroke-linecap: round;
        }

        .logout-form { width: 100%; }

        .logout-btn {
            width: 100%; padding: 10px 14px;
            border: 1px solid rgba(255,82,82,0.25); border-radius: 10px;
            background: rgba(255,82,82,0.08); color: rgba(255,130,130,0.8);
            font-family: 'Barlow Condensed', sans-serif; font-weight: 700;
            font-size: 0.9rem; letter-spacing: 0.12em; cursor: pointer;
            transition: all 0.25s var(--ease);
            display: flex; align-items: center; justify-content: center; gap: 8px;
        }

        .logout-btn:hover {
            background: rgba(255,82,82,0.18); border-color: rgba(255,82,82,0.5);
            color: #FF5252; box-shadow: 0 0 18px rgba(255,82,82,0.15);
        }

        /* ══════════════════════════════════
           MAIN
        ══════════════════════════════════ */
        .main {
            margin-left: var(--sb-width); flex: 1;
            height: 100vh; overflow-y: auto;
            position: relative; z-index: 10;
        }

        .main::-webkit-scrollbar { width: 5px; }
        .main::-webkit-scrollbar-track { background: transparent; }
        .main::-webkit-scrollbar-thumb { background: rgba(66,165,245,0.2); border-radius: 3px; }

        .page { display: none; padding: 28px 28px 40px; animation: fadeIn 0.4s var(--ease) both; }
        .page.active { display: block; }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(12px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        .page-header {
            display: flex; align-items: flex-start;
            justify-content: space-between; margin-bottom: 24px;
        }

        .page-title {
            font-family: 'Barlow Condensed', sans-serif;
            font-weight: 800; font-size: 1.9rem;
            letter-spacing: 0.04em; color: var(--c-white); line-height: 1;
        }

        .page-sub { font-size: 0.78rem; color: var(--c-muted); margin-top: 5px; letter-spacing: 0.04em; }

        .page-date {
            font-size: 0.78rem; color: var(--c-muted-light);
            background: var(--c-card-surface); border: 1px solid var(--c-card-border);
            padding: 6px 14px; border-radius: 8px; letter-spacing: 0.05em;
        }

        /* Stat Cards */
        .stats-grid {
            display: grid; grid-template-columns: repeat(4,1fr);
            gap: 16px; margin-bottom: 20px;
        }

        .stat-card {
            background: var(--c-card-surface); backdrop-filter: blur(18px);
            border: 1px solid var(--c-card-border); border-radius: var(--radius);
            padding: 18px 20px; position: relative; overflow: hidden;
            transition: transform 0.2s var(--ease), box-shadow 0.2s var(--ease);
            box-shadow: 0 0 0 1px rgba(255,255,255,0.55) inset, 0 12px 36px rgba(0,0,0,0.08);
        }

        .stat-card:hover { transform: translateY(-3px); }
        .stat-card::before { content:''; position:absolute; top:0; left:0; right:0; height:2px; background:linear-gradient(90deg,var(--c-sky),var(--c-cyan)); border-radius:2px 2px 0 0; }
        .stat-card.green::before { background:linear-gradient(90deg,#00E676,#00BFA5); }
        .stat-card.yellow::before { background:linear-gradient(90deg,#FFD740,#FF9100); }
        .stat-card.red::before { background:linear-gradient(90deg,#FF5252,#FF1744); }

        .stat-label { font-size:0.72rem; font-weight:600; letter-spacing:0.1em; text-transform:uppercase; color:var(--c-muted-light); margin-bottom:10px; }
        .stat-value { font-family:'Barlow Condensed',sans-serif; font-weight:800; font-size:2.2rem; line-height:1; color:var(--c-on-light); }
        .stat-unit { font-size:0.9rem; font-weight:600; color:var(--c-blue); margin-left:3px; }
        .stat-change { font-size:0.72rem; color:var(--c-muted-light); margin-top:6px; }

        .status-bar {
            display:flex; align-items:center; gap:10px;
            background:var(--c-card-surface); border:1px solid var(--c-card-border);
            border-radius:10px; padding:10px 16px; margin-bottom:20px; font-size:0.8rem;
            box-shadow:0 0 0 1px rgba(255,255,255,0.55) inset,0 8px 28px rgba(0,0,0,0.06);
        }

        .status-dot { width:9px; height:9px; border-radius:50%; background:var(--c-green); box-shadow:0 0 8px var(--c-green); animation:blink 2s ease-in-out infinite; flex-shrink:0; }
        @keyframes blink { 0%,100%{opacity:1} 50%{opacity:0.4} }
        .status-text { color:var(--c-on-light); flex:1; }
        .status-time { color:var(--c-muted-light); letter-spacing:0.05em; }

        .charts-grid { display:grid; grid-template-columns:1fr 1fr; gap:16px; margin-bottom:20px; }

        .chart-card {
            background:var(--c-card-surface); backdrop-filter:blur(18px);
            border:1px solid var(--c-card-border); border-radius:var(--radius);
            padding:18px 20px; overflow:hidden;
            box-shadow:0 0 0 1px rgba(255,255,255,0.55) inset,0 12px 36px rgba(0,0,0,0.08);
        }

        .chart-header { display:flex; align-items:center; justify-content:space-between; margin-bottom:14px; }
        .chart-title { font-size:0.8rem; font-weight:600; letter-spacing:0.06em; text-transform:uppercase; color:var(--c-muted-light); }
        .chart-legend { display:flex; gap:12px; }
        .legend-item { display:flex; align-items:center; gap:5px; font-size:0.72rem; color:var(--c-muted-light); }
        .legend-dot { width:8px; height:8px; border-radius:50%; flex-shrink:0; }
        canvas.chart { width:100% !important; height:auto !important; }

        .table-card {
            background:var(--c-card-surface); backdrop-filter:blur(18px);
            border:1px solid var(--c-card-border); border-radius:var(--radius); overflow:hidden;
            box-shadow:0 0 0 1px rgba(255,255,255,0.55) inset,0 12px 36px rgba(0,0,0,0.08);
        }

        .table-header { display:flex; align-items:center; justify-content:space-between; padding:16px 20px; border-bottom:1px solid rgba(13,71,161,0.12); }
        .table-title { font-size:0.8rem; font-weight:600; letter-spacing:0.06em; text-transform:uppercase; color:var(--c-muted-light); }
        .table-badge { font-size:0.7rem; padding:3px 10px; border-radius:20px; background:rgba(21,101,192,0.08); border:1px solid rgba(21,101,192,0.2); color:var(--c-blue); letter-spacing:0.05em; }

        table { width:100%; border-collapse:collapse; }
        th { font-size:0.7rem; font-weight:600; letter-spacing:0.1em; text-transform:uppercase; color:var(--c-muted-light); padding:10px 20px; text-align:left; border-bottom:1px solid rgba(13,71,161,0.1); }
        td { font-size:0.84rem; color:var(--c-on-light); padding:11px 20px; border-bottom:1px solid rgba(13,71,161,0.08); transition:background 0.2s; }
        tr:hover td { background:rgba(21,101,192,0.04); }
        tr:last-child td { border-bottom:none; }

        .badge { display:inline-flex; align-items:center; gap:5px; font-size:0.7rem; font-weight:700; letter-spacing:0.08em; padding:3px 10px; border-radius:6px; }
        .badge.normal  { background:rgba(0,230,118,0.12);  color:#00E676; border:1px solid rgba(0,230,118,0.25); }
        .badge.warning { background:rgba(255,215,64,0.12);  color:#FFD740; border:1px solid rgba(255,215,64,0.25); }
        .badge.danger  { background:rgba(255,82,82,0.12);   color:#FF5252; border:1px solid rgba(255,82,82,0.25); }

        /* Notifikasi */
        .notif-tabs { display:flex; gap:8px; margin-bottom:20px; flex-wrap:wrap; }
        .notif-tab { padding:8px 18px; border-radius:8px; font-size:0.82rem; font-weight:600; letter-spacing:0.05em; cursor:pointer; border:1px solid var(--c-border); background:transparent; color:var(--c-muted); transition:all 0.22s var(--ease); }
        .notif-tab:hover { color:var(--c-white); border-color:rgba(66,165,245,0.4); }
        .notif-tab.active { background:linear-gradient(90deg,rgba(21,101,192,0.35),rgba(21,101,192,0.15)); border-color:rgba(66,165,245,0.4); color:var(--c-white); }

        .notif-list { display:flex; flex-direction:column; gap:12px; }
        .notif-item { background:var(--c-card-surface); border:1px solid var(--c-card-border); border-radius:var(--radius); padding:16px 20px; display:flex; gap:14px; align-items:flex-start; transition:all 0.22s var(--ease); cursor:pointer; box-shadow:0 0 0 1px rgba(255,255,255,0.55) inset,0 8px 24px rgba(0,0,0,0.06); }
        .notif-item:hover { border-color:rgba(21,101,192,0.22); background:rgba(255,255,255,0.62); transform:translateX(4px); }
        .notif-item.warning-item { border-left:3px solid var(--c-yellow); }
        .notif-item.danger-item  { border-left:3px solid var(--c-red); }
        .notif-item.info-item    { border-left:3px solid var(--c-sky); }
        .notif-icon { width:36px; height:36px; border-radius:10px; display:flex; align-items:center; justify-content:center; flex-shrink:0; }
        .notif-icon.warn-icon { background:rgba(255,215,64,0.12); }
        .notif-icon.dan-icon  { background:rgba(255,82,82,0.12); }
        .notif-icon.inf-icon  { background:rgba(66,165,245,0.12); }
        .notif-icon svg { width:18px; height:18px; fill:none; stroke-width:2; stroke-linecap:round; stroke-linejoin:round; }
        .notif-type { font-size:0.7rem; font-weight:700; letter-spacing:0.12em; text-transform:uppercase; margin-bottom:5px; }
        .notif-type.warn { color:var(--c-yellow); }
        .notif-type.dan  { color:var(--c-red); }
        .notif-type.inf  { color:var(--c-sky); }
        .notif-msg { font-size:0.86rem; color:var(--c-on-light); line-height:1.5; }
        .notif-meta { font-size:0.72rem; color:var(--c-muted-light); margin-top:6px; display:flex; gap:10px; }

        /* Data sensor */
        .sensor-toolbar { display:flex; align-items:center; gap:12px; margin-bottom:18px; }
        .search-wrap { position:relative; flex:1; }
        .search-wrap svg { position:absolute; left:14px; top:50%; transform:translateY(-50%); width:16px; height:16px; stroke:var(--c-muted-light); fill:none; stroke-width:2; stroke-linecap:round; pointer-events:none; }
        .sensor-search { width:100%; padding:10px 16px 10px 42px; background:var(--c-card-surface); border:1px solid var(--c-card-border); border-radius:10px; color:var(--c-on-light); font-family:'Barlow',sans-serif; font-size:0.88rem; outline:none; transition:border-color 0.22s; }
        .sensor-search::placeholder { color:rgba(15,31,61,0.38); }
        .sensor-search:focus { border-color:rgba(21,101,192,0.35); }
        .sensor-filter { padding:10px 16px; background:var(--c-card-surface); border:1px solid var(--c-card-border); border-radius:10px; color:var(--c-muted-light); font-family:'Barlow',sans-serif; font-size:0.85rem; cursor:pointer; display:flex; align-items:center; gap:8px; transition:all 0.22s var(--ease); }
        .sensor-filter svg { width:15px; height:15px; stroke:currentColor; fill:none; stroke-width:2; }
        .sensor-filter-wrap { position: relative; }
        .sensor-filter-dropdown { position: absolute; top: calc(100% + 6px); right: 0; width: 160px; background: linear-gradient(145deg, rgba(5,15,42,0.98), rgba(4,10,30,0.99)); backdrop-filter: blur(20px); border: 1px solid rgba(66,165,245,0.22); border-radius: 12px; overflow: hidden; z-index: 100; box-shadow: 0 10px 30px rgba(0,0,0,0.5), 0 0 20px rgba(21,101,192,0.1); display: none; flex-direction: column; padding: 6px; }
        .sensor-filter-dropdown.open { display: flex; }
        .filter-opt { padding: 9px 12px; border-radius: 8px; cursor: pointer; color: var(--c-text); font-family: 'Barlow', sans-serif; font-size: 0.82rem; font-weight: 500; transition: all 0.2s var(--ease); text-align: left; }
        .filter-opt:hover { background: rgba(21,101,192,0.15); color: var(--c-white); }
        .filter-opt.active { background: linear-gradient(90deg, rgba(21,101,192,0.35), rgba(21,101,192,0.15)); color: var(--c-white); border: 1px solid rgba(66,165,245,0.2); }

        /* Profile popup */
        .overlay { position:fixed; inset:0; background:rgba(2,8,24,0.7); backdrop-filter:blur(6px); z-index:500; display:none; align-items:center; justify-content:center; }
        .overlay.open { display:flex; }
        .profile-popup { position:relative; width:100%; max-width:460px; background:linear-gradient(145deg,rgba(6,18,52,0.97) 0%,rgba(4,12,38,0.99) 100%); border:1px solid rgba(66,165,245,0.28); border-radius:24px; padding:0; overflow:hidden; box-shadow:0 40px 100px rgba(0,0,0,0.7),0 0 80px rgba(21,101,192,0.15),inset 0 1px 0 rgba(255,255,255,0.06); animation:popupUp 0.35s cubic-bezier(.22,1,.36,1) both; }
        @keyframes popupUp { from{opacity:0;transform:scale(0.92) translateY(20px)} to{opacity:1;transform:scale(1) translateY(0)} }
        .profile-popup::before { content:''; position:absolute; inset:-1px; border-radius:24px; background:conic-gradient(from 0deg,transparent 0deg,rgba(66,165,245,0.4) 60deg,rgba(0,180,216,0.2) 120deg,transparent 200deg,transparent 360deg); animation:conic-spin 6s linear infinite; z-index:-1; }
        @keyframes conic-spin { to{transform:rotate(360deg)} }
        .popup-head { background:linear-gradient(90deg,rgba(21,101,192,0.25),rgba(21,101,192,0.08)); border-bottom:1px solid var(--c-border); padding:24px 28px; display:flex; align-items:center; gap:16px; }
        .popup-avatar { width:52px; height:52px; border-radius:14px; background:linear-gradient(135deg,var(--c-blue),var(--c-sky)); display:flex; align-items:center; justify-content:center; font-family:'Barlow Condensed',sans-serif; font-weight:900; font-size:1.4rem; color:#fff; box-shadow:0 0 24px rgba(21,101,192,0.5); flex-shrink:0; }
        .popup-head-info { flex:1; }
        .popup-head-name { font-family:'Barlow Condensed',sans-serif; font-weight:800; font-size:1.2rem; color:var(--c-white); letter-spacing:0.02em; }
        .popup-head-role { font-size:0.75rem; color:var(--c-sky); letter-spacing:0.1em; text-transform:uppercase; margin-top:2px; }
        .popup-close { width:32px; height:32px; border-radius:8px; border:1px solid var(--c-border); background:rgba(255,255,255,0.04); color:var(--c-muted); cursor:pointer; display:flex; align-items:center; justify-content:center; transition:all 0.22s; font-size:1.1rem; line-height:1; }
        .popup-close:hover { background:rgba(255,82,82,0.12); color:#FF5252; border-color:rgba(255,82,82,0.3); }
        .popup-body { padding:28px; }
        .popup-tabs { display:flex; gap:4px; background:rgba(255,255,255,0.04); border-radius:10px; padding:4px; margin-bottom:24px; }
        .popup-tab { flex:1; padding:8px; border-radius:7px; text-align:center; font-size:0.82rem; font-weight:600; letter-spacing:0.04em; cursor:pointer; color:var(--c-muted); transition:all 0.22s var(--ease); border:none; background:none; }
        .popup-tab.active { background:linear-gradient(90deg,rgba(21,101,192,0.5),rgba(21,101,192,0.3)); color:var(--c-white); box-shadow:0 2px 8px rgba(0,0,0,0.3); }
        .popup-panel { display:none; }
        .popup-panel.active { display:block; }
        .pop-field { display:flex; flex-direction:column; gap:7px; margin-bottom:18px; }
        .pop-field label { font-size:0.74rem; font-weight:600; letter-spacing:0.1em; text-transform:uppercase; color:var(--c-muted); }
        .pop-input-wrap { position:relative; }
        .pop-input-wrap svg { position:absolute; left:13px; top:50%; transform:translateY(-50%); width:15px; height:15px; stroke:rgba(66,165,245,0.4); fill:none; stroke-width:2; stroke-linecap:round; stroke-linejoin:round; pointer-events:none; transition:stroke 0.22s; }
        .pop-input-wrap:focus-within svg { stroke:rgba(66,165,245,0.8); }
        .pop-input { width:100%; padding:13px 14px 13px 40px; border-radius:11px; border:1px solid rgba(66,165,245,0.18); background:rgba(255,255,255,0.05); font-family:'Barlow',sans-serif; font-size:0.92rem; color:var(--c-white); outline:none; transition:all 0.25s var(--ease); }
        .pop-input::placeholder { color:rgba(100,150,220,0.35); }
        .pop-input:focus { border-color:rgba(66,165,245,0.5); background:rgba(255,255,255,0.08); box-shadow:0 0 0 3px rgba(66,165,245,0.1); }
        .pop-hint { font-size:0.72rem; color:var(--c-muted); margin-top:3px; }
        .pop-strength { display:flex; gap:4px; margin-top:8px; }
        .strength-bar { flex:1; height:3px; border-radius:2px; background:rgba(255,255,255,0.08); transition:background 0.3s; }
        .strength-bar.weak   { background:var(--c-red); }
        .strength-bar.medium { background:var(--c-yellow); }
        .strength-bar.strong { background:var(--c-green); }
        .pop-save { width:100%; padding:14px; border:none; border-radius:12px; background:linear-gradient(120deg,#0d47a1,#1565C0 40%,#1976D2 70%,#1e88e5); color:#fff; font-family:'Barlow Condensed',sans-serif; font-size:1.1rem; font-weight:800; letter-spacing:0.18em; cursor:pointer; transition:all 0.25s var(--ease); box-shadow:0 4px 20px rgba(21,101,192,0.4); position:relative; overflow:hidden; margin-top:6px; }
        .pop-save::before { content:''; position:absolute; top:0; left:-120%; width:60%; height:100%; background:linear-gradient(105deg,transparent 20%,rgba(255,255,255,0.18) 50%,transparent 80%); transform:skewX(-18deg); transition:left 0.6s ease; }
        .pop-save:hover { transform:translateY(-2px); box-shadow:0 8px 32px rgba(21,101,192,0.6); }
        .pop-save:hover::before { left:140%; }
        .pop-alert { padding:10px 14px; border-radius:10px; font-size:0.82rem; margin-top:12px; display:none; }
        .pop-alert.success { background:rgba(0,230,118,0.1); border:1px solid rgba(0,230,118,0.25); color:#00E676; }
        .pop-alert.error   { background:rgba(255,82,82,0.1);  border:1px solid rgba(255,82,82,0.25);  color:#FF5252; }

        /* ══════════════════════════════════════
           MOBILE NAVBAR — hanya tampil di HP
        ══════════════════════════════════════ */
        .mobile-navbar { display: none; }

        @media (max-width: 720px) {

            /* Sembunyikan sidebar desktop */
            .sidebar { display: none; }

            /* Main mulai dari atas, beri ruang untuk navbar bawah */
            .main {
                margin-left: 0;
                height: 100vh;
                padding-bottom: 70px; /* ruang untuk bottom bar */
            }

            .page { padding: 16px 14px 20px; }

            .stats-grid { grid-template-columns: 1fr 1fr; }
            .charts-grid { grid-template-columns: 1fr; }

            /* ── MOBILE TOP BAR ── */
            .mobile-navbar {
                display: flex;
                position: fixed;
                top: 0; left: 0; right: 0;
                height: 56px;
                background: linear-gradient(90deg, rgba(4,10,30,0.97), rgba(5,15,42,0.97));
                backdrop-filter: blur(20px);
                border-bottom: 1px solid var(--c-border);
                align-items: center;
                justify-content: space-between;
                padding: 0 16px;
                z-index: 200;
                box-shadow: 0 2px 20px rgba(0,0,0,0.4);
            }

            .mob-logo {
                display: flex; align-items: center;
            }

            .mob-logo img {
                width: 32px; height: auto;
                filter: drop-shadow(0 0 10px rgba(66,165,245,0.7));
            }

            /* Dropdown trigger button */
            .mob-menu-btn {
                position: relative;
                display: flex; align-items: center; justify-content: center;
                width: 40px; height: 40px;
                border-radius: 11px;
                border: 1px solid var(--c-border);
                background: rgba(21,101,192,0.12);
                cursor: pointer;
                transition: all 0.22s var(--ease);
            }

            .mob-menu-btn:hover { background: rgba(21,101,192,0.25); border-color: rgba(66,165,245,0.4); }

            .mob-menu-btn svg {
                width: 20px; height: 20px;
                stroke: var(--c-sky); fill: none;
                stroke-width: 2; stroke-linecap: round;
                transition: all 0.22s;
            }

            /* Badge merah di atas tombol menu */
            .mob-badge {
                position: absolute;
                top: -4px; right: -4px;
                width: 16px; height: 16px;
                border-radius: 50%;
                background: var(--c-red);
                color: #fff;
                font-size: 0.6rem; font-weight: 800;
                display: flex; align-items: center; justify-content: center;
                border: 2px solid rgba(4,10,30,0.97);
                box-shadow: 0 0 8px rgba(255,82,82,0.5);
            }

            /* ── DROPDOWN MENU ── */
            .mob-dropdown {
                position: fixed;
                top: 62px; right: 12px;
                width: 240px;
                background: linear-gradient(145deg, rgba(5,15,42,0.98), rgba(4,10,30,0.99));
                backdrop-filter: blur(24px);
                border: 1px solid rgba(66,165,245,0.22);
                border-radius: 18px;
                overflow: hidden;
                z-index: 190;
                box-shadow:
                    0 20px 60px rgba(0,0,0,0.65),
                    0 0 40px rgba(21,101,192,0.12),
                    inset 0 1px 0 rgba(255,255,255,0.05);
                /* hidden state */
                opacity: 0;
                transform: translateY(-10px) scale(0.97);
                pointer-events: none;
                transition: opacity 0.25s var(--ease), transform 0.25s var(--ease);
            }

            .mob-dropdown.open {
                opacity: 1;
                transform: translateY(0) scale(1);
                pointer-events: auto;
            }

            /* Conic glow border */
            .mob-dropdown::before {
                content: '';
                position: absolute; inset: -1px;
                border-radius: 18px;
                background: conic-gradient(from 180deg, transparent, rgba(66,165,245,0.3) 60deg, transparent 120deg, transparent);
                z-index: -1;
                animation: conic-spin 6s linear infinite;
            }

            /* User section in dropdown */
            .mob-dd-user {
                padding: 16px 16px 12px;
                border-bottom: 1px solid var(--c-border);
                display: flex; align-items: center; gap: 10px;
                cursor: pointer;
                transition: background 0.2s;
            }

            .mob-dd-user:hover { background: rgba(255,255,255,0.04); }

            .mob-dd-avatar {
                width: 38px; height: 38px;
                border-radius: 10px;
                background: linear-gradient(135deg, var(--c-blue), var(--c-sky));
                display: flex; align-items: center; justify-content: center;
                font-family: 'Barlow Condensed', sans-serif;
                font-weight: 900; font-size: 1rem; color: #fff;
                flex-shrink: 0;
                box-shadow: 0 0 14px rgba(21,101,192,0.4);
            }

            .mob-dd-info { flex: 1; min-width: 0; }

            .mob-dd-name {
                font-size: 0.88rem; font-weight: 600;
                color: var(--c-white);
                white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
            }

            .mob-dd-role { font-size: 0.68rem; color: var(--c-muted); letter-spacing: 0.06em; }

            .mob-dd-edit {
                width: 14px; height: 14px;
                stroke: var(--c-muted); fill: none;
                stroke-width: 2; stroke-linecap: round;
            }

            /* Nav items in dropdown */
            .mob-dd-section {
                padding: 8px;
            }

            .mob-dd-label {
                font-size: 0.62rem; font-weight: 700;
                letter-spacing: 0.12em; text-transform: uppercase;
                color: rgba(120,170,230,0.4);
                padding: 6px 8px 4px;
            }

            .mob-dd-item {
                display: flex; align-items: center; gap: 10px;
                padding: 11px 12px;
                border-radius: 11px;
                cursor: pointer;
                color: var(--c-muted);
                font-size: 0.9rem; font-weight: 500;
                transition: all 0.2s var(--ease);
                text-decoration: none;
                position: relative;
            }

            .mob-dd-item:hover {
                background: rgba(21,101,192,0.15);
                color: var(--c-white);
            }

            .mob-dd-item.active {
                background: linear-gradient(90deg, rgba(21,101,192,0.35), rgba(21,101,192,0.1));
                color: var(--c-white);
                border: 1px solid rgba(66,165,245,0.2);
            }

            .mob-dd-icon {
                width: 17px; height: 17px;
                stroke: currentColor; fill: none;
                stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round;
                flex-shrink: 0;
            }

            .mob-notif-badge {
                margin-left: auto;
                background: rgba(255,82,82,0.2); color: #FF5252;
                font-size: 0.62rem; font-weight: 800;
                padding: 2px 7px; border-radius: 20px;
                border: 1px solid rgba(255,82,82,0.3);
            }

            /* Separator */
            .mob-dd-sep {
                height: 1px;
                background: var(--c-border);
                margin: 4px 8px;
            }

            /* Logout in dropdown */
            .mob-dd-logout {
                display: flex; align-items: center; gap: 10px;
                padding: 11px 12px;
                border-radius: 11px;
                cursor: pointer;
                color: rgba(255,130,130,0.75);
                font-size: 0.9rem; font-weight: 600;
                letter-spacing: 0.04em;
                transition: all 0.2s var(--ease);
                width: 100%; border: none; background: none;
                font-family: 'Barlow', sans-serif;
            }

            .mob-dd-logout:hover {
                background: rgba(255,82,82,0.12);
                color: #FF5252;
            }

            .mob-dd-logout svg {
                width: 17px; height: 17px;
                stroke: currentColor; fill: none;
                stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round;
            }

            /* Overlay untuk tutup dropdown saat klik luar */
            .mob-overlay {
                position: fixed; inset: 0;
                z-index: 180;
                display: none;
            }

            .mob-overlay.open { display: block; }

            /* Main mulai di bawah top bar */
            .main { padding-top: 56px; }

            /* Page title lebih kecil di mobile */
            .page-title { font-size: 1.45rem; }
            .page-date { font-size: 0.7rem; padding: 5px 10px; }

            /* Status bar wrap di mobile */
            .status-bar { flex-wrap: wrap; gap: 6px; }
            .status-time { font-size: 0.7rem; }
        }

        @media (max-width: 420px) {
            .stats-grid { grid-template-columns: 1fr 1fr; gap: 10px; }
            .stat-value { font-size: 1.8rem; }
            .page { padding: 12px 12px 20px; }
        }
        .monitor-btn-large { display: inline-flex; align-items: center; gap: 10px; padding: 12px 28px; border-radius: 12px; font-family: 'Barlow Condensed', sans-serif; font-size: 1.05rem; font-weight: 800; letter-spacing: 0.1em; cursor: pointer; border: 1px solid rgba(66, 165, 245, 0.3); background: linear-gradient(135deg, rgba(21, 101, 192, 0.4), rgba(13, 71, 161, 0.6)); backdrop-filter: blur(18px); color: var(--c-white); transition: all 0.3s var(--ease); box-shadow: 0 0 20px rgba(21, 101, 192, 0.2), 0 0 0 1px rgba(255,255,255,0.2) inset; text-transform: uppercase; margin-top: 5px; }
        .monitor-btn-large:hover { transform: translateY(-2px); box-shadow: 0 0 30px rgba(66, 165, 245, 0.4), 0 0 0 1px rgba(255,255,255,0.4) inset; border-color: rgba(66, 165, 245, 0.6); }
        .monitor-btn-large:active { transform: translateY(1px); }
        .monitor-btn-large.active { background: linear-gradient(135deg, rgba(0, 230, 118, 0.4), rgba(0, 200, 83, 0.6)); border-color: rgba(0, 230, 118, 0.4); box-shadow: 0 0 30px rgba(0, 230, 118, 0.3), 0 0 0 1px rgba(255,255,255,0.2) inset; }
        .monitor-dot { width: 10px; height: 10px; border-radius: 50%; transition: all 0.3s; }
        .monitor-btn-large.active .monitor-dot { background: var(--c-green); box-shadow: 0 0 10px var(--c-green); animation: pulse-dot 1.5s infinite; }
        .monitor-btn-large.inactive .monitor-dot { background: var(--c-muted); box-shadow: none; }
        @keyframes pulse-dot { 0% { transform: scale(0.9); opacity: 0.6; } 50% { transform: scale(1.1); opacity: 1; } 100% { transform: scale(0.9); opacity: 0.6; } }
        
        /* Popup Alert */
        .monitoring-popup { position: fixed; top: 24px; right: 24px; background: linear-gradient(135deg, rgba(13, 71, 161, 0.95), rgba(21, 101, 192, 0.95)); border: 1px solid rgba(66, 165, 245, 0.35); border-radius: 12px; padding: 16px 20px; display: flex; align-items: center; gap: 14px; box-shadow: 0 10px 40px rgba(0,0,0,0.5), 0 0 20px rgba(21,101,192,0.2); z-index: 9999; transform: translateY(-100px); opacity: 0; transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275); pointer-events: none; max-width: 420px; }
        .monitoring-popup.show { transform: translateY(0); opacity: 1; pointer-events: auto; }
        .monitoring-popup .popup-icon { width: 32px; height: 32px; border-radius: 50%; background: rgba(0, 230, 118, 0.2); border: 1px solid var(--c-green); color: var(--c-green); display: flex; align-items: center; justify-content: center; font-weight: bold; font-size: 1.1rem; flex-shrink: 0; }
        .monitoring-popup.error { background: linear-gradient(135deg, rgba(127, 29, 29, 0.96), rgba(185, 28, 28, 0.94)); border-color: rgba(255, 82, 82, 0.5); box-shadow: 0 10px 40px rgba(0,0,0,0.55), 0 0 20px rgba(255,82,82,0.25); }
        .monitoring-popup.error .popup-icon { background: rgba(255, 82, 82, 0.2); border-color: var(--c-red); color: var(--c-red); }
        .monitoring-popup .popup-title { font-family: 'Barlow Condensed', sans-serif; font-weight: 800; color: var(--c-white); font-size: 1rem; letter-spacing: 0.05em; }
        .monitoring-popup .popup-desc { font-size: 0.78rem; color: var(--c-text); margin-top: 2px; }
    </style>
</head>
<body>

@php
    $sensorRows = \Illuminate\Support\Facades\DB::table('sensor')
        ->select('sensor.*')
        ->addSelect(['status_penanganan' => \Illuminate\Support\Facades\DB::table('tindak_lanjut_sensor')
            ->select('status_penanganan')
            ->whereColumn('sensor_id', 'sensor.id')
            ->latest('id')
            ->limit(1)])
        ->orderBy('tanggal_waktu', 'desc')
        ->orderByDesc('id')
        ->get();

    $latestSensor = $sensorRows->first();

    $totalWarning = $sensorRows
        ->whereIn('status', ['warning', 'danger'])
        ->count();

    $sensorJson = $sensorRows->map(function ($row) {
        return [
            'id' => (int) $row->id,
            'date' => \Carbon\Carbon::parse($row->tanggal_waktu, config('app.timezone'))->format('d/m/Y H:i:s'),
            'nh3' => (float) $row->nh3_ppm,
            'temp' => (float) $row->suhu_c,
            'hum' => (float) $row->kelembaban,
            'status' => $row->status,
            'status_penanganan' => $row->status_penanganan ?? 'belum_dicatat',
        ];
    })->values();

    $notifRows = \Illuminate\Support\Facades\DB::table('notifikasi')
        ->orderBy('tanggal_waktu', 'desc')
        ->get();

    $notifBadgeCount = $notifRows
        ->whereIn('kategori', ['waspada', 'bahaya'])
        ->count();

    $sensorStatus = \Illuminate\Support\Facades\Cache::get('sensor_status', 'inactive');
    $sensorScanStartedAt = \Illuminate\Support\Facades\Cache::get('sensor_scan_started_at');
    $thresholdWaspada = (int) config('sensor.threshold_waspada');
    $thresholdBahaya = (int) config('sensor.threshold_bahaya');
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
        <div class="mob-badge" id="mob-top-badge">{{ $notifBadgeCount }}</div>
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
            <span class="mob-notif-badge" id="mob-notif-badge" style="{{ $notifBadgeCount > 0 ? '' : 'display:none;' }}">{{ $notifBadgeCount }}</span>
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
            <span id="sb-notif-badge" style="margin-left:auto;background:rgba(255,82,82,0.2);color:#FF5252;font-size:.65rem;font-weight:700;padding:2px 7px;border-radius:20px;border:1px solid rgba(255,82,82,0.3);{{ $notifBadgeCount > 0 ? '' : 'display:none;' }}">{{ $notifBadgeCount }}</span>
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
                <div style="margin-top: 14px; display: flex; align-items: center; gap: 10px;">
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
                    <button id="btn-reset-cache" class="btn" style="height: 48px; border-radius: 50px; background-color: transparent; color: #aaa; border: 1px solid #555; padding: 0 20px; font-weight: 600; letter-spacing: 1px; font-size: 13px;" onclick="resetCache()" title="Reset Status Scanner jika tersangkut/stuck">
                        RESET ↺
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
                        $statusDesc = 'Pisahkan makanan dan jangan dikonsumsi';
                    } elseif (($latestSensor->status ?? 'normal') === 'warning') {
                        $statusLabel = 'WASPADA';
                        $statusDesc = 'Kadar Gas Mulai Meningkat, Perlu Pemeriksaan';
                    } elseif (($latestSensor->status ?? null) === 'normal') {
                        $statusLabel = 'NORMAL (SENSOR)';
                        $statusDesc = 'Tidak ada peringatan perangkat; bukan jaminan pangan aman';
                    } else {
                        $statusLabel = 'BELUM DIKETAHUI';
                        $statusDesc = 'Periksa hasil pembacaan sensor';
                    }
                @endphp

                <b>STATUS SENSOR : {{ $statusLabel }}</b> — {{ $statusDesc }}
            </div>
            <div class="status-time" id="status-time">--/--/---- --:--</div>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-label">Kadar Gas (MQ-135)</div>
                <div><span class="stat-value" id="val-nh3">{{ $latestSensor->nh3_ppm ?? '-' }}</span><span class="stat-unit">ppm</span></div>
                <div class="stat-change">Aman ≤ {{ $thresholdWaspada }} ppm · Waspada {{ $thresholdWaspada + 1 }}–{{ $thresholdBahaya - 1 }} · Berbahaya ≥ {{ $thresholdBahaya }}</div>
                <div class="stat-change">Indikator sensor; bukan batas aman pangan WHO</div>
            </div>
            <div class="stat-card green">
                <div class="stat-label">Suhu Sensor</div>
                <div><span class="stat-value" id="val-temp">{{ $latestSensor->suhu_c ?? '-' }}</span><span class="stat-unit">°C</span></div>
                <div class="stat-change">Data pemantauan</div>
                <div class="stat-change">Bukan otomatis suhu inti pangan; verifikasi dengan termometer pangan</div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Kelembaban</div>
                <div><span class="stat-value" id="val-hum">{{ $latestSensor->kelembaban ?? '-' }}</span><span class="stat-unit">%</span></div>
                <div class="stat-change">Data pemantauan</div>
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
                    <div class="chart-title">Tren Kadar Gas (MQ-135)</div>
                    <div class="chart-legend">
                        <div class="legend-item"><div class="legend-dot" style="background:#42A5F5"></div>Gas (ppm)</div>
                        <div class="legend-item"><div class="legend-dot" style="background:#00E676"></div>Aman</div>
                        <div class="legend-item"><div class="legend-dot" style="background:#42A5F5"></div>NH3</div>
                        <div class="legend-item"><div class="legend-dot" style="background:#00E676"></div>Normal (sensor)</div>
                        <div class="legend-item"><div class="legend-dot" style="background:#FFD740"></div>Waspada</div>
                        <div class="legend-item"><div class="legend-dot" style="background:#FF5252"></div>Bahaya</div>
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
                <thead><tr><th>Tanggal</th><th>Kadar Gas (ppm)</th><th>Suhu (°C)</th><th>Kelembaban (%)</th><th>Status</th></tr></thead>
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
                        default => '#81D4FA',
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
                    <div class="filter-opt" onclick="setSensorStatusFilter('normal', 'Normal', this)">● Normal (sensor)</div>
                    <div class="filter-opt" onclick="setSensorStatusFilter('warning', 'Waspada', this)">⚠ Waspada</div>
                    <div class="filter-opt" onclick="setSensorStatusFilter('danger', 'Bahaya', this)">✕ Bahaya</div>
                </div>
            </div>
        </div>

        <div class="table-card" style="overflow-x:auto">
            <table>
                <thead><tr><th>#</th><th>Tanggal &amp; Waktu</th><th>Kadar Gas</th><th>Suhu</th><th>Kelembaban</th><th>Status</th></tr></thead>
                <thead><tr><th>#</th><th>Tanggal &amp; Waktu</th><th>NH3</th><th>Suhu</th><th>Kelembaban</th><th>Status</th><th>Tindak lanjut</th></tr></thead>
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

<!-- MONITORING STATUS POPUP -->
<div id="monitoring-popup" class="monitoring-popup">
    <div class="popup-icon" id="monitoring-popup-icon">✓</div>
    <div class="popup-content">
        <div class="popup-title" id="monitoring-popup-title">Monitoring Berhasil</div>
        <div class="popup-desc" id="monitoring-popup-desc">Data sensor terbaru telah diterima dan diperbarui.</div>
    </div>
</div>
<!-- MONITORING SUCCESS POPUP -->
@include('sensor.follow-up')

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

/* ── Sensor data & config dari backend ── */
const sensorData = @json($sensorJson);
const sensorConfig = @json(config('sensor'));
const followUpLabels = {
    belum_dicatat: 'Belum dicatat',
    dalam_penanganan: 'Dalam penanganan',
    selesai: 'Selesai',
};

document.getElementById('sensor-table').addEventListener('click', event => {
    const button = event.target.closest('[data-follow-up-id]');
    if (!button) return;

    const reading = sensorData.find(row => row.id === Number(button.dataset.followUpId));
    if (reading) document.dispatchEvent(new CustomEvent('sensor:follow-up', { detail: { reading, trigger: button } }));
});

document.addEventListener('sensor:follow-up-saved', ({ detail }) => {
    const reading = sensorData.find(row => row.id === detail.id);
    if (reading) reading.status_penanganan = detail.status;
    const button = document.querySelector(`[data-follow-up-id="${detail.id}"]`);
    if (button) button.textContent = followUpLabels[detail.status];
});

function statusBadge(s){
    if(s==='normal') return '<span class="badge normal">● NORMAL</span>';
    if(s==='warning') return '<span class="badge warning">⚠ WASPADA</span>';
    if(s==='danger') return '<span class="badge danger">✕ BAHAYA</span>';
    return '<span class="badge warning">BELUM DIKETAHUI</span>';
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
                <td><button type="button" class="follow-up-link" data-follow-up-id="${r.id}" aria-haspopup="dialog" aria-controls="sensor-follow-up">${followUpLabels[r.status_penanganan] ?? followUpLabels.belum_dicatat}</button></td>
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

let activeNotifFilter = 'semua';

function filterNotif(cat,el){
    activeNotifFilter = cat;
    document.querySelectorAll('.notif-tab').forEach(t=>t.classList.remove('active'));
    if (el) el.classList.add('active');
    document.querySelectorAll('.notif-item').forEach(item=>{
        const c = item.dataset.cat;
        const show = cat==='semua'
            || c===cat
            || (cat==='peringatan' && (c==='waspada' || c==='bahaya'));
        item.style.display = show ? '' : 'none';
    });
}

function escapeHtml(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function renderNotifications(notifications) {
    const listEl = document.getElementById('notif-list');
    if (!listEl) return;

    if (!notifications || notifications.length === 0) {
        listEl.innerHTML = `
            <div class="notif-item info-item">
                <div class="notif-icon inf-icon">
                    <svg style="stroke:#42A5F5" viewBox="0 0 24 24"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                </div>
                <div style="flex:1">
                    <div class="notif-type inf">BELUM ADA NOTIFIKASI</div>
                    <div class="notif-msg">Notifikasi akan muncul otomatis saat data sensor masuk.</div>
                </div>
            </div>
        `;
        return;
    }

    listEl.innerHTML = notifications.map(n => {
        const isDanger = n.kategori === 'bahaya';
        const isWarning = n.kategori === 'waspada';
        const itemClass = isDanger ? 'danger-item' : (isWarning ? 'warning-item' : 'info-item');
        const iconClass = isDanger ? 'dan-icon' : (isWarning ? 'warn-icon' : 'inf-icon');
        const typeClass = isDanger ? 'dan' : (isWarning ? 'warn' : 'inf');
        const iconStroke = isDanger ? '#FF5252' : (isWarning ? '#FFD740' : '#81D4FA');
        const iconSvg = isDanger
            ? `<svg style="stroke:${iconStroke}" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>`
            : (isWarning
                ? `<svg style="stroke:${iconStroke}" viewBox="0 0 24 24"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>`
                : `<svg style="stroke:${iconStroke}" viewBox="0 0 24 24"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>`);

        return `
            <div class="notif-item ${itemClass}" data-cat="${escapeHtml(n.kategori)}">
                <div class="notif-icon ${iconClass}">${iconSvg}</div>
                <div style="flex:1">
                    <div class="notif-type ${typeClass}">${escapeHtml(n.judul)}</div>
                    <div class="notif-msg">${escapeHtml(n.pesan)}</div>
                    <div class="notif-meta"><span>${escapeHtml(n.date)}</span><span>${escapeHtml(n.sumber)}</span></div>
                </div>
            </div>
        `;
    }).join('');

    const activeTab = document.querySelector('.notif-tab.active');
    filterNotif(activeNotifFilter, activeTab);
}

async function refreshNotifications() {
    try {
        const res = await fetch('/sensor/notifications');
        if (!res.ok) return;
        const data = await res.json();
        if (!data.success) return;

        const valWarningEl = document.getElementById('val-warning');
        if (valWarningEl) {
            valWarningEl.textContent = data.total_warning;
        }

        const mobTopBadge = document.getElementById('mob-top-badge');
        if (mobTopBadge) {
            mobTopBadge.textContent = data.badge_count;
        }

        ['sb-notif-badge', 'mob-notif-badge'].forEach(id => {
            const el = document.getElementById(id);
            if (!el) return;
            el.textContent = data.badge_count;
            el.style.display = data.badge_count > 0 ? '' : 'none';
        });

        renderNotifications(data.notifications);
    } catch (err) {
        console.error('Gagal memperbarui notifikasi:', err);
    }
}

/* ── Mini Charts ── */
let renderCharts;
(function(){
    function sparkLine(id, datasets, n, opts = {}) {
        const cv=document.getElementById(id);if(!cv)return;
        const ctx=cv.getContext('2d');
        const topPad  = opts.xLabels ? 26 : 10;
        const W=cv.offsetWidth||400,H=opts.xLabels ? 155 : 130;cv.width=W;cv.height=H;
        const allV=datasets.filter(d=>!d.fixedY).flatMap(d=>d.data);
        if (opts.yLabels)    allV.push(...opts.yLabels);
        if (opts.leftLabels) allV.push(...opts.leftLabels);
        const mn = opts.min !== undefined ? opts.min : Math.min(...allV)*.9;
        const mx = opts.max !== undefined ? opts.max : Math.max(...allV)*1.05;
        const leftPad  = opts.leftLabels ? 36 : 5;
        const rightPad = opts.yLabels   ? 38 : 10;
        const xp = i => leftPad + (n > 1 ? (i/(n-1)) : 0.5) * (W - leftPad - rightPad);
        const yp = v  => topPad + (1-(v-mn)/(mx-mn)) * (H - topPad - 10);

        /* vertical grid lines */
        ctx.beginPath();
        for (let i = 0; i < n; i++) {
            ctx.moveTo(xp(i), topPad);
            ctx.lineTo(xp(i), H - 10);
        }
        ctx.strokeStyle = 'rgba(15, 31, 61, 0.5)';
        ctx.lineWidth   = 1;
        ctx.stroke();

        /* date/time labels above each grid line */
        if (opts.xLabels && opts.xLabels.length) {
            ctx.textAlign = 'center';
            opts.xLabels.forEach((lbl, i) => {
                if (i < n) {
                    let datePart = '', timePart = '';
                    if (typeof lbl === 'string' && lbl.includes(' ')) {
                        const parts = lbl.split(' ');
                        // date format: DD/MM/YYYY → show DD/MM/YY
                        const dp = parts[0].split('/');
                        datePart = dp.length >= 3 ? dp[0]+'/'+dp[1]+'/'+dp[2].slice(-2) : parts[0];
                        timePart = parts[1].substring(0, 5);
                    } else {
                        timePart = String(lbl).substring(0, 5);
                    }
                    ctx.fillStyle = '#0f1f3d';
                    ctx.font      = '700 7px sans-serif';
                    ctx.fillText(datePart, xp(i), topPad - 11);
                    ctx.fillStyle = '#0f1f3d';
                    ctx.font      = '600 7px sans-serif';
                    ctx.fillText(timePart, xp(i), topPad - 2);
                }
            });
            ctx.textAlign = 'left';
        }

        /* datasets */
        for(const ds of datasets){
            ctx.beginPath();
            if (ds.dashed) ctx.setLineDash([5,5]); else ctx.setLineDash([]);
            if (ds.fixedY) {
                /* draw a fixed horizontal line at the very bottom */
                const fy = H - 12;
                ctx.moveTo(xp(0), fy);
                ctx.lineTo(xp(n-1), fy);
            } else {
                ds.data.forEach((v,i) => i ? ctx.lineTo(xp(i),yp(v)) : ctx.moveTo(xp(i),yp(v)));
            }
            ctx.strokeStyle=ds.color;ctx.lineWidth=2.2;ctx.lineJoin='round';ctx.lineCap='round';
            ctx.shadowColor=ds.color;ctx.shadowBlur=8;ctx.stroke();ctx.shadowBlur=0;
            ctx.setLineDash([]);

            if (!ds.fixedY && ds.fill !== false) {
                ctx.lineTo(xp(n-1),H);ctx.lineTo(xp(0),H);ctx.closePath();
                const gr=ctx.createLinearGradient(0,0,0,H);
                gr.addColorStop(0,ds.color+'28');
                gr.addColorStop(1,ds.color+'00');
                ctx.fillStyle=gr;ctx.fill();
            }
            if (ds.label) {
                ctx.fillStyle = ds.color;
                ctx.font      = '700 10px sans-serif';
                const labelY  = ds.fixedY ? H - 17 : Math.max(topPad + 12, yp(ds.data[0]) - 5);
                ctx.fillText(ds.label, leftPad + 4, labelY);
            }
        }

        /* right y-labels (humidity %) */
        if (opts.yLabels) {
            const rColor = opts.rightColor || '#00B4D8';
            ctx.fillStyle  = rColor;
            ctx.font       = '700 8.5px sans-serif';
            ctx.textAlign  = 'right';
            opts.yLabels.forEach(val => {
                ctx.fillText(val + '%', W - 4, yp(val) + 3);
            });
            ctx.textAlign = 'left';
        }

        /* left y-labels (temperature °C) — evenly distributed so 0°=bottom, 50°=top */
        if (opts.leftLabels) {
            const lColor  = opts.leftColor || '#FFD740';
            const lblList = opts.leftLabels; // [0, 10, 20, 30, 40, 50] ascending
            ctx.fillStyle = lColor;
            ctx.font      = '700 8.5px sans-serif';
            ctx.textAlign = 'right';
            const chartH  = H - topPad - 10;
            const step    = chartH / (lblList.length - 1);
            // idx=0 → bottom (highest pixY), idx=last → top (lowest pixY)
            // clamp topmost label to topPad+12 so it doesn't overlap date/time labels
            lblList.forEach((val, idx) => {
                const rawY = H - 10 - idx * step + 3;
                const pixY = Math.min(rawY, H - 10);   // not below bottom
                const clampedY = Math.max(pixY, topPad + 12); // not above date labels
                ctx.fillText(val + '°', leftPad - 3, clampedY);
            });
            ctx.textAlign = 'left';
        }
    }

    renderCharts = function() {
        const chartData   = sensorData.slice(0, 8).reverse();
        const nh3Data     = chartData.map(r => r.nh3);
        const tempData    = chartData.map(r => r.temp);
        const humData     = chartData.map(r => r.hum);
        const dateLabels  = chartData.map(r => r.date);
        const thresholdWaspada = Number(sensorConfig.threshold_waspada);
        const thresholdBahaya  = Number(sensorConfig.threshold_bahaya);
        const batasWaspada = chartData.map(() => thresholdWaspada);
        const batasBahaya  = chartData.map(() => thresholdBahaya);
        const chartLength  = chartData.length || 1;
        const gasMax = Math.max(
            thresholdBahaya * 1.15,
            ...(nh3Data.length ? nh3Data.map(v => v * 1.05) : [0])
        );

        sparkLine('chart-gas',[
            {data: nh3Data.length ? nh3Data : [0],           color:'#42A5F5'},
            {data: batasWaspada.length ? batasWaspada : [thresholdWaspada], color:'#FFD740', fill: false, label: `${thresholdWaspada} ppm`},
            {data: batasBahaya.length  ? batasBahaya  : [thresholdBahaya], color:'#FF5252', fill: false, label: `${thresholdBahaya} ppm`},
            {data: [0], color:'#00E676', fill: false, fixedY: true, label: '0 ppm'}
        ], chartLength, { xLabels: dateLabels, min: 0, max: gasMax });

        // Scale temp data: multiply by 2 so 50°C=100 (fills full chart height)
        // This makes temp 30°C → 60 on scale, aligning with the 30° label in even distribution
        const tempDataScaled = tempData.map(v => Math.min(v * 2, 100));
        sparkLine('chart-temp',[
            {data: tempDataScaled.length ? tempDataScaled : [0], color:'#FFD740'},
            {data: humData.length  ? humData  : [0], color:'#00B4D8', dashed: true, fill: false}
        ], chartLength, {
            leftLabels: [0, 10, 20, 30, 40, 50],
            leftColor:  '#FFD740',
            yLabels:    [0, 25, 50, 75, 100],
            rightColor: '#00B4D8',
            min: 0, max: 100,
            xLabels: dateLabels
        });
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
const SCAN_TIMEOUT_MS = 25000;
const SCAN_TIMEOUT_MESSAGE = 'Pemindaian gagal: sensor error atau perangkat terputus. Periksa perangkat lalu coba lagi.';
let intervalCek = null;
let popupHideTimer = null;
let lastKnownLatestKey = sensorData.length
    ? `${sensorData[0].date}|${sensorData[0].nh3}|${sensorData[0].temp}|${sensorData[0].hum}|${sensorData[0].status}`
    : null;

function showMonitoringPopup(title, desc, isError = false) {
    const popup = document.getElementById('monitoring-popup');
    const iconEl = document.getElementById('monitoring-popup-icon');
    const titleEl = document.getElementById('monitoring-popup-title');
    const descEl = document.getElementById('monitoring-popup-desc');
    if (!popup) return;

    if (popupHideTimer) clearTimeout(popupHideTimer);

    popup.classList.toggle('error', isError);
    if (iconEl) iconEl.textContent = isError ? '!' : '✓';
    if (titleEl) titleEl.textContent = title;
    if (descEl) descEl.textContent = desc;

    popup.classList.add('show');
    popupHideTimer = setTimeout(() => {
        popup.classList.remove('show');
    }, isError ? 7000 : 4000);
}

function handleScanTimeout(syncServerReset = true) {
    if (intervalCek) {
        clearInterval(intervalCek);
        intervalCek = null;
    }

    setMonitorButtonState(false);

    const statusTextEl = document.getElementById('status-food-text');
    const dot = document.querySelector('.status-dot');
    if (statusTextEl) {
        statusTextEl.innerHTML = `<b>PEMINDAIAN GAGAL</b> — ${SCAN_TIMEOUT_MESSAGE}`;
    }
    if (dot) {
        dot.style.background = 'var(--c-red)';
        dot.style.boxShadow = '0 0 8px var(--c-red)';
    }

    showMonitoringPopup('Pemindaian Gagal', SCAN_TIMEOUT_MESSAGE, true);

    if (syncServerReset) {
        fetch('/sensor/reset', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            }
        }).catch(err => console.error('Gagal mereset status timeout di server:', err));
    }
}

function updateStatusVisual(status, isScanning = false) {
    const statusTextEl = document.getElementById('status-food-text');
    const dot = document.querySelector('.status-dot');

    let label = 'AMAN';
    let desc = 'Kadar Gas Normal, Makanan Layak Dikonsumsi';
    let dotColor = 'var(--c-green)';

    if (status === 'danger') {
        label = 'BAHAYA';
        desc = 'Kadar Gas Berbahaya, Makanan Tidak Layak Dikonsumsi';
        dotColor = 'var(--c-red)';
    } else if (status === 'warning') {
        label = 'WASPADA';
        desc = 'Kadar Gas Mulai Meningkat, Perlu Pemeriksaan';
        dotColor = 'var(--c-yellow)';
    }

    if (statusTextEl) {
        if (isScanning) {
            statusTextEl.innerHTML = status
                ? `<b>MEMINDAI… (${label})</b> — ${desc}`
                : '<b>MEMINDAI…</b> — Menunggu data sensor langsung...';
        } else {
            statusTextEl.innerHTML = `<b>STATUS MAKANAN : ${label}</b> — ${desc}`;
        }
    }

    if (dot) {
        dot.style.background = dotColor;
        dot.style.boxShadow = `0 0 8px ${dotColor}`;
    }
}

function setMonitorButtonState(isActive) {
    const btn = document.getElementById('btn-toggle-monitor');
    if (!btn) return;

    const textEl = btn.querySelector('.monitor-btn-text');
    btn.disabled = isActive;
    btn.className = isActive ? 'monitor-btn-large active' : 'monitor-btn-large inactive';
    if (textEl) {
        textEl.textContent = isActive ? 'MEMINDAI MAKANAN...' : 'MULAI MONITORING MAKANAN';
    }
}

function startLivePolling(startedAtIso = null) {
    if (intervalCek) clearInterval(intervalCek);

    let sawLiveData = false;
    let isPollTickRunning = false;
    const parsedStart = startedAtIso ? Date.parse(startedAtIso) : NaN;
    const scanStartedAtMs = Number.isFinite(parsedStart) ? parsedStart : Date.now();

    if ((Date.now() - scanStartedAtMs) >= SCAN_TIMEOUT_MS) {
        handleScanTimeout(true);
        return;
    }

    updateStatusVisual(null, true);

    // POLLING REAL-TIME: Cek /sensor/live & status scan setiap 1 detik
    intervalCek = setInterval(async () => {
        if ((Date.now() - scanStartedAtMs) >= SCAN_TIMEOUT_MS) {
            handleScanTimeout(true);
            return;
        }

        if (isPollTickRunning) return;
        isPollTickRunning = true;

        try {
            const [liveRes, statusRes] = await Promise.all([
                fetch('/sensor/live'),
                fetch('/sensor/status')
            ]);
            const liveData = await liveRes.json();
            const cacheData = await statusRes.json();

            if (liveData && liveData.scanning !== false) {
                sawLiveData = true;
                document.getElementById('val-nh3').textContent = liveData.nh3;
                document.getElementById('val-temp').textContent = liveData.temp;
                document.getElementById('val-hum').textContent = liveData.hum;
                updateStatusVisual(liveData.status, true);
            }

            if (cacheData.status === 'inactive') {
                if (cacheData.timed_out) {
                    handleScanTimeout(false);
                    return;
                }
                clearInterval(intervalCek);
                intervalCek = null;
                setMonitorButtonState(false);
                await fetchLatestSensorData();
                return;
            }

            // Jika cache live kosong setelah sempat menerima data live, cek apakah /sensor/latest sudah berubah
            if (sawLiveData && liveData && liveData.scanning === false) {
                const latestRes = await fetch('/sensor/latest');
                if (latestRes.ok) {
                    const latestJson = await latestRes.json();
                    if (latestJson.success && latestJson.data) {
                        const d = latestJson.data;
                        const nextKey = `${d.date}|${d.nh3}|${d.temp}|${d.hum}|${d.status}`;
                        if (nextKey !== lastKnownLatestKey) {
                            clearInterval(intervalCek);
                            intervalCek = null;
                            setMonitorButtonState(false);
                            applyFinalSensorData(d);
                        }
                    }
                }
            }
        } catch (err) {
            console.log("Gagal polling data sensor live:", err);
        } finally {
            isPollTickRunning = false;
        }
    }, 1000);
}

function toggleMonitor() {
    const btn = document.getElementById('btn-toggle-monitor');
    if (!btn) return;

    // Kunci tombol saat pemindaian dimulai agar tidak bisa diklik dobel
    setMonitorButtonState(true);
    updateStatusVisual(null, true);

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

        console.log("Sensor aktif di backend. Mulai polling data live...");
        startLivePolling(d.started_at || null);
    })
    .catch(err => {
        // Jika gagal konek ke backend/MQTT, kembalikan tombol ke normal
        setMonitorButtonState(false);
        updateStatusVisual(sensorData[0]?.status ?? 'normal', false);
        console.error(err);
        alert("Gagal memproses pemindaian: " + err.message);
    });
}

function applyFinalSensorData(data) {
    const nextKey = `${data.date}|${data.nh3}|${data.temp}|${data.hum}|${data.status}`;
    const isNewReading = nextKey !== lastKnownLatestKey;
    lastKnownLatestKey = nextKey;

    // 1. Update text angka pada card sensor
    document.getElementById('val-nh3').textContent = data.nh3;
    document.getElementById('val-temp').textContent = data.temp;
    document.getElementById('val-hum').textContent = data.hum;

    // 2. Update teks status makanan & warna dot (tanpa indikator Memindai)
    updateStatusVisual(data.status, false);

    // 3. Masukkan data akhir ke tabel log dan perbarui grafik histori jika memang data baru
    if (isNewReading && typeof sensorData !== 'undefined') {
        sensorData.unshift(data);
        renderTables(sensorData);
    }

    if (isNewReading && typeof renderCharts === 'function') {
        renderCharts();
    }

    // 4. Refresh badge & daftar notifikasi jika hasil akhir warning atau danger
    if (isNewReading && (data.status === 'warning' || data.status === 'danger')) {
        refreshNotifications();
    }

    // 5. Munculkan popup sukses melayang di pojok kanan atas jika data baru masuk
    if (isNewReading) {
        showMonitoringPopup('Monitoring Berhasil', 'Data sensor terbaru telah diterima dan diperbarui.', false);
    }
}

async function fetchLatestSensorData() {
    try {
        const r = await fetch('/sensor/latest');
        const res = await r.json();
        if (res.success && res.data) {
            applyFinalSensorData(res.data);
        }
    } catch (err) {
        console.error("Gagal memperbarui komponen dashboard:", err);
    }
}

if (@json($sensorStatus === 'active')) {
    startLivePolling(@json($sensorScanStartedAt));
let monitorTimer;
let monitorAttempt = 0;

function setMonitorButton(active) {
    const button = document.getElementById('btn-toggle-monitor');
    button.disabled = active;
    button.className = 'monitor-btn-large ' + (active ? 'active' : 'inactive');
    button.querySelector('.monitor-btn-text').textContent = active ? 'MEMINDAI MAKANAN...' : 'MULAI MONITORING MAKANAN';
}

async function toggleMonitor() {
    const attempt = ++monitorAttempt;
    const reset = document.getElementById('btn-reset-cache');
    setMonitorButton(true);
    reset.disabled = true;

    try {
        const response = await fetch(@js(route('sensor.toggle', [], false)), {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            },
            body: JSON.stringify({ status: 'active' }),
        });
        const result = await response.json();
        if (!result.success || !result.scan_id) throw new Error(result.message || 'Gagal memulai monitoring.');

        const poll = async () => {
            if (attempt !== monitorAttempt) return;

            try {
                const response = await fetch(@js(route('sensor.status', [], false)) + '?scan_id=' + encodeURIComponent(result.scan_id), {
                    headers: { Accept: 'application/json' },
                });
                if (!response.ok) throw new Error('Status pemindaian tidak dapat dimuat.');
                const status = await response.json();
                if (attempt !== monitorAttempt) return;

                if (status.status === 'active' && Date.now() < deadline) {
                    monitorTimer = setTimeout(poll, 1500);
                    return;
                }

                if (status.sensor_id) {
                    await fetchLatestSensorData(status.sensor_id, attempt);
                } else if (status.status === 'active') {
                    alert('Hasil belum diterima. Periksa perangkat sensor atau gunakan Reset sebelum memindai ulang.');
                }
                if (attempt === monitorAttempt) setMonitorButton(false);
            } catch (error) {
                if (attempt === monitorAttempt && Date.now() < deadline) {
                    monitorTimer = setTimeout(poll, 1500);
                } else if (attempt === monitorAttempt) {
                    setMonitorButton(false);
                    alert('Tidak dapat memuat hasil deteksi. Periksa riwayat data sensor.');
                }
            }
        };

        const deadline = Date.now() + 120000;
        monitorTimer = setTimeout(poll, 1500);
    } catch (error) {
        setMonitorButton(false);
        alert('Gagal memproses pemindaian: ' + error.message);
    } finally {
        reset.disabled = false;
    }
}

async function fetchLatestSensorData(sensorId, attempt) {
    const response = await fetch(@js(route('sensor.latest', [], false)) + '?id=' + encodeURIComponent(sensorId), {
        headers: { Accept: 'application/json' },
    });
    if (!response.ok) throw new Error('Hasil deteksi tidak dapat dimuat.');
    const { data } = await response.json();
    if (attempt !== monitorAttempt || data.id !== Number(sensorId)) return;

    document.getElementById('val-nh3').textContent = data.nh3;
    document.getElementById('val-temp').textContent = data.temp;
    document.getElementById('val-hum').textContent = data.hum;

    const summaries = {
        normal: ['NORMAL (SENSOR)', 'Tidak ada peringatan perangkat; bukan jaminan pangan aman', 'var(--c-green)'],
        warning: ['WASPADA', 'Kadar Gas Mulai Meningkat, Perlu Pemeriksaan', 'var(--c-yellow)'],
        danger: ['BAHAYA', 'Pisahkan makanan dan jangan dikonsumsi', 'var(--c-red)'],
    };
    const [label, description, color] = summaries[data.status] ?? ['BELUM DIKETAHUI', 'Periksa hasil pembacaan sensor', 'var(--c-yellow)'];
    document.getElementById('status-food-text').innerHTML = `<b>STATUS SENSOR : ${label}</b> ? ${description}`;
    const dot = document.querySelector('.status-dot');
    dot.style.background = color;
    dot.style.boxShadow = `0 0 8px ${color}`;

    if (!sensorData.some(row => row.id === data.id)) {
        sensorData.unshift({ ...data, status_penanganan: 'belum_dicatat' });
    }
    filterSensorData();
    renderCharts();
    setMonitorButton(false);
    document.dispatchEvent(new CustomEvent('sensor:follow-up', {
        detail: { reading: data, trigger: document.getElementById('btn-toggle-monitor'), fresh: true },
    }));
}

function resetCache() {
    if (!confirm('Apakah Anda yakin ingin mereset status scanner? Gunakan ini hanya jika pemindaian tersangkut (stuck).')) return;

    fetch('/sensor/reset', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
        }
    })
    .then(r => r.json())
    .then(d => {
        if (d.success) {
            if (intervalCek) {
                clearInterval(intervalCek);
                intervalCek = null;
            }
            setMonitorButtonState(false);
            updateStatusVisual(sensorData[0]?.status ?? 'normal', false);
            monitorAttempt++;
            clearTimeout(monitorTimer);
            setMonitorButton(false);
            alert('Status scanner berhasil direset!');
        } else {
            alert('Gagal mereset status scanner: ' + (d.message || 'Unknown error'));
        }
    })
    .catch(err => {
        console.error(err);
        alert('Terjadi kesalahan saat mereset status scanner.');
    });
}
</script>
</body>
</html>
