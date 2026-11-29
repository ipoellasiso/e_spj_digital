<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use App\Models\AuditLog; // Pastikan model ini sudah dibuat

class LoginController extends Controller
{
    public function form(): View
    {
        return view('auth.login');
    }

    /** Masuk dengan email atau NIP. Akun dengan aktif = false ditolak. */
    public function masuk(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'login' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'login.required' => 'Isi email atau NIP.',
            'password.required' => 'Isi kata sandi.',
        ]);

        $adalahEmail = filter_var($data['login'], FILTER_VALIDATE_EMAIL) !== false;
        $kolom = $adalahEmail ? 'email' : 'nip';
        // NIP disimpan tanpa spasi; pengguna boleh mengetik dengan spasi ("19841120 201407 2 003").
        $login = $adalahEmail ? $data['login'] : preg_replace('/\s+/', '', $data['login']);

        $berhasil = Auth::attempt(
            [$kolom => $login, 'password' => $data['password'], 'aktif' => true],
            $request->boolean('ingat')
        );

        if (! $berhasil) {
            // ==========================================
            // 1. CATAT LOGIN GAGAL
            // ==========================================
            AuditLog::catat('login_failed', "Percobaan login gagal menggunakan identitas: {$login}");

            // ==========================================
            // 2. DETEKSI BRUTE FORCE (Percobaan Gagal Berulang)
            // ==========================================
            $ip = $request->ip();
            $gagalTerakhir = AuditLog::where('aksi', 'login_failed')
                ->where('ip_address', $ip)
                ->where('created_at', '>=', now()->subMinutes(5)) // Cek dalam 5 menit terakhir
                ->count();

            // Jika gagal 5 kali dalam 5 menit dari IP yang sama, tandai sebagai mencurigakan
            if ($gagalTerakhir >= 5) {
                // Opsional: Kirim email/telegram ke Superadmin di sini
                // Untuk saat ini, kita catat log khusus dengan tingkat bahaya tinggi
                AuditLog::catat('security_alert', "Terdeteksi 5+ percobaan login gagal dari IP {$ip}. Indikasi Brute Force.");
            }

            throw ValidationException::withMessages([
                'login' => 'Email atau NIP dan kata sandi tidak cocok, atau akun tidak aktif.',
            ]);
        }

        $request->session()->regenerate();

        // ==========================================
        // 3. CATAT LOGIN SUKSES
        // ==========================================
        AuditLog::catat('login_success', "Berhasil masuk ke sistem");

        return redirect()->intended(route('dashboard'));
    }

    public function keluar(Request $request): RedirectResponse
    {
        // ==========================================
        // 4. CATAT LOGOUT
        // ==========================================
        AuditLog::catat('logout', "Keluar dari sistem");

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}