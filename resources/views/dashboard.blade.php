@extends('layouts.app')

@section('title', 'Beranda')
@section('nav', 'beranda')

@include('dashboard-styles')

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
    <div class="hero rise mb-4">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-4">
            <div style="max-width:560px">
                <div class="sub mb-1"><i class="bi bi-calendar3 me-1"></i> Posisi anggaran per {{ now()->translatedFormat('j F Y') }}</div>
                <h1>Halo, {{ \Illuminate\Support\Str::of(auth()->user()->name)->words(2, '') }} 👋</h1>
                <div class="sub mt-3">Total Pagu Anggaran {{ $tahun }}</div>
                <div class="hero-amount counter" data-target="{{ $pagu }}">{{ $rp(0) }}</div>
                <div class="d-flex flex-wrap gap-2 mt-3">
                    <span class="hero-chip"><i class="bi bi-wallet2"></i> Sisa {{ $rp($sisa) }}</span>
                    <span class="hero-chip"><i class="bi bi-hourglass-split"></i> {{ $antrian_total }} menunggu verifikasi</span>
                </div>
                <a href="{{ route('spj.create') }}" class="btn-hero mt-4"><i class="bi bi-plus-lg"></i> Buat SPJ Baru</a>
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
                ['k-indigo','bi-wallet2','Pagu Anggaran',$pagu,100,'Anggaran tahun '.$tahun],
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
                <div class="pnl-h"><span><i class="bi bi-bar-chart-line-fill me-2" style="color:var(--g1)"></i>Tren Realisasi Bulanan</span>
                    <small class="text-muted fw-semibold">Tahun {{ $tahun }}</small></div>
                <div class="chart-box"><canvas id="chTren"></canvas></div>
            </div>
        </div>
        <div class="col-lg-4 rise" style="animation-delay:.5s">
            <div class="pnl">
                <div class="pnl-h"><span><i class="bi bi-pie-chart-fill me-2" style="color:#6366f1"></i>Status SPJ</span>
                    <small class="text-muted fw-semibold">{{ $total_spj }} SPJ</small></div>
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

    {{-- Tabel --}}
    <div class="row g-4">
        <div class="col-xl-5 rise" style="animation-delay:.55s">
            <div class="pnl">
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
            </div>
        </div>

        <div class="col-xl-7 rise" style="animation-delay:.6s">
            <div class="pnl">
                <div class="pnl-h"><span><i class="bi bi-clock-history me-2" style="color:#3b82f6"></i>SPJ Terbaru</span>
                    <a href="{{ route('spj.index') }}">Lihat Semua <i class="bi bi-arrow-right"></i></a></div>
                <div class="table-responsive">
                    <table class="tbl">
                        <thead><tr><th>Nomor</th><th>Uraian</th><th class="text-end">Jumlah</th><th class="text-center">Status</th></tr></thead>
                        <tbody>
                        @forelse($spj_terbaru as $s)
                            <tr>
                                <td class="fw-bold text-muted">#{{ $s['no'] }}</td>
                                <td><div class="fw-bold">{{ $s['uraian'] }}</div><div class="small text-muted">{{ $s['tgl'] }}</div></td>
                                <td class="text-end fw-bold">{{ $rp($s['jumlah']) }}</td>
                                <td class="text-center"><span class="bdg b-{{ $s['status'] }}">{{ ucfirst($s['status']) }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="4"><div class="empty"><i class="bi bi-inbox"></i>Belum ada SPJ.</div></td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-12 rise" style="animation-delay:.7s">
            <div class="pnl">
                <div class="pnl-h"><span><i class="bi bi-inbox-fill me-2" style="color:#ef4444"></i>Menunggu Verifikasi</span>
                    <span class="badge bg-danger rounded-pill">{{ $antrian_total }} SPJ</span></div>
                @forelse($antrian as $a)
                    <div class="q-item">
                        <div class="q-no">{{ $a['no'] }}</div>
                        <div class="flex-grow-1">
                            <div class="fw-bold">{{ $a['uraian'] }}</div>
                            <div class="small text-muted"><b style="color:#d97706">{{ $rp($a['jumlah']) }}</b> &middot; diajukan {{ $a['kapan'] }}</div>
                        </div>
                        <a href="{{ route('spj.antrian') }}" class="q-go" title="Verifikasi"><i class="bi bi-check2-square fs-5"></i></a>
                    </div>
                @empty
                    <div class="empty"><i class="bi bi-emoji-smile"></i><b>Tidak ada antrian. Semua beres!</b></div>
                @endforelse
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

    // Counter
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
    grad.addColorStop(0, 'rgba(16,185,129,.9)'); grad.addColorStop(1, 'rgba(16,185,129,.25)');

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

    // Donut status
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