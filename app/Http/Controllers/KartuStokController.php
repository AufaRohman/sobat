<?php

namespace App\Http\Controllers;

use App\Models\Batch;
use App\Models\Gudang;
use App\Models\KartuStok;
use App\Models\Obat;
use Illuminate\Http\Request;

/** Kartu stok: riwayat pergerakan per obat & batch (proposal 3.2.4). */
class KartuStokController extends Controller
{
    public function index(Request $request)
    {
        $f = $request->validate([
            'id_obat' => ['nullable', 'integer'],
            'id_batch' => ['nullable', 'integer'],
            'id_gudang' => ['nullable', 'integer'],
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
        ]);

        // Staf gudang & petugas depo terikat ke satu gudang: filter gudang dikunci ke gudangnya.
        $gudangSendiri = $request->user()->id_gudang;
        if ($gudangSendiri) {
            $f['id_gudang'] = $gudangSendiri;
        }

        $riwayat = KartuStok::with(['batch.obat', 'lokasi.gudang', 'pengguna'])
            ->when($f['id_obat'] ?? null, fn ($q, $v) => $q->whereHas('batch', fn ($b) => $b->where('id_obat', $v)))
            ->when($f['id_batch'] ?? null, fn ($q, $v) => $q->where('id_batch', $v))
            ->when($f['id_gudang'] ?? null, fn ($q, $v) => $q->whereHas('lokasi', fn ($l) => $l->where('id_gudang', $v)))
            ->when($f['dari'] ?? null, fn ($q, $v) => $q->where('created_at', '>=', $v.' 00:00:00'))
            ->when($f['sampai'] ?? null, fn ($q, $v) => $q->where('created_at', '<=', $v.' 23:59:59'))
            ->orderByDesc('created_at')->orderByDesc('id_kartu')
            ->paginate(25)->withQueryString();

        return view('kartu-stok.index', [
            'riwayat' => $riwayat,
            'f' => $f,
            'gudangSendiri' => $gudangSendiri,
            'obat' => Obat::orderBy('nama_obat')->pluck('nama_obat', 'id_obat'),
            'gudang' => Gudang::orderBy('id_gudang')->pluck('nama_gudang', 'id_gudang'),
            'batch' => empty($f['id_obat']) ? collect() : Batch::where('id_obat', $f['id_obat'])->orderBy('tgl_kedaluwarsa')->pluck('no_batch', 'id_batch'),
        ]);
    }
}
