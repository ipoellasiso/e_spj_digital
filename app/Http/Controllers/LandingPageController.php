<?php

namespace App\Http\Controllers;

use App\Models\Paket;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class LandingPageController extends Controller
{
    /**
     * [kata kunci nama file (huruf kecil), judul slide, deskripsi].
     * Urutan array = urutan tampil. File yang tidak cocok ditaruh di akhir.
     */
    private const SLIDE = [
        ['login',      'Login Aman Berbasis Peran', 'Akses dibedakan untuk superadmin, admin OPD, bendahara, dan verifikator.'],
        ['dashboard',  'Dashboard Realisasi Real-time', 'Pagu, realisasi, SPJ dalam proses, dan sisa anggaran terpantau dalam satu layar.'],
        ['import',     'Import DPA Sekali Klik', 'Unggah Excel DPA, sistem memetakan program, kegiatan, sub kegiatan, hingga rekening belanja.'],
        ['sisa_pagu',  'Kontrol Sisa Pagu per Rekening', 'Setiap rekening menampilkan pagu, realisasi, dan sisa sehingga tidak ada belanja melebihi pagu.'],
        ['form',       'Input SPJ Terpandu', 'Pilih jenis, kategori belanja, rekening, penyedia, dan pejabat dengan validasi otomatis.'],
        ['list',       'Daftar SPJ Terstruktur', 'Cari, filter status, dan telusuri seluruh SPJ OPD dengan cepat.'],
        ['view',       'Detail SPJ Lengkap', 'Rincian item, dokumen, dan riwayat persetujuan dalam satu halaman.'],
        ['rekapan',    'Rekap SPJ Siap Laporan', 'Rekapitulasi SPJ per periode untuk kebutuhan pelaporan dan pemeriksaan.'],
        ['realisasi',  'Review Realisasi Anggaran', 'Telusuri realisasi dari kegiatan, sub kegiatan, sampai rekening belanja.'],
        ['sumber',     'Pengelolaan Sumber Dana', 'Catat dan kendalikan SPJ berdasarkan sumber dana yang digunakan.'],
        ['nota',       'Cetak Nota Pesanan Otomatis', 'Dokumen terisi dari data SPJ, tinggal cetak.'],
        ['pengadaan',  'Berita Acara Pengadaan Barang', 'Format baku, nomor dan pejabat terisi otomatis.'],
        ['pemeriksa',  'Berita Acara Pemeriksaan Barang', 'Dokumen pemeriksaan barang siap cetak tanpa ketik ulang.'],
        ['penerimaan', 'Berita Acara Penerimaan Barang', 'Penerimaan barang tercatat rapi dan konsisten.'],
        ['penyerahan', 'Berita Acara Penyerahan Barang (BAST)', 'Serah terima barang terdokumentasi lengkap.'],
        ['kwitansi',   'Cetak Kwitansi Otomatis', 'Kwitansi lengkap dengan terbilang dan pejabat penandatangan.'],
    ];

    public function index()
    {
        return view('landing', [
            'slides' => $this->ambilSlide(),
            'pakets' => Paket::orderBy('harga_bulanan')->get(),
        ]);
    }

    private function ambilSlide(): array
    {
        $dir = public_path('storage/iklan');
        if (! File::isDirectory($dir)) {
            return [];
        }

        $slides = [];
        foreach (File::files($dir) as $file) {
            if (! in_array(strtolower($file->getExtension()), ['png', 'jpg', 'jpeg', 'webp'])) {
                continue;
            }

            // "sumber dana.png.png" -> "sumber dana"
            $nama = Str::of($file->getFilenameWithoutExtension())->lower()
                ->replaceMatches('/\.(png|jpe?g|webp)$/', '')->trim()->toString();

            $urut = 999; $judul = Str::title($nama); $desk = '';
            foreach (self::SLIDE as $i => [$kunci, $j, $d]) {
                if (str_contains($nama, $kunci)) {
                    $urut = $i; $judul = $j; $desk = $d;
                    break;
                }
            }

            $slides[] = [
                'url'       => asset('storage/iklan/' . rawurlencode($file->getFilename())) . '?v=' . $file->getMTime(),
                'judul'     => $judul,
                'deskripsi' => $desk,
                'urut'      => $urut,
            ];
        }

        usort($slides, fn ($a, $b) => $a['urut'] <=> $b['urut']);

        return $slides;
    }
}