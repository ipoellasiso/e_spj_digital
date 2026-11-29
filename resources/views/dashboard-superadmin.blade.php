@extends('layouts.app')

@section('title', 'Beranda')
@section('nav', 'beranda')

@include('dashboard-styles')

@push('styles')
<style>
    .rank { max-height:420px; overflow-y:auto; padding:8px 24px 16px; }
    .rank-row { display:grid; grid-template-columns:34px 1fr auto; gap:12px; align-items:center; padding:11px 0; border-bottom:1px dashed var(--line); }
    .rank-row:last-child { border-bottom:0; }
    .rank-no { width:34px; height:34px; border-radius:10px; display:grid; place-items:center; font-weight:800; font-size:12px; background:#f1f5f9; color:var(--mute); }
    .rank-row:nth-child(1) .rank-no { background:#fef3c7; color:#b45309; }
    .rank-row:nth-child(2) .rank-no { background:#e2e8f0; color:#334155; }
    .rank-row:nth-child(3) .rank-no { background:#fed7aa; color:#9a3412; }
    .tg { display:flex; justify-content:space-between; align-items:center; padding:16px 24px; border-bottom:1px solid var(--line); }
    .tg:last-child { border-bottom:0; }
    .tg .n { font-size:1.6rem; font-weight:800; letter-spacing:-1px; }
    .hero-sa { background:linear-gradient(135deg,#0f172a 0%,#064e3b 55%,#059669 100%); }

    /* Pilihan OPD */
    .opd-pick { position:relative; display:inline-block; }
    .opd-pick select { appearance:none; background:rgba(255,255,255,.15); color:#fff; font-weight:700; font-size:14px;
        border:1px solid rgba(255,255,255,.35); border-radius:14px; padding:11px 44px 11px 18px; min-width:280px; max-width:100%;
        backdrop-filter:blur(8px); cursor:pointer; transition:.25s; }
    .opd-pick select:hover, .opd-pick select:focus { background:rgba(255,255,255,.25); outline:0; }
    .opd-pick select option { color:#000; background:#fff; }
    .opd-pick i { position:absolute; right:16px; top:50%; transform:translateY(-50%); pointer-events:none; color:#fff; }
</style>
@endpush

@section('content')
@php
    $rp = fn ($n) => 'Rp' . number_format($n, 0, ',', '.');
    $ringC = 2 * M_PI * 70;
@endphp

<div class="dash">

    @if($tagihanMenunggu > 0)
        <div class="notice rise">
            <div class="d-flex align-items-center gap-3">
                <div class="bell"><i class="bi bi-bell-fill"></i></div>
                <div>
                    <strong style="color:#9a3412">Ada Tagihan Baru!</strong><br>
                    <span style="color:#c2410c;font-size:13.5px">{{ $tagihanMenunggu }} bukti transfer OPD menunggu verifikasi Anda.</span>
                </div>
            </div>
            <a href="{{ route('superadmin.tagihan.index') }}" class="go">Verifikasi Sekarang <i class="bi bi-arrow-right ms-1"></i></a>
        </div>
    @endif

    {{-- HERO --}}
    <div class="hero hero-sa rise mb-4">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-4">
            <div style="max-width:640px">
                <div class="sub mb-1">
                    <i class="bi bi-calendar3 me-1"></i> {{ $opdTerpilih ? 'Per OPD' : 'Seluruh OPD' }} &middot; per {{ now()->translatedFormat('j F Y') }}
                </div>
                <h1>{{ $opdTerpilih->nama ?? 'Ringkasan Seluruh OPD' }}</h1>

                <form method="GET" action="{{ url()->current() }}" class="mt-3">
                    <div class="opd-pick">
                        <select name="opd" onchange="this.form.submit()">
                            <option value="">Semua OPD</option>
                            @foreach($daftarOpd as $o)
                                <option value="{{ $o->id }}" @selected($opdId == $o->id)>{{ $o->nama }}</option>
                            @endforeach
                        </select>
                        <i class="bi bi-chevron-down"></i>
                    </div>
                </form>

                <div class="sub mt-4">Total Pagu Anggaran {{ $tahun }}</div>
                <div class="hero-amount counter" data-target="{{ $pagu }}">{{ $rp(0) }}</div>
                <div class="d-flex flex-wrap gap-2 mt-3">
                    @unless($opdTerpilih)
                        <span class="hero-chip"><i class="bi bi-building"></i> {{ $opd_ber_dpa }} / {{ $total_opd }} OPD punya DPA aktif</span>
                    @endunless
                    <span class="hero-chip"><i class="bi bi-file-earmark-text"></i> {{ $total_spj }} SPJ</span>
                    <span class="hero-chip"><i class="bi bi-wallet2"></i> Sisa {{ $rp($sisa) }}</span>
                </div>
            </div>
            <div class="ring">
                <svg width="170" height="170" viewBox="0 0 170 170">
                    <circle class="trk" cx="85" cy="85" r="70" fill="none" stroke-width="14"/>
                    <circle class="val" id="ringVal" cx="85" cy="85" r="70" fill="none" stroke-width="14"
                            stroke-dasharray="{{ $ringC }}" stroke-dashoffset="{{ $ringC }}"
                            data-offset="{{ $ringC * (1 - min($persen_final, 100) / 100) }}"/>
                </svg>
                <div class="mid"><b>{{ $persen_final }}%</b><small>Terserap</small></div>
            </div>
        </div>
    </div>

    {{-- KPI --}}
    <div class="row g-4 mb-4">
        @php
            $kpis = [
                ['k-indigo','bi-wallet2','Total Pagu',$pagu,100,$opdTerpilih ? 'Anggaran tahun '.$tahun : $opd_ber_dpa.' OPD'],
                ['k-green','bi-check-circle','Realisasi Final',$realisasi,$persen_final,$persen_final.'% dari pagu'],
                ['k-amber','bi-hourglass-split','SPJ Dalam Proses',$proses,$persen_proses,$persen_proses.'% dari pagu'],
                ['k-sky','bi-piggy-bank','Sisa Pagu',$sisa,$persen_sisa,$persen_sisa.'% dari pagu'],
            ];
        @endphp
        @foreach($kpis as $i => [$cls,$icon,$label,$val,$pct,$note])
            <div class="col-sm-6 col-xl-3 rise" style="animation-delay:{{ .1 + $i * .08 }}s">
                <div class="kpi {{ $cls }}">
                    <div class="ic"><i class="bi {{ $icon }}"></i></div>
                    <div class="lbl">{{ $label }}</div>
                    <div class="num counter" data-target="{{ $val }}">{{ $rp(0) }}</div>
                    <div class="mini"><i data-w="{{ min(max($pct,0),100) }}%"></i></div>
                    <div class="note">{{ $note }}</div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Chart --}}
    <div class="row g-4 mb-4">
        <div class="col-lg-8 rise" style="animation-delay:.4s">
            <div class="pnl">
                <div class="pnl-h">
                    <span><i class="bi bi-bar-chart-line-fill me-2" style="color:var(--g1)"></i>Tren Realisasi {{ $opdTerpilih ? 'OPD' : 'Seluruh OPD' }}</span>
                    <small class="text-muted fw-semibold">Tahun {{ $tahun }}</small>
                </div>
                <div class="chart-box"><canvas id="chTren"></canvas></div>
            </div>
        </div>
        <div class="col-lg-4 rise" style="animation-delay:.5s">
            <div class="pnl">
                <div class="pnl-h">
                    <span><i class="bi bi-pie-chart-fill me-2" style="color:#6366f1"></i>Status SPJ</span>
                    <small class="text-muted fw-semibold">{{ $total_spj }} SPJ</small>
                </div>
                <div class="chart-box sm"><canvas id="chStatus"></canvas></div>
                <div class="px-4 pb-4">
                    @php $warna = ['Draft'=>'#94a3b8','Diajukan'=>'#6366f1','Verifikasi'=>'#f59e0b','Final'=>'#10b981']; @endphp
                    @foreach($status_chart as $nama => $n)
                        <div class="lg"><span style="--d:{{ $warna[$nama] }}">{{ $nama }}</span><b>{{ $n }}</b></div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    {{-- Ranking OPD / Pagu tipis + Tagihan --}}
    <div class="row g-4 mb-4">
        <div class="col-xl-7 rise" style="animation-delay:.55s">
            <div class="pnl">
            @if($opdTerpilih)
                <div class="pnl-h"><span><i class="bi bi-exclamation-triangle-fill me-2 text-warning"></i>Pagu Paling Tipis</span></div>
                <div class="p-4">
                    @forelse($pagu_tipis as $it)
                        @php $kritis = $it['persen'] <= 10; @endphp
                        <div class="mb-4">
                            <div class="d-flex justify-content-between small mb-2">
                                <span class="fw-bold text-truncate me-2">{{ $it['nama'] }}</span>
                                <span class="fw-bold" style="color:{{ $kritis ? '#ef4444' : 'var(--g1)' }}">sisa {{ $it['persen'] }}%</span>
                            </div>
                            <div class="bar"><i data-w="{{ 100 - $it['persen'] }}%"
                                style="background:{{ $kritis ? 'linear-gradient(90deg,#f87171,#ef4444)' : 'linear-gradient(90deg,#34d399,#059669)' }}"></i></div>
                            <div class="small text-muted mt-1">{{ $rp($it['sisa']) }}</div>
                        </div>
                    @empty
                        <div class="empty"><i class="bi bi-shield-check"></i><b>Semua pagu dalam kondisi aman.</b></div>
                    @endforelse
                </div>
            @else
                <div class="pnl-h">
                    <span><i class="bi bi-trophy-fill me-2 text-warning"></i>Serapan Anggaran per OPD</span>
                    <small class="text-muted fw-semibold">{{ $opd_ber_dpa }} OPD</small>
                </div>
                <div class="rank">
                    @forelse($perOpd as $i => $o)
                        <div class="rank-row">
                            <div class="rank-no">{{ $i + 1 }}</div>
                            <div>
                                <div class="d-flex justify-content-between small mb-1">
                                    <span class="fw-bold text-truncate me-2">{{ $o['nama'] }}</span>
                                    <span class="fw-bold" style="color:var(--g1)">{{ $o['persen'] }}%</span>
                                </div>
                                <div class="bar"><i data-w="{{ min($o['persen'],100) }}%"
                                    style="background:{{ $o['persen'] < 25 ? 'linear-gradient(90deg,#fbbf24,#f59e0b)' : 'linear-gradient(90deg,#34d399,#059669)' }}"></i></div>
                            </div>
                            <div class="text-end small text-muted" style="min-width:110px">
                                <b class="text-dark">{{ $rp($o['realisasi']) }}</b><br>dari {{ $rp($o['pagu']) }}
                            </div>
                        </div>
                    @empty
                        <div class="empty"><i class="bi bi-building"></i>Belum ada DPA aktif.</div>
                    @endforelse
                </div>
            @endif
            </div>
        </div>

        <div class="col-xl-5 rise" style="animation-delay:.6s">
            <div class="pnl">
                <div class="pnl-h">
                    <span><i class="bi bi-receipt me-2" style="color:#f97316"></i>Tagihan</span>
                    <a href="{{ route('superadmin.tagihan.index') }}">Kelola <i class="bi bi-arrow-right"></i></a>
                </div>
                <div class="tg">
                    <div><div class="n" style="color:#ea580c">{{ $tagihanMenunggu }}</div><small class="text-muted fw-semibold">Menunggu verifikasi</small></div>
                    <i class="bi bi-hourglass-split fs-2" style="color:#fdba74"></i>
                </div>
                <div class="tg">
                    <div><div class="n" style="color:#dc2626">{{ $tagihanBelumBayar }}</div><small class="text-muted fw-semibold">Belum dibayar</small></div>
                    <i class="bi bi-exclamation-circle fs-2" style="color:#fca5a5"></i>
                </div>
                <div class="tg">
                    <div><div class="n" style="color:#059669">{{ $tagihanSelesai }}</div><small class="text-muted fw-semibold">Selesai</small></div>
                    <i class="bi bi-patch-check fs-2" style="color:#6ee7b7"></i>
                </div>
            </div>
        </div>
    </div>

    {{-- SPJ terbaru --}}
    <div class="row g-4">
        <div class="col-12 rise" style="animation-delay:.7s">
            <div class="pnl">
                <div class="pnl-h">
                    <span><i class="bi bi-clock-history me-2" style="color:#3b82f6"></i>SPJ Terbaru {{ $opdTerpilih ? '' : 'Lintas OPD' }}</span>
                </div>
                <div class="table-responsive">
                    <table class="tbl">
                        <thead>
                            <tr>
                                <th>Nomor</th>
                                <th>OPD</th>
                                <th>Uraian</th>
                                <th class="text-end">Jumlah</th>
                                <th class="text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                        @forelse($spj_terbaru as $s)
                            <tr>
                                <td class="fw-bold text-muted">#{{ $s['no'] }}</td>
                                <td class="fw-semibold">{{ $s['opd'] }}</td>
                                <td>
                                    <div class="fw-bold">{{ $s['uraian'] }}</div>
                                    <div class="small text-muted">{{ $s['tgl'] }}</div>
                                </td>
                                <td class="text-end fw-bold">{{ $rp($s['jumlah']) }}</td>
                                <td class="text-center"><span class="bdg b-{{ $s['status'] }}">{{ ucfirst($s['status']) }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="5"><div class="empty"><i class="bi bi-inbox"></i>Belum ada SPJ.</div></td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const rp = n => 'Rp' + new Intl.NumberFormat('id-ID').format(Math.round(n));

    // Counter angka
    document.querySelectorAll('.counter').forEach(el => {
        const target = +el.dataset.target; if (!target) return;
        const t0 = performance.now(), dur = 1800;
        const tick = now => {
            const p = Math.min((now - t0) / dur, 1);
            el.textContent = rp(target * (1 - Math.pow(1 - p, 4)));
            if (p < 1) requestAnimationFrame(tick);
        };
        requestAnimationFrame(tick);
    });

    // Progress bar & ring
    setTimeout(() => {
        document.querySelectorAll('[data-w]').forEach(b => b.style.width = b.dataset.w);
        const r = document.getElementById('ringVal');
        if (r) r.style.strokeDashoffset = r.dataset.offset;
    }, 400);

    Chart.defaults.font.family = 'Plus Jakarta Sans, sans-serif';
    Chart.defaults.color = '#64748b';

    // Tren bulanan: bar (nilai) + line (kumulatif %)
    const ctx = document.getElementById('chTren').getContext('2d');
    const grad = ctx.createLinearGradient(0, 0, 0, 300);
    grad.addColorStop(0, 'rgba(16,185,129,.9)');
    grad.addColorStop(1, 'rgba(16,185,129,.25)');

    new Chart(ctx, {
        data: {
            labels: ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'],
            datasets: [
                { type:'bar', label:'Realisasi bulan ini', data:@json($chart_bulanan),
                  backgroundColor:grad, borderRadius:10, borderSkipped:false, yAxisID:'y', maxBarThickness:34 },
                { type:'line', label:'Kumulatif (% pagu)', data:@json($chart_kumulatif),
                  borderColor:'#f59e0b', backgroundColor:'#fff', borderWidth:3, tension:.4,
                  pointRadius:4, pointHoverRadius:8, pointBorderWidth:2, pointBorderColor:'#f59e0b', yAxisID:'y1' }
            ]
        },
        options: {
            responsive:true, maintainAspectRatio:false,
            interaction:{ mode:'index', intersect:false },
            animation:{ duration:1800, easing:'easeOutQuart' },
            plugins:{
                legend:{ position:'bottom', labels:{ usePointStyle:true, boxWidth:8, font:{ weight:'bold' } } },
                tooltip:{ backgroundColor:'#0f172a', padding:12, cornerRadius:10,
                    callbacks:{ label:c => c.dataset.yAxisID === 'y1' ? ` Kumulatif ${c.parsed.y}%` : ` ${rp(c.parsed.y)}` } }
            },
            scales:{
                x:{ grid:{ display:false } },
                y:{ beginAtZero:true, grid:{ color:'rgba(0,0,0,.05)', borderDash:[5,5] },
                    ticks:{ callback:v => v >= 1e9 ? (v/1e9)+' M' : v >= 1e6 ? (v/1e6)+' jt' : v } },
                y1:{ position:'right', min:0, max:100, grid:{ display:false }, ticks:{ callback:v => v + '%' } }
            }
        }
    });

    // Donut status SPJ
    const st = @json($status_chart);
    new Chart(document.getElementById('chStatus'), {
        type:'doughnut',
        data:{ labels:Object.keys(st), datasets:[{ data:Object.values(st),
            backgroundColor:['#94a3b8','#6366f1','#f59e0b','#10b981'], borderWidth:4, borderColor:'#fff', hoverOffset:10 }] },
        options:{ cutout:'72%', maintainAspectRatio:false, animation:{ animateRotate:true, duration:1800 },
                  plugins:{ legend:{ display:false } } }
    });
});
</script>
@endpush