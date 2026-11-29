@push('styles')
<style>
    :root { --g1:#059669; --g2:#10b981; --y1:#f59e0b; --ink:#0f172a; --mute:#64748b; --line:#e2e8f0; }

    .dash { position:relative; padding:8px 4px 40px; color:var(--ink); }
    .dash::before, .dash::after { content:""; position:fixed; z-index:-1; border-radius:50%; filter:blur(110px); opacity:.5; pointer-events:none; }
    .dash::before { width:420px; height:420px; background:rgba(16,185,129,.22); top:-80px; left:10%; }
    .dash::after  { width:360px; height:360px; background:rgba(245,158,11,.20); bottom:-60px; right:5%; }

    @keyframes rise { from{opacity:0; transform:translateY(24px)} to{opacity:1; transform:none} }
    @keyframes shine { to { background-position:200% center } }
    @keyframes ping { 0%{box-shadow:0 0 0 0 rgba(249,115,22,.45)} 70%,100%{box-shadow:0 0 0 14px rgba(249,115,22,0)} }
    .rise { animation:rise .7s cubic-bezier(.16,1,.3,1) both; }

    /* ===== HERO ===== */
    .hero {
        position:relative; overflow:hidden; border-radius:28px; padding:32px 36px; color:#fff;
        background:linear-gradient(135deg,#064e3b 0%,#047857 45%,#10b981 100%);
        box-shadow:0 25px 50px -20px rgba(5,150,105,.55);
    }
    .hero::before { content:""; position:absolute; width:380px; height:380px; right:-90px; top:-140px; border-radius:50%;
        background:radial-gradient(circle,rgba(251,191,36,.45),transparent 65%); }
    .hero::after { content:""; position:absolute; inset:0; opacity:.07;
        background-image:radial-gradient(#fff 1px,transparent 1px); background-size:22px 22px; }
    .hero > * { position:relative; z-index:1; }
    .hero h1 { font-weight:800; letter-spacing:-1px; font-size:2rem; margin:0; }
    .hero .sub { opacity:.85; font-size:14px; }
    .hero-amount { font-size:2.4rem; font-weight:800; letter-spacing:-1px; line-height:1.1; }
    .hero-chip { display:inline-flex; gap:6px; align-items:center; padding:6px 14px; border-radius:999px;
        background:rgba(255,255,255,.16); backdrop-filter:blur(8px); font-size:12.5px; font-weight:700; border:1px solid rgba(255,255,255,.25); }
    .btn-hero { background:#fff; color:#047857; font-weight:800; border:0; border-radius:14px; padding:12px 22px;
        display:inline-flex; gap:8px; align-items:center; text-decoration:none; transition:.3s; box-shadow:0 8px 20px rgba(0,0,0,.15); }
    .btn-hero:hover { transform:translateY(-3px) scale(1.03); color:#047857; box-shadow:0 14px 28px rgba(0,0,0,.25); }

    .ring { position:relative; width:170px; height:170px; flex-shrink:0; }
    .ring svg { transform:rotate(-90deg); }
    .ring .trk { stroke:rgba(255,255,255,.18); }
    .ring .val { stroke:#fbbf24; stroke-linecap:round; transition:stroke-dashoffset 2s cubic-bezier(.16,1,.3,1); filter:drop-shadow(0 0 8px rgba(251,191,36,.7)); }
    .ring .mid { position:absolute; inset:0; display:grid; place-content:center; text-align:center; }
    .ring .mid b { font-size:2rem; font-weight:800; line-height:1; }
    .ring .mid small { font-size:11px; letter-spacing:1.5px; text-transform:uppercase; opacity:.8; }

    /* ===== KPI ===== */
    .kpi { position:relative; overflow:hidden; background:rgba(255,255,255,.85); backdrop-filter:blur(18px);
        border:1px solid rgba(255,255,255,.9); border-radius:22px; padding:22px; height:100%;
        box-shadow:0 12px 30px -12px rgba(15,23,42,.10); transition:.35s cubic-bezier(.175,.885,.32,1.275); }
    .kpi:hover { transform:translateY(-8px); box-shadow:0 24px 40px -14px var(--glow); }
    .kpi::after { content:""; position:absolute; right:-30px; top:-30px; width:110px; height:110px; border-radius:50%; background:var(--tint); opacity:.5; }
    .kpi .ic { width:52px; height:52px; border-radius:16px; display:grid; place-items:center; font-size:24px; background:var(--tint); color:var(--c); position:relative; z-index:1; }
    .kpi .lbl { font-size:11px; font-weight:800; letter-spacing:1.4px; text-transform:uppercase; color:var(--mute); margin-top:16px; }
    .kpi .num { font-size:1.55rem; font-weight:800; letter-spacing:-.5px; margin:2px 0 8px; }
    .kpi .mini { height:6px; background:var(--line); border-radius:99px; overflow:hidden; }
    .kpi .mini i { display:block; height:100%; width:0; border-radius:99px; background:var(--c); transition:width 1.6s cubic-bezier(.16,1,.3,1); }
    .kpi .note { font-size:12px; font-weight:700; color:var(--c); margin-top:8px; }
    .k-indigo { --c:#4f46e5; --tint:#e0e7ff; --glow:rgba(79,70,229,.25); }
    .k-green  { --c:#059669; --tint:#d1fae5; --glow:rgba(16,185,129,.30); }
    .k-amber  { --c:#d97706; --tint:#fef3c7; --glow:rgba(245,158,11,.30); }
    .k-sky    { --c:#0284c7; --tint:#e0f2fe; --glow:rgba(2,132,199,.25); }

    /* ===== PANEL ===== */
    .pnl { background:rgba(255,255,255,.88); backdrop-filter:blur(18px); border:1px solid rgba(226,232,240,.9);
        border-radius:24px; height:100%; overflow:hidden; box-shadow:0 12px 30px -14px rgba(15,23,42,.08); transition:.3s; }
    .pnl:hover { border-color:rgba(16,185,129,.35); box-shadow:0 18px 36px -14px rgba(16,185,129,.18); }
    .pnl-h { padding:18px 24px; display:flex; justify-content:space-between; align-items:center; font-weight:800; font-size:15px;
        border-bottom:1px solid var(--line); background:rgba(248,250,252,.6); }
    .pnl-h a { font-size:13px; font-weight:700; color:var(--g1); text-decoration:none; }
    .chart-box { position:relative; height:300px; padding:20px 20px 12px; }
    .chart-box.sm { height:230px; }

    /* progress */
    .bar { height:8px; background:var(--line); border-radius:99px; overflow:hidden; }
    .bar i { display:block; height:100%; width:0; border-radius:99px; transition:width 1.6s cubic-bezier(.16,1,.3,1); }

    /* tabel */
    .tbl { width:100%; border-collapse:collapse; }
    .tbl th { padding:14px 24px; font-size:11.5px; letter-spacing:1px; text-transform:uppercase; color:var(--mute); background:#f8fafc; text-align:left; border-bottom:1px solid var(--line); }
    .tbl td { padding:14px 24px; border-bottom:1px solid var(--line); font-size:14px; vertical-align:middle; }
    .tbl tbody tr { transition:.2s; } .tbl tbody tr:hover { background:rgba(16,185,129,.05); }
    .tbl tbody tr:last-child td { border-bottom:0; }

    .bdg { display:inline-flex; gap:5px; align-items:center; padding:5px 11px; border-radius:9px; font-size:11px; font-weight:800; }
    .b-final{background:#d1fae5;color:#047857} .b-diajukan{background:#e0e7ff;color:#4338ca}
    .b-verifikasi{background:#fef3c7;color:#b45309} .b-draft{background:#f1f5f9;color:#475569}

    .q-item { display:flex; gap:14px; align-items:center; padding:15px 24px; border-bottom:1px solid var(--line); transition:.25s; }
    .q-item:hover { background:#f8fafc; padding-left:30px; } .q-item:last-child { border-bottom:0; }
    .q-no { width:42px; height:42px; border-radius:12px; display:grid; place-items:center; font-weight:800; font-size:12px; background:#fef3c7; color:#b45309; flex-shrink:0; }
    .q-go { width:38px; height:38px; border-radius:11px; display:grid; place-items:center; border:1px solid var(--line); background:#fff; color:var(--g1); text-decoration:none; transition:.3s; }
    .q-go:hover { background:var(--g1); color:#fff; transform:scale(1.1) rotate(8deg); box-shadow:0 8px 18px rgba(16,185,129,.4); }
    .empty { text-align:center; padding:38px 20px; color:var(--mute); }
    .empty i { font-size:2.4rem; color:var(--g2); display:block; margin-bottom:8px; }

    /* legend donut */
    .lg { display:flex; justify-content:space-between; font-size:13px; padding:5px 0; }
    .lg span::before { content:""; display:inline-block; width:10px; height:10px; border-radius:3px; margin-right:8px; background:var(--d); }

    /* banner */
    .notice { position:sticky; top:84px; z-index:1000; margin-bottom:20px; padding:14px 22px; border-radius:18px;
        display:flex; justify-content:space-between; align-items:center; gap:16px;
        background:linear-gradient(90deg,#fff7ed,#ffedd5); border:1px solid #fdba74; border-left:6px solid #f97316;
        box-shadow:0 12px 28px -12px rgba(249,115,22,.4); }
    .notice .bell { width:44px; height:44px; border-radius:50%; background:#ffedd5; color:#ea580c; display:grid; place-items:center; font-size:20px; animation:ping 2s infinite; }
    .notice .go { background:linear-gradient(135deg,#f97316,#ea580c); color:#fff; font-weight:700; padding:10px 18px; border-radius:11px; text-decoration:none; white-space:nowrap; }
</style>
@endpush