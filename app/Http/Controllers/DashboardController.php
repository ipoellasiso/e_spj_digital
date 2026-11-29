<?php

namespace App\Http\Controllers;

use App\Models\AnggaranRekening;
use App\Models\DpaVersi;
use App\Models\Spj;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    // ====== SESUAIKAN DENGAN TABEL spj ANDA ======
    private const COL_NOMOR   = 'nomor';
    private const COL_URAIAN  = 'uraian';
    private const COL_JUMLAH  = 'total';
    private const COL_TANGGAL = 'tanggal';
    private const COL_STATUS  = 'status';
    private const COL_OPD     = 'opd_id';

    private const ST_DRAFT     = 'draft';
    private const ST_DIAJUKAN  = 'diajukan';
    private const ST_VERIFIKASI = 'verifikasi';
    private const ST_FINAL     = 'final';
    // ============================================

    public function __invoke(Request $request): View
    {
        /** @var \App\Models\User $user */
        $user  = auth()->user();
        $tahun = now()->year;
        $scoped = ! $user->isSuperadmin() && $user->opd_id;

        // 2. TAMBAH DI SINI, tepat setelah baris $scoped
        if ($user->isSuperadmin()) {
            return $this->superadmin($tahun, $request->integer('opd') ?: null);
        }

        // 1. DPA aktif
        $dpaAktif = DpaVersi::where('tahun', $tahun)->where('aktif', true)
            ->when($scoped, fn ($q) => $q->where('opd_id', $user->opd_id))
            ->first();

        $pagu = $realisasi = $proses = $sisa = 0;
        $persen_final = $persen_proses = $persen_sisa = 0;
        $pagu_tipis = [];

        if ($dpaAktif) {
            $sums = AnggaranRekening::where('dpa_versi_id', $dpaAktif->id)
                ->selectRaw('COALESCE(SUM(pagu),0) pagu, COALESCE(SUM(realisasi_final),0) realisasi, COALESCE(SUM(reserved),0) reserved')
                ->first();

            $pagu      = (float) $sums->pagu;
            $realisasi = (float) $sums->realisasi;
            $proses    = (float) $sums->reserved;
            $sisa      = $pagu - $realisasi - $proses;

            if ($pagu > 0) {
                $persen_final  = round($realisasi / $pagu * 100, 1);
                $persen_proses = round($proses / $pagu * 100, 1);
                $persen_sisa   = round($sisa / $pagu * 100, 1);
            }

            $pagu_tipis = AnggaranRekening::with('rekening')
                ->where('dpa_versi_id', $dpaAktif->id)
                ->where('pagu', '>', 0)
                ->whereRaw('(pagu - realisasi_final - reserved) < (pagu * 0.5)')
                ->orderByRaw('(pagu - realisasi_final - reserved) / pagu ASC')
                ->take(5)->get()
                ->map(function ($item) {
                    $sisa = $item->pagu - $item->realisasi_final - $item->reserved;
                    return [
                        'nama'   => $item->rekening->nama ?? 'Rekening',
                        'persen' => max(0, round($sisa / $item->pagu * 100)),
                        'sisa'   => $sisa,
                    ];
                })->toArray();
        }

                // 2. Query SPJ (global scope BelongsToOpd tetap berlaku)
        $spj = fn () => Spj::query()->where('tahun', $tahun);

        // 3. Tren bulanan (SPJ final per bulan + kumulatif % dari pagu)
        $perBulan = $spj()->toBase()
            ->where(self::COL_STATUS, self::ST_FINAL)
            ->selectRaw('MONTH(tanggal) AS bulan, SUM(total) AS jumlah')
            ->groupBy('bulan')->pluck('jumlah', 'bulan');

        $bulanIni = now()->month;
        $chart_bulanan = $chart_kumulatif = [];
        $kum = 0;
        for ($m = 1; $m <= 12; $m++) {
            $nilai = (float) ($perBulan[$m] ?? 0);
            $kum += $nilai;
            $chart_bulanan[]   = $nilai;
            $chart_kumulatif[] = $m <= $bulanIni ? ($pagu > 0 ? round($kum / $pagu * 100, 1) : 0) : null;
        }

        // 4. Komposisi status
        $statusCount = $spj()->toBase()
            ->selectRaw('status, COUNT(*) AS n')
            ->groupBy('status')->pluck('n', 'status');

        $status_chart = [
            'Draft'      => (int) ($statusCount[self::ST_DRAFT] ?? 0),
            'Diajukan'   => (int) ($statusCount[self::ST_DIAJUKAN] ?? 0),
            'Verifikasi' => (int) ($statusCount[self::ST_VERIFIKASI] ?? 0),
            'Final'      => (int) ($statusCount[self::ST_FINAL] ?? 0),
        ];
        $total_spj = array_sum($status_chart);

        // 5. SPJ terbaru
        $statusStr = fn ($s) => strtolower($s instanceof \BackedEnum ? (string) $s->value : (string) $s);

        $spj_terbaru = $spj()->latest('id')->take(6)->get()->map(fn ($s) => [
            'no'     => $s->nomor ?? '-',
            'uraian' => $s->uraian,
            'jumlah' => (float) $s->total,
            'status' => $statusStr($s->status),
            'tgl'    => $s->tanggal?->translatedFormat('j M Y'),
        ])->toArray();

        // 6. Antrian verifikasi (paling lama menunggu di atas)
        $antrian_total = $spj()->where(self::COL_STATUS, self::ST_DIAJUKAN)->count();
        $antrian = $spj()->where(self::COL_STATUS, self::ST_DIAJUKAN)
            ->oldest('updated_at')->take(5)->get()->map(fn ($s) => [
                'no'     => $s->nomor ?? '-',
                'uraian' => $s->uraian,
                'jumlah' => (float) $s->total,
                'kapan'  => $s->updated_at?->diffForHumans(),
            ])->toArray();

        // 7. Banner superadmin
        $tagihanMenunggu = $user->hasRole('superadmin')
            ? \App\Models\Tagihan::where('status', 'unpaid')->whereNotNull('bukti_transfer')->count()
            : 0;

        return view('dashboard', compact(
            'tahun', 'pagu', 'realisasi', 'proses', 'sisa',
            'persen_final', 'persen_proses', 'persen_sisa',
            'chart_bulanan', 'chart_kumulatif', 'status_chart', 'total_spj',
            'spj_terbaru', 'pagu_tipis', 'antrian', 'antrian_total', 'tagihanMenunggu'
        ));
    }

    private function superadmin(int $tahun, ?int $opdId = null): View
    {
        $daftarOpd   = DB::table('opd')->orderBy('nama')->get(['id', 'nama']);
        $opdTerpilih = $opdId ? $daftarOpd->firstWhere('id', $opdId) : null;
        if ($opdId && ! $opdTerpilih) {
            $opdId = null;   // id tidak valid, kembali ke semua OPD
        }

        // Serapan per OPD (DPA aktif)
        $perOpd = DB::table('anggaran_rekening as ar')
            ->join('dpa_versi as dv', 'dv.id', '=', 'ar.dpa_versi_id')
            ->join('opd as o', 'o.id', '=', 'dv.opd_id')
            ->where('dv.tahun', $tahun)->where('dv.aktif', true)
            ->when($opdId, fn ($q) => $q->where('dv.opd_id', $opdId))      // <-- BARU
            ->groupBy('o.id', 'o.nama')
            ->selectRaw('o.id, o.nama, SUM(ar.pagu) pagu, SUM(ar.realisasi_final) realisasi, SUM(ar.reserved) reserved')
            ->get()
            ->map(fn ($r) => [
                'nama'      => $r->nama,
                'pagu'      => (float) $r->pagu,
                'realisasi' => (float) $r->realisasi,
                'persen'    => $r->pagu > 0 ? round($r->realisasi / $r->pagu * 100, 1) : 0,
            ])
            ->sortByDesc('persen')->values();

        $pagu      = (float) $perOpd->sum('pagu');
        $realisasi = (float) $perOpd->sum('realisasi');
        $proses    = (float) DB::table('anggaran_rekening as ar')
            ->join('dpa_versi as dv', 'dv.id', '=', 'ar.dpa_versi_id')
            ->where('dv.tahun', $tahun)->where('dv.aktif', true)
            ->when($opdId, fn ($q) => $q->where('dv.opd_id', $opdId))      // <-- BARU
            ->sum('ar.reserved');
        $sisa          = $pagu - $realisasi - $proses;
        $persen_final  = $pagu > 0 ? round($realisasi / $pagu * 100, 1) : 0;
        $persen_proses = $pagu > 0 ? round($proses / $pagu * 100, 1) : 0;
        $persen_sisa   = $pagu > 0 ? round($sisa / $pagu * 100, 1) : 0;

        $total_opd   = DB::table('opd')->count();
        $opd_ber_dpa = $perOpd->count();

        // SPJ lintas OPD
        $spj = fn () => Spj::withoutGlobalScopes()->where('tahun', $tahun)
        ->when($opdId, fn ($q) => $q->where('opd_id', $opdId));  

        $perBulan = $spj()->toBase()->where('status', self::ST_FINAL)
            ->selectRaw('MONTH(tanggal) AS bulan, SUM(total) AS jumlah')
            ->groupBy('bulan')->pluck('jumlah', 'bulan');

        $chart_bulanan = $chart_kumulatif = [];
        $kum = 0;
        for ($m = 1; $m <= 12; $m++) {
            $nilai = (float) ($perBulan[$m] ?? 0);
            $kum += $nilai;
            $chart_bulanan[]   = $nilai;
            $chart_kumulatif[] = $m <= now()->month ? ($pagu > 0 ? round($kum / $pagu * 100, 1) : 0) : null;
        }

        $statusCount = $spj()->toBase()->selectRaw('status, COUNT(*) AS n')->groupBy('status')->pluck('n', 'status');
        $status_chart = [
            'Draft'      => (int) ($statusCount[self::ST_DRAFT] ?? 0),
            'Diajukan'   => (int) ($statusCount[self::ST_DIAJUKAN] ?? 0),
            'Verifikasi' => (int) ($statusCount[self::ST_VERIFIKASI] ?? 0),
            'Final'      => (int) ($statusCount[self::ST_FINAL] ?? 0),
        ];
        $total_spj = array_sum($status_chart);

        $statusStr = fn ($s) => strtolower($s instanceof \BackedEnum ? (string) $s->value : (string) $s);

        $spj_terbaru = $spj()->with('opd')->latest('id')->take(8)->get()->map(fn ($s) => [
            'no'     => $s->nomor ?? '-',
            'opd'    => $s->opd->nama ?? '-',
            'uraian' => $s->uraian,
            'jumlah' => (float) $s->total,
            'status' => $statusStr($s->status),
            'tgl'    => $s->tanggal?->translatedFormat('j M Y'),
        ])->toArray();

        $pagu_tipis = [];
            if ($opdId) {
                $dpaIds = DpaVersi::where('tahun', $tahun)->where('aktif', true)
                    ->where('opd_id', $opdId)->pluck('id');

                $pagu_tipis = AnggaranRekening::withoutGlobalScopes()->with('rekening')
                    ->whereIn('dpa_versi_id', $dpaIds)
                    ->where('pagu', '>', 0)
                    ->whereRaw('(pagu - realisasi_final - reserved) < (pagu * 0.5)')
                    ->orderByRaw('(pagu - realisasi_final - reserved) / pagu ASC')
                    ->take(6)->get()
                    ->map(function ($item) {
                        $sisa = $item->pagu - $item->realisasi_final - $item->reserved;
                        return [
                            'nama'   => $item->rekening->nama ?? 'Rekening',
                            'persen' => max(0, round($sisa / $item->pagu * 100)),
                            'sisa'   => $sisa,
                        ];
                    })->toArray();
            }

        // Tagihan
        $tagihanMenunggu   = \App\Models\Tagihan::where('status', 'unpaid')->whereNotNull('bukti_transfer')->count();
        $tagihanBelumBayar = \App\Models\Tagihan::where('status', 'unpaid')->whereNull('bukti_transfer')->count();
        $tagihanSelesai    = \App\Models\Tagihan::where('status', '!=', 'unpaid')->count();

        return view('dashboard-superadmin', compact(
            'tahun', 'pagu', 'realisasi', 'proses', 'sisa',
            'persen_final', 'persen_proses', 'persen_sisa',
            'perOpd', 'total_opd', 'opd_ber_dpa',
            'chart_bulanan', 'chart_kumulatif', 'status_chart', 'total_spj',
            'spj_terbaru', 'tagihanMenunggu', 'tagihanBelumBayar', 'tagihanSelesai',
            'daftarOpd', 'opdId', 'opdTerpilih', 'pagu_tipis'                // <-- BARU
        ));
    }

}