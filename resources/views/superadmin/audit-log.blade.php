@extends('layouts.app')

@section('title', 'Audit Log & Keamanan')
@section('nav', 'audit-log')

@push('styles')
<link href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">
<style>
    .alert-mencurigakan {
        background: #fef2f2;
        border: 1px solid #fecaca;
        border-left: 5px solid #ef4444;
        color: #991b1b;
        padding: 1rem;
        border-radius: 8px;
        margin-bottom: 1.5rem;
        animation: pulse-danger 2s infinite;
    }
    @keyframes pulse-danger {
        0% { box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.2); }
        70% { box-shadow: 0 0 0 10px rgba(239, 68, 68, 0); }
        100% { box-shadow: 0 0 0 0 rgba(239, 68, 68, 0); }
    }
    /* Styling tabel agar rapi */
    #tabel-log td { vertical-align: middle; font-size: 0.85rem; }
</style>
@endpush

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-end mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1" style="color:var(--hutan)">Audit Log & Deteksi Anomali</h1>
            <p class="text-secondary mb-0">Pantau semua aktivitas pengguna dan deteksi potensi akses yang mencurigakan.</p>
        </div>
    </div>

    {{-- Peringatan IP Mencurigakan --}}
    @if($ipMencurigakan->isNotEmpty())
        <div class="alert-mencurigakan">
            <h6 class="fw-bold mb-2"><i class="bi bi-shield-exclamation me-2"></i>Perhatian! Terdeteksi Aktivitas Mencurigakan</h6>
            <p class="mb-1">Ada beberapa IP Address yang gagal login berulang kali hari ini (indikasi Brute Force):</p>
            <ul class="mb-0">
                @foreach($ipMencurigakan as $ip)
                    <li><code>{{ $ip }}</code> - <a href="?ip={{ $ip }}" class="text-danger fw-bold">Lihat jejak IP ini</a></li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card-tabel shadow-sm border-0">
        <div class="p-0">
            <table id="tabel-log" class="table tabel-modern w-100" style="width:100%">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Pengguna</th>
                        <th>IP Address</th>
                        <th>Aksi</th>
                        <th>Deskripsi</th>
                        <th>Perangkat (User Agent)</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
<script>
    var DT_BAHASA = {
        search: 'Cari:', lengthMenu: 'Tampilkan _MENU_ data', processing: 'Memuat data...',
        info: 'Menampilkan _START_ sampai _END_ dari _TOTAL_ data', infoEmpty: 'Tidak ada data',
        infoFiltered: '(disaring dari _MAX_ data)', zeroRecords: 'Data tidak ditemukan', emptyTable: 'Belum ada data',
        paginate: { first: 'Pertama', last: 'Terakhir', next: 'Berikutnya', previous: 'Sebelumnya' }
    };

    $('#tabel-log').DataTable({
        processing: true,
        serverSide: true,
        language: DT_BAHASA,
        ajax: {
            url: "{{ route('superadmin.audit-log.data') }}",
            data: function (d) {
                d.ip = new URLSearchParams(window.location.search).get('ip'); // Ambil filter IP dari URL
            }
        },
        order: [[0, 'desc']],
        columns: [
            { data: 'created_at', className: 'text-nowrap' },
            { data: 'user_name' },
            { data: 'ip_address' },
            { data: 'aksi' },
            { data: 'deskripsi' },
            { data: 'device', className: 'text-secondary fst-italic' }
        ],
        dom: '<"tabel-toolbar d-flex justify-content-between align-items-center p-3"lf>t<"tabel-footer d-flex justify-content-between align-items-center p-3"ip>'
    });
</script>
@endpush