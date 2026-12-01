<?php

namespace App\Http\Controllers;

use App\Models\Obat;
use App\Models\StokLokasi;
use Illuminate\Http\Request;

/** Monitoring stok & kedaluwarsa (3.2.4). */
class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $pengguna = $request->user();
        $idGudang = $pengguna->id_gudang; // staf gudang & petugas depo hanya melihat gudangnya

        $stok = StokLokasi::query()
            ->with(['batch.obat', 'lokasi.gudang'])
            ->where('jumlah', '>', 0)
            ->when($idGudang, fn ($q) => $q->whereHas('lokasi', fn ($l) => $l->where('id_gudang', $idGudang)))
            ->get()
            ->sortBy(fn ($s) => $s->batch->tgl_kedaluwarsa)
            ->values();

        $ringkasan = $stok->countBy(fn ($s) => $s->batch->statusKedaluwarsa());
        $totalBatch = $stok->count();

        // Nilai persediaan = jumlah × harga beli (3.2.4); hanya untuk peran yang boleh melihat laporan nilai.
        $nilai = $pengguna->bolehAkses('lihat_laporan_nilai')
            ? $stok->sum(fn ($s) => $s->jumlah * (float) $s->batch->harga_beli)
            : null;

        // Perlu tindakan: obat di bawah stok minimum (di cakupan gudang pengguna) + batch kritis.
        $stokPerObat = $stok->groupBy(fn ($s) => $s->batch->id_obat)->map->sum('jumlah');
        // Stok minimum diatur per obat (K4). Di depo, hanya obat yang pernah disimpan di depo itu
        // yang dinilai; kalau tidak, semua obat yang tidak dijual depo ikut muncul sebagai "0".
        $obatDepo = $idGudang && $pengguna->gudang?->jenis === 'depo'
            ? StokLokasi::whereHas('lokasi', fn ($l) => $l->where('id_gudang', $idGudang))
                ->join('batch', 'batch.id_batch', '=', 'stok_lokasi.id_batch')->distinct()->pluck('batch.id_obat')
            : null;

        $dibawahMinimum = Obat::where('stok_minimum', '>', 0)
            ->when($obatDepo, fn ($q) => $q->whereIn('id_obat', $obatDepo))
            ->orderBy('nama_obat')->get()
            ->map(fn ($o) => ['obat' => $o, 'stok' => (int) ($stokPerObat[$o->id_obat] ?? 0)])
            ->filter(fn ($x) => $x['stok'] < $x['obat']->stok_minimum)
            ->sortBy(fn ($x) => $x['stok'] / $x['obat']->stok_minimum)
            ->values();

        $kritis = $stok->filter(fn ($s) => in_array($s->batch->statusKedaluwarsa(), ['terkunci', 'merah'], true))->take(6);

        return view('dashboard', [
            'pengguna' => $pengguna,
            'stok' => $stok,
            'ringkasan' => $ringkasan,
            'totalBatch' => $totalBatch,
            'totalUnit' => $stok->sum('jumlah'),
            'jumlahObat' => $stokPerObat->count(),
            'nilai' => $nilai,
            'dibawahMinimum' => $dibawahMinimum,
            'kritis' => $kritis,
        ]);
    }
}
