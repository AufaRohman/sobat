<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Pengguna;
use Illuminate\Http\Request;

/** Audit trail (proposal 3.4). Hanya baca: tidak ada aksi ubah/hapus di halaman ini. */
class AuditController extends Controller
{
    public function index(Request $request)
    {
        $f = $request->validate([
            'aksi' => ['nullable', 'string', 'max:50'],
            'id_pengguna' => ['nullable', 'integer'],
            'tabel' => ['nullable', 'string', 'max:50'],
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
        ]);

        $log = AuditLog::with('pengguna')
            ->when($f['aksi'] ?? null, fn ($q, $v) => $q->where('aksi', $v))
            ->when($f['id_pengguna'] ?? null, fn ($q, $v) => $q->where('id_pengguna', $v))
            ->when($f['tabel'] ?? null, fn ($q, $v) => $q->where('tabel', $v))
            ->when($f['dari'] ?? null, fn ($q, $v) => $q->where('waktu', '>=', $v.' 00:00:00'))
            ->when($f['sampai'] ?? null, fn ($q, $v) => $q->where('waktu', '<=', $v.' 23:59:59'))
            ->orderByDesc('waktu')->orderByDesc('id_log')
            ->paginate(25)->withQueryString();

        $daftar = fn ($kolom) => AuditLog::whereNotNull($kolom)->distinct()->orderBy($kolom)->pluck($kolom, $kolom);

        return view('audit.index', [
            'log' => $log,
            'f' => $f,
            'aksi' => $daftar('aksi'),
            'tabel' => $daftar('tabel'),
            'pengguna' => Pengguna::orderBy('nama_lengkap')->get()->mapWithKeys(fn ($p) => [$p->id_pengguna => "$p->nama_lengkap ($p->username)"]),
        ]);
    }
}
