<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class SuperadminAuditLogController extends Controller
{
    public function index()
    {
        // Mendeteksi IP yang punya banyak login gagal hari ini
        $ipMencurigakan = AuditLog::where('aksi', 'login_failed')
            ->whereDate('created_at', today())
            ->groupBy('ip_address')
            ->havingRaw('COUNT(*) >= 3')
            ->pluck('ip_address');

        return view('superadmin.audit-log', compact('ipMencurigakan'));
    }

    public function data(Request $request)
    {
        $query = AuditLog::with('user:id,name,email')->latest();

        // Filter jika ada request
        if ($request->filled('ip')) {
            $query->where('ip_address', $request->ip);
        }

        return DataTables::eloquent($query)
            ->editColumn('created_at', fn($l) => $l->created_at->format('d/m/Y H:i:s'))
            ->editColumn('aksi', function($l) {
                // Beri warna badge sesuai jenis aksi
                $color = str_contains($l->aksi, 'failed') || str_contains($l->aksi, 'delete') ? 'danger' : 'success';
                return '<span class="badge bg-'.$color.'">'.strtoupper($l->aksi).'</span>';
            })
            ->addColumn('user_name', fn($l) => $l->user ? $l->user->name : '<span class="text-muted">Tidak dikenal</span>')
            ->addColumn('device', fn($l) => \Str::limit($l->user_agent, 40)) // Potong teks device
            ->rawColumns(['aksi', 'user_name'])
            ->toJson();
    }
}