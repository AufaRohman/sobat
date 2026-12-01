<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function form()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        // Hanya percobaan GAGAL yang dihitung: maks. 5 kali per menit per username + IP.
        $kunci = Str::lower($data['username']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($kunci, 5)) {
            throw ValidationException::withMessages([
                'username' => 'Terlalu banyak percobaan gagal. Coba lagi dalam '.RateLimiter::availableIn($kunci).' detik.',
            ]);
        }

        if (! Auth::attempt(['username' => $data['username'], 'password' => $data['password'], 'is_aktif' => true])) {
            RateLimiter::hit($kunci, 60);
            AuditLog::catat('login_gagal', 'pengguna', null, ['username' => $data['username']]);
            throw ValidationException::withMessages(['username' => 'Username atau kata sandi salah.']);
        }

        RateLimiter::clear($kunci);
        $request->session()->regenerate();
        AuditLog::catat('login', 'pengguna');

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request)
    {
        AuditLog::catat('logout', 'pengguna');
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
