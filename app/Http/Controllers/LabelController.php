<?php

namespace App\Http\Controllers;

use App\Models\Batch;
use App\Models\Gudang;
use Illuminate\Http\Request;

/** Cetak label batch untuk semua stok yang ada di satu gudang (mis. stok lama sebelum SOBAT dipakai). */
class LabelController extends Controller
{
    public function stok(Request $request)
    {
        $idGudang = $request->user()->id_gudang ?? (int) $request->query('gudang', Gudang::where('jenis', 'utama')->value('id_gudang'));
        $gudang = Gudang::findOrFail($idGudang);

        $batch = Batch::with('obat')
            ->whereHas('stokLokasi', fn ($q) => $q->where('jumlah', '>', 0)->whereHas('lokasi', fn ($l) => $l->where('id_gudang', $idGudang)))
            ->get()
            ->sortBy(fn ($b) => [$b->obat->nama_obat, $b->tgl_kedaluwarsa])
            ->values();

        return view('label.batch', ['batch' => $batch, 'judul' => 'Stok '.$gudang->nama_gudang]);
    }
}
