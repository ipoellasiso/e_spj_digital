<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>e-SPJ - Aplikasi SPJ Digital untuk OPD</title>
    <meta name="description" content="e-SPJ: aplikasi SPJ digital untuk OPD. Import DPA, kontrol sisa pagu, cetak dokumen otomatis, dan verifikasi berjenjang.">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root { 
            --h9:#022c22; --h8:#064e3b; --h6:#059669; --h5:#10b981; --k4:#facc15; 
            --mute:#94a3b8; 
            --line:rgba(255,255,255,.1); 
            --bg-dark: #020617; 
            --card-dark: rgba(15, 23, 42, .7); 
        }
        html { scroll-behavior:smooth; }
        body { font-family:'Plus Jakarta Sans',sans-serif; background:var(--bg-dark); color:#f8fafc; overflow-x:hidden; }
        
        /* === LATAR BELAKANG ANIMASI JARINGAN (NETWORK) === */
        #bg-canvas {
            position: fixed;
            inset: 0;
            z-index: -2;
            pointer-events: none;
            background: radial-gradient(circle at 50% 50%, #0f172a 0%, var(--bg-dark) 100%);
        }

        /* Glow gradient di belakang canvas untuk pencahayaan */
        .bg-glow {
            position: fixed; inset: 0; z-index: -1; pointer-events: none;
            background: 
                radial-gradient(circle at 15% 30%, rgba(16,185,129,.08) 0%, transparent 40%),
                radial-gradient(circle at 85% 70%, rgba(250,204,21,.05) 0%, transparent 40%);
        }

        @keyframes rise { from{opacity:0; transform:translateY(28px)} to{opacity:1; transform:none} }
        @keyframes shimmer { 0%{background-position:-200% center} 100%{background-position:200% center} }
        @keyframes float { 0%,100%{transform:translateY(0) scale(1)} 50%{transform:translateY(-10px) scale(1.05)} }
        @keyframes bar { from{width:0} to{width:100%} }
        
        .rise { animation:rise .8s cubic-bezier(.16,1,.3,1) both; }
        .d1{animation-delay:.1s} .d2{animation-delay:.2s} .d3{animation-delay:.3s} .d4{animation-delay:.4s}
        .reveal { opacity:0; transform:translateY(28px); transition:.8s cubic-bezier(.16,1,.3,1); }
        .reveal.in { opacity:1; transform:none; }

        .grad { background:linear-gradient(90deg,var(--h5),var(--k4),var(--h5)); background-size:200% auto;
            -webkit-background-clip:text; -webkit-text-fill-color:transparent; animation:shimmer 4s linear infinite; }

        /* Navbar */
        .nav-c { background:rgba(2,6,23,.5); backdrop-filter:blur(16px); border-bottom:1px solid rgba(255,255,255,.05);
            padding:14px 32px; position:sticky; top:0; z-index:1000; transition:.3s; }
        .logo { width:44px; height:44px; border-radius:14px; display:grid; place-items:center; font-size:22px; color:#fff;
            background:linear-gradient(135deg,var(--h5),var(--h8)); box-shadow:0 4px 12px rgba(16,185,129,.3); animation:float 4s ease-in-out infinite; }
        
        /* Tombol */
        .btn-main { background:linear-gradient(135deg,var(--h8),var(--h9)); color:#fff; font-weight:700; border:0; border-radius:12px;
            padding:12px 26px; text-decoration:none; display:inline-flex; align-items:center; gap:8px; transition:.3s cubic-bezier(.175,.885,.32,1.275);
            box-shadow:0 4px 15px rgba(6,78,59,.3); border: 1px solid rgba(255,255,255,.1); }
        .btn-main:hover { background:linear-gradient(135deg,var(--h6),var(--h8)); color:#fff; transform:translateY(-3px) scale(1.02); box-shadow:0 10px 25px rgba(16,185,129,.4); }
        .btn-ghost { border:1px solid rgba(255,255,255,.2); color:#f8fafc; font-weight:700; border-radius:12px; padding:10px 24px; text-decoration:none;
            display:inline-flex; align-items:center; gap:8px; transition:.3s; background:rgba(255,255,255,.05); backdrop-filter: blur(4px); }
        .btn-ghost:hover { background:var(--h6); color:#fff; border-color:var(--h6); transform:translateY(-3px); }

        /* Hero */
        .hero { text-align:center; padding:50px 20px 10px; }
        .hero h4 { font-weight:800; font-size:clamp(1.8rem,4vw,2.8rem); letter-spacing:-1px; line-height:1.15; margin-bottom:0; color:#fff; }

        /* Slider */
        .stage { max-width:1320px; margin:20px auto 0; padding:0 20px; }
        .frame { position:relative; display:flex; flex-direction:column;
            height:clamp(420px, 72vh, 680px);
            border-radius:22px; overflow:hidden;
            box-shadow:0 30px 70px -25px rgba(0,0,0,.8);
            background:radial-gradient(circle at 50% 0%, #064e3b 0%, #022c22 70%); border: 1px solid rgba(255,255,255,.05); }
        .frame:fullscreen,
        .frame:-webkit-full-screen { height:100vh; border-radius:0; }

        .viewport { position:relative; flex:1; min-height:0; }
        .slide { position:absolute; inset:22px 72px 0; opacity:0; transform:scale(1.03); transition:opacity .9s ease, transform 1.4s ease; }
        .slide.on { opacity:1; transform:scale(1); z-index:1; }
        .slide img { width:100%; height:100%; object-fit:contain; object-position:top center; display:block;
            background:#0f172a; border-radius:12px 12px 0 0; box-shadow:0 20px 50px -18px rgba(0,0,0,.6); }

        .arrow { position:absolute; top:50%; transform:translateY(-50%); z-index:3; width:46px; height:46px; border-radius:50%; border:0;
            background:rgba(255,255,255,.1); color:#fff; font-size:18px; display:grid; place-items:center; cursor:pointer;
            backdrop-filter:blur(4px); border: 1px solid rgba(255,255,255,.2); transition:.3s; }
        .arrow:hover { background:var(--k4); color:#422006; transform:translateY(-50%) scale(1.1); }
        .arrow.l { left:12px; } .arrow.r { right:12px; }

        .cap { position:relative; z-index:2; display:flex; justify-content:space-between; align-items:center; gap:24px; flex-wrap:wrap;
            padding:16px 72px 20px; color:#fff; background:rgba(2,6,23,.8); backdrop-filter:blur(10px); border-top:1px solid rgba(255,255,255,.05); }
        .cap h3 { font-weight:800; font-size:1.15rem; margin:0 0 3px; }
        .cap p { margin:0; font-size:13.5px; opacity:.7; max-width:720px; }
        .cap-r { display:flex; align-items:center; gap:16px; flex-wrap:wrap; }
        .cnt { font-weight:800; font-size:13px; opacity:.6; letter-spacing:1px; }
        .dots { display:flex; flex-wrap:wrap; gap:7px; justify-content:flex-end; max-width:340px; }
        .dot { width:9px; height:9px; border-radius:99px; border:0; background:rgba(255,255,255,.2); transition:.35s; cursor:pointer; padding:0; }
        .dot.on { width:30px; background:var(--k4); }
        .fsbtn { width:40px; height:40px; border-radius:10px; border:1px solid rgba(255,255,255,.2); background:rgba(255,255,255,.1);
            color:#fff; display:grid; place-items:center; cursor:pointer; transition:.25s; }
        .fsbtn:hover { background:#fff; color:var(--h8); }
        .progress-s { position:absolute; left:0; bottom:0; height:4px; z-index:4; background:linear-gradient(90deg,var(--h5),var(--k4)); width:0; }
        .progress-s.run { animation:bar var(--dur,5s) linear forwards; }

        @media (max-width:992px) {
            .stage { padding:0 14px; }
            .slide { inset:16px 60px 0; }
            .cap { padding:14px 60px 18px; }
        }
        @media (max-width:768px) {
            .frame { height:auto; }
            .viewport { height:58vw; min-height:220px; flex:none; }
            .slide { inset:10px 10px 0; }
            .arrow { width:36px; height:36px; }
            .arrow.l { left:6px; } .arrow.r { right:6px; }
            .cap { padding:14px 14px 18px; }
            .dots { justify-content:flex-start; }
        }

        /* Section */
        .sec { padding:70px 20px 10px; }
        .sec-h { text-align:center; margin-bottom:38px; }
        .sec-h span { font-size:12px; font-weight:800; letter-spacing:2px; text-transform:uppercase; color:var(--h5); }
        .sec-h h2 { font-weight:800; font-size:clamp(1.7rem,3.5vw,2.4rem); letter-spacing:-1px; margin:8px 0; color:#fff; }
        .sec-h p { color:var(--mute); max-width:640px; margin:0 auto; }

        .fcard { background:var(--card-dark); backdrop-filter:blur(14px); border:1px solid var(--line); border-radius:22px; padding:26px; height:100%;
            transition:.35s cubic-bezier(.175,.885,.32,1.275); }
        .fcard:hover { transform:translateY(-8px); border-color:rgba(16,185,129,.4); box-shadow:0 24px 40px -16px rgba(0,0,0,.6); }
        .fic { width:54px; height:54px; border-radius:16px; display:grid; place-items:center; font-size:24px; margin-bottom:16px;
            background:linear-gradient(135deg,rgba(16,185,129,.2),rgba(5,150,105,.1)); color:var(--h5); border:1px solid rgba(16,185,129,.2); transition:.3s; }
        .fcard:hover .fic { transform:scale(1.12) rotate(8deg); background:var(--h5); color:#fff; }
        .fcard h5 { font-weight:800; font-size:1.05rem; color:#fff; }
        .fcard p { color:var(--mute); font-size:14px; margin:0; line-height:1.6; }

        /* Dokumen */
        .docs { display:flex; flex-wrap:wrap; gap:10px; justify-content:center; }
        .doc { background:rgba(255,255,255,.05); border:1px solid var(--line); border-radius:14px; padding:10px 16px; font-weight:700; font-size:13.5px; transition:.25s; color:#e2e8f0; }
        .doc i { color:var(--h5); margin-right:7px; }
        .doc:hover { background:var(--h6); color:#fff; border-color:var(--h6); transform:translateY(-3px); }
        .doc:hover i { color:#fff; }

        /* Langkah */
        .step { text-align:center; padding:0 10px; position:relative; }
        .step .no { width:62px; height:62px; border-radius:50%; margin:0 auto 14px; display:grid; place-items:center; font-weight:800; font-size:1.4rem; color:#fff;
            background:linear-gradient(135deg,var(--h5),var(--h8)); box-shadow:0 10px 24px rgba(0,0,0,.5); border:2px solid rgba(255,255,255,.1); }
        .step h6 { font-weight:800; color:#fff; } .step p { color:var(--mute); font-size:14px; }

        /* Harga */
        .price { position:relative; background:var(--card-dark); border:1px solid var(--line); border-radius:26px; padding:34px 28px; height:100%; transition:.35s; backdrop-filter:blur(14px); }
        .price:hover { transform:translateY(-8px); box-shadow:0 30px 50px -20px rgba(0,0,0,.6); border-color:rgba(255,255,255,.2); }
        .price.pop { border:2px solid var(--h5); background:linear-gradient(180deg,rgba(16,185,129,.1),var(--card-dark) 40%); box-shadow:0 30px 60px -25px rgba(16,185,129,.2); }
        .pop-tag { position:absolute; top:-14px; left:50%; transform:translateX(-50%); background:linear-gradient(135deg,var(--k4),#f59e0b); color:#422006;
            font-size:12px; font-weight:800; padding:6px 16px; border-radius:99px; box-shadow:0 6px 14px rgba(0,0,0,.4); white-space:nowrap; }
        .price h4 { font-weight:800; color:#fff; }
        .amt { font-size:2.3rem; font-weight:800; letter-spacing:-1px; color:#fff; }
        .amt small { font-size:14px; font-weight:600; color:var(--mute); letter-spacing:0; }
        .price ul { list-style:none; padding:0; margin:20px 0 26px; }
        .price li { padding:7px 0; font-size:14.5px; display:flex; gap:10px; align-items:flex-start; color:#cbd5e1; }
        .price li i { color:var(--h5); margin-top:2px; }

        /* CTA */
        .cta { max-width:1000px; margin:80px auto 0; border-radius:32px; padding:56px 28px; text-align:center; color:#fff; position:relative; overflow:hidden;
            background:linear-gradient(135deg,var(--h8),var(--h9)); box-shadow:0 40px 80px -30px rgba(0,0,0,.8); border:1px solid rgba(255,255,255,.1); }
        .cta::before { content:""; position:absolute; width:340px; height:340px; border-radius:50%; right:-80px; top:-120px;
            background:radial-gradient(circle,rgba(250,204,21,.15),transparent 65%); }
        .cta > * { position:relative; }
        .cta h2 { font-weight:800; letter-spacing:-1px; color:#fff; }
        .cta .btn-w { background:#fff; color:var(--h9); font-weight:800; border-radius:14px; padding:14px 30px; text-decoration:none; display:inline-flex; gap:8px; transition:.3s; }
        .cta .btn-w:hover { transform:translateY(-3px) scale(1.03); box-shadow:0 14px 30px rgba(0,0,0,.4); color:var(--h9); }
        footer { text-align:center; color:var(--mute); font-size:13px; padding:40px 20px 30px; }
    </style>
</head>
<body>
<!-- Latar Belakang Animasi Jaringan -->
<canvas id="bg-canvas"></canvas>
<div class="bg-glow"></div>

{{-- Navbar --}}
<nav class="nav-c" id="nav">
    <div class="container-fluid d-flex align-items-center justify-content-between">
        <a class="d-flex align-items-center gap-3 text-decoration-none" href="{{ route('landing') }}">
            <div class="logo"><i class="bi bi-receipt-cutoff"></i></div>
            <span class="fw-bolder fs-3 text-white" style="letter-spacing:-1px;">e-SPJ <span class="grad">Digital</span></span>
        </a>
        <div class="d-flex align-items-center gap-3">
            <a href="#fitur" class="btn-ghost d-none d-md-inline-flex">Fitur</a>
            <a href="#harga" class="btn-ghost d-none d-md-inline-flex">Harga</a>
            <a href="{{ route('login') }}" class="btn-main"><i class="bi bi-box-arrow-in-right"></i> Masuk</a>
        </div>
    </div>
</nav>

{{-- Hero (Judul Saja) --}}
<section class="hero">
    <div class="container">
        <h4 class="rise d1">SPJ Selesai Lebih Cepat,<br><span class="grad">Anggaran Terkendali.</span></h4>
    </div>
</section>

{{-- Slider --}}
<section class="stage rise d4" id="demo">
    @if(count($slides))
        <div class="frame" id="frame">
            <div class="viewport">
                @foreach($slides as $i => $s)
                    <div class="slide {{ $i === 0 ? 'on' : '' }}">
                        <img src="{{ $s['url'] }}" alt="{{ $s['judul'] }}" @if($i > 0) loading="lazy" @endif>
                    </div>
                @endforeach
                <button class="arrow l" id="prev" aria-label="Sebelumnya"><i class="bi bi-chevron-left"></i></button>
                <button class="arrow r" id="next" aria-label="Berikutnya"><i class="bi bi-chevron-right"></i></button>
            </div>

            <div class="cap">
                <div>
                    <h3 id="capJudul">{{ $slides[0]['judul'] }}</h3>
                    <p id="capDesk">{{ $slides[0]['deskripsi'] }}</p>
                </div>
                <div class="cap-r">
                    <span class="cnt" id="cnt">1 / {{ count($slides) }}</span>
                    <div class="dots" id="dots">
                        @foreach($slides as $i => $s)
                            <button class="dot {{ $i === 0 ? 'on' : '' }}" aria-label="Slide {{ $i + 1 }}"></button>
                        @endforeach
                    </div>
                    <button class="fsbtn" id="fs" title="Layar penuh"><i class="bi bi-arrows-fullscreen"></i></button>
                </div>
            </div>
            <div class="progress-s" id="prog"></div>
        </div>
    @else
        <div class="text-center text-muted py-5"><i class="bi bi-images fs-1 opacity-25 d-block mb-2"></i>Gambar belum tersedia di folder iklan.</div>
    @endif
</section>

{{-- Fitur --}}
<section class="sec container" id="fitur">
    <div class="sec-h reveal">
        <span>Fitur Unggulan</span>
        <h2>Semua Kebutuhan SPJ OPD, Satu Aplikasi</h2>
        <p>Dirancang mengikuti alur kerja SPJ instansi pemerintah daerah.</p>
    </div>
    @php
        $fitur = [
            ['bi-cloud-arrow-up','Import DPA Otomatis','Unggah Excel DPA, hierarki program sampai rekening belanja terbentuk otomatis.'],
            ['bi-speedometer2','Dashboard Real-time','Pagu, realisasi final, SPJ dalam proses, dan sisa anggaran terpantau seketika.'],
            ['bi-shield-check','Kontrol Sisa Pagu','Belanja dicek terhadap sisa pagu per rekening sehingga tidak ada realisasi melebihi anggaran.'],
            ['bi-ui-checks-grid','Input SPJ Terpandu','Kategori belanja menentukan dokumen, pejabat, dan penyedia yang wajib diisi.'],
            ['bi-printer','Cetak Dokumen Otomatis','Nota pesanan, berita acara, BAST, dan kwitansi terisi dari data SPJ.'],
            ['bi-diagram-3','Verifikasi Berjenjang','Alur pengajuan, verifikasi, dan persetujuan dengan riwayat approval tercatat.'],
        ];
    @endphp
    <div class="row g-4">
        @foreach($fitur as $i => [$ic,$jd,$ds])
            <div class="col-md-6 col-lg-4 reveal" style="transition-delay:{{ $i * .07 }}s">
                <div class="fcard">
                    <div class="fic"><i class="bi {{ $ic }}"></i></div>
                    <h5>{{ $jd }}</h5>
                    <p>{{ $ds }}</p>
                </div>
            </div>
        @endforeach
    </div>

    <div class="text-center mt-5 reveal">
        <div class="fw-bold text-secondary mb-3 small text-uppercase" style="letter-spacing:1.5px">Dokumen yang bisa dicetak otomatis</div>
        <div class="docs">
            @foreach(['Nota Pesanan','BA Pengadaan','BA Pemeriksaan','BA Penerimaan','BAST','Kwitansi','Daftar Penerima'] as $d)
                <span class="doc"><i class="bi bi-file-earmark-check-fill"></i>{{ $d }}</span>
            @endforeach
        </div>
    </div>
</section>

{{-- Alur --}}
<section class="sec container">
    <div class="sec-h reveal">
        <span>Cara Kerja</span>
        <h2>Mulai dalam 4 Langkah</h2>
    </div>
    <div class="row g-4">
        @foreach([['Daftar OPD','Ajukan pendaftaran OPD dan aktifkan paket langganan.'],['Import DPA','Unggah DPA, anggaran per rekening langsung siap dipakai.'],['Buat SPJ','Input belanja, lampirkan pejabat dan penyedia, lalu ajukan.'],['Verifikasi & Cetak','SPJ diverifikasi, dokumen dicetak, realisasi otomatis terupdate.']] as $i => [$jd,$ds])
            <div class="col-6 col-lg-3 reveal" style="transition-delay:{{ $i * .1 }}s">
                <div class="step">
                    <div class="no">{{ $i + 1 }}</div>
                    <h6>{{ $jd }}</h6>
                    <p>{{ $ds }}</p>
                </div>
            </div>
        @endforeach
    </div>
</section>

{{-- Harga --}}
@if($pakets->count())
<section class="sec container" id="harga">
    <div class="sec-h reveal">
        <span>Paket Langganan</span>
        <h2>Pilih Paket yang Sesuai OPD Anda</h2>
        <p>Harga transparan, tanpa biaya tersembunyi.</p>
    </div>
    <div class="row g-4 justify-content-center">
        @foreach($pakets as $p)
            @php
                $bln = (float) $p->harga_bulanan; $thn = (float) $p->harga_tahunan;
                $rp = fn ($n) => 'Rp' . number_format($n, 0, ',', '.');
            @endphp
            <div class="col-md-6 col-lg-4 reveal">
                <div class="price {{ $p->is_populer ? 'pop' : '' }}">
                    @if($p->is_populer)<span class="pop-tag">⭐ PALING POPULER</span>@endif
                    <h4>{{ $p->nama }}</h4>
                    <div class="amt mt-2">
                        @if($bln > 0)
                            {{ $rp($bln) }} <small>/ bulan</small>
                        @elseif($thn > 0)
                            {{ $rp($thn) }} <small>/ tahun</small>
                        @else
                            Gratis
                        @endif
                    </div>
                    @if($bln > 0 && $thn > 0)
                        <div class="small text-success fw-bold mb-2">atau {{ $rp($thn) }} / tahun</div>
                    @endif
                    <ul>
                        @foreach((array) $p->fitur as $f)
                            <li><i class="bi bi-check-circle-fill"></i><span>{{ $f }}</span></li>
                        @endforeach
                    </ul>
                    <a href="{{ route('register') }}" class="{{ $p->is_populer ? 'btn-main' : 'btn-ghost' }} w-100 justify-content-center">Pilih Paket Ini</a>
                </div>
            </div>
        @endforeach
    </div>
</section>
@endif

{{-- CTA --}}
<section class="container px-3">
    <div class="cta reveal">
        <h2>Siap Mempercepat SPJ OPD Anda?</h2>
        <p class="opacity-75 mb-4">Daftarkan OPD Anda sekarang dan rasakan SPJ yang rapi, cepat, dan terkendali.</p>
        <div class="d-flex flex-wrap gap-3 justify-content-center">
            <a href="{{ route('register') }}" class="btn-w"><i class="bi bi-rocket-takeoff"></i> Daftar OPD Baru</a>
            <a href="{{ route('login') }}" class="btn-w" style="background:rgba(255,255,255,.1);color:#fff;border:1px solid rgba(255,255,255,.2)"><i class="bi bi-box-arrow-in-right"></i> Sudah Punya Akun</a>
        </div>
    </div>
</section>

<footer>&copy; {{ date('Y') }} e-SPJ Digital &middot; Aplikasi SPJ untuk OPD</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Navbar
    addEventListener('scroll', () => {
        const n = document.getElementById('nav');
        n.style.padding = scrollY > 20 ? '8px 32px' : '14px 32px';
        n.style.boxShadow = scrollY > 20 ? '0 10px 30px -10px rgba(0,0,0,.5)' : 'none';
        n.style.background = scrollY > 20 ? 'rgba(2,6,23,.9)' : 'rgba(2,6,23,.5)';
    });

    // Slider otomatis
    (() => {
        const data = @json($slides);
        const slides = document.querySelectorAll('.slide');
        if (slides.length < 1) return;

        const dots  = document.querySelectorAll('.dot');
        const judul = document.getElementById('capJudul');
        const desk  = document.getElementById('capDesk');
        const cnt   = document.getElementById('cnt');
        const prog  = document.getElementById('prog');
        const frame = document.getElementById('frame');
        const fs    = document.getElementById('fs');
        const DUR = 5000;
        let i = 0, timer = null, paused = false;

        function tampil(n) {
            slides[i].classList.remove('on'); dots[i].classList.remove('on');
            i = (n + slides.length) % slides.length;
            slides[i].classList.add('on'); dots[i].classList.add('on');
            judul.textContent = data[i].judul;
            desk.textContent  = data[i].deskripsi;
            cnt.textContent   = (i + 1) + ' / ' + slides.length;
            mulai();
        }
        function mulai() {
            clearTimeout(timer);
            prog.classList.remove('run'); void prog.offsetWidth;
            if (paused || slides.length < 2) return;
            prog.style.setProperty('--dur', DUR + 'ms');
            prog.classList.add('run');
            timer = setTimeout(() => tampil(i + 1), DUR);
        }
        function jeda(v) { paused = v; if (v) { clearTimeout(timer); prog.classList.remove('run'); } else mulai(); }

        document.getElementById('next').onclick = () => tampil(i + 1);
        document.getElementById('prev').onclick = () => tampil(i - 1);
        dots.forEach((d, n) => d.onclick = () => tampil(n));

        frame.addEventListener('mouseenter', () => jeda(true));
        frame.addEventListener('mouseleave', () => jeda(false));
        frame.addEventListener('touchstart', () => jeda(true), { passive: true });
        frame.addEventListener('touchend', () => setTimeout(() => jeda(false), 3000));
        document.addEventListener('keydown', e => { if (e.key === 'ArrowRight') tampil(i + 1); if (e.key === 'ArrowLeft') tampil(i - 1); });
        document.addEventListener('visibilitychange', () => jeda(document.hidden));

        // Tombol layar penuh
        fs.onclick = () => {
            if (document.fullscreenElement) document.exitFullscreen();
            else (frame.requestFullscreen || frame.webkitRequestFullscreen).call(frame);
        };
        document.addEventListener('fullscreenchange', () => {
            fs.innerHTML = document.fullscreenElement
                ? '<i class="bi bi-fullscreen-exit"></i>'
                : '<i class="bi bi-arrows-fullscreen"></i>';
        });

        mulai();
    })();

    // Animasi Reveal saat scroll
    const reveals = document.querySelectorAll('.reveal');
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('in');
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.1 });
    reveals.forEach(r => observer.observe(r));

    // === LATAR BELAKANG ANIMASI JARINGAN (NETWORK CANVAS) ===
    const canvas = document.getElementById('bg-canvas');
    const ctx = canvas.getContext('2d');
    let width, height;
    let particles = [];
    
    // Pengaturan Animasi
    const particleCount = 80; // Jumlah titik (sesuaikan dengan performa)
    const maxDistance = 180;  // Jarak maksimal antar titik untuk ditarik garis
    const speed = 1.5;        // Kecepatan gerak titik

    function resize() {
        width = canvas.width = window.innerWidth;
        height = canvas.height = window.innerHeight;
    }
    window.addEventListener('resize', resize);
    resize();

    class Particle {
        constructor() {
            this.x = Math.random() * width;
            this.y = Math.random() * height;
            this.vx = (Math.random() - 0.5) * speed;
            this.vy = (Math.random() - 0.5) * speed;
            this.radius = Math.random() * 2 + 1;
        }
        update() {
            this.x += this.vx;
            this.y += this.vy;
            // Pantulan jika menyentuh ujung layar
            if (this.x < 0 || this.x > width) this.vx *= -1;
            if (this.y < 0 || this.y > height) this.vy *= -1;
        }
        draw() {
            ctx.beginPath();
            ctx.arc(this.x, this.y, this.radius, 0, Math.PI * 2);
            ctx.fillStyle = 'rgba(16, 185, 129, 0.6)'; // Warna hijau emerald
            ctx.fill();
        }
    }

    // Inisialisasi partikel
    for (let i = 0; i < particleCount; i++) {
        particles.push(new Particle());
    }

    function animate() {
        ctx.clearRect(0, 0, width, height); // Bersihkan canvas
        
        particles.forEach(p => {
            p.update();
            p.draw();
        });

        // Gambar garis penghubung
        for (let i = 0; i < particles.length; i++) {
            for (let j = i + 1; j < particles.length; j++) {
                const dx = particles[i].x - particles[j].x;
                const dy = particles[i].y - particles[j].y;
                const dist = Math.sqrt(dx * dx + dy * dy);

                if (dist < maxDistance) {
                    ctx.beginPath();
                    ctx.moveTo(particles[i].x, particles[i].y);
                    ctx.lineTo(particles[j].x, particles[j].y);
                    // Opacity garis memudar seiring jarak
                    const opacity = 1 - (dist / maxDistance);
                    ctx.strokeStyle = `rgba(16, 185, 129, ${opacity * 0.4})`;
                    ctx.lineWidth = 1;
                    ctx.stroke();
                }
            }
        }
        requestAnimationFrame(animate);
    }
    animate();
</script>
</body>
</html>