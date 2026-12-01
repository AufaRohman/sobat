<?php

namespace App\Http\Middleware;

use App\Models\AuditLog;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Modul Governance: setiap permintaan diperiksa hak aksesnya (Tabel 3.5).
 * Pemakaian di route: ->middleware('akses:kelola_pengguna')
 * Beberapa fitur (cukup salah satu): ->middleware('akses:ajukan_mutasi,setujui_mutasi')
 * Percobaan akses yang ditolak dicatat di audit trail (skenario uji no. 7).
 */
class CekHakAkses
{
    public function handle(Request $request, Closure $next, string ...$fitur): Response
    {
        $pengguna = $request->user();

        if (! $pengguna || ! collect($fitur)->contains(fn ($f) => $pengguna->bolehAkses($f))) {
            AuditLog::catat('akses_ditolak', null, null, [
                'fitur' => implode(',', $fitur),
                'url' => $request->path(),
            ]);
            abort(403, 'Anda tidak memiliki hak akses ke fitur ini.');
        }

        return $next($request);
    }
}
