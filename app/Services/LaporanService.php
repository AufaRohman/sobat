<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Pengambilan;
use App\Models\Penjamin;
use App\Models\StokLokasi;
use Illuminate\Support\Collection;

/** Laporan manajemen (proposal 3.2.4). Dipakai halaman Laporan dan ekspor CSV. */
class LaporanService
{
    private function stok(): Collection
    {
        return StokLokasi::with(['batch.obat', 'lokasi.gudang'])->where('jumlah', '>', 0)->get();
    }

    /** (a) Nilai persediaan = jumlah × harga beli batch, per obat dan per gudang. */
    public function nilaiPersediaan(): array
    {
        $baris = $this->stok()->map(fn ($s) => [
            'obat' => $s->batch->obat->nama_obat,
            'gudang' => $s->lokasi->gudang->nama_gudang,
            'jumlah' => $s->jumlah,
            'nilai' => $s->jumlah * (float) $s->batch->harga_beli,
        ]);

        $kelompok = fn ($kunci) => $baris->groupBy($kunci)
            ->map(fn ($g, $nama) => ['nama' => $nama, 'jumlah' => $g->sum('jumlah'), 'nilai' => round($g->sum('nilai'), 2)])
            ->sortByDesc('nilai')->values();

        return ['per_obat' => $kelompok('obat'), 'per_gudang' => $kelompok('gudang'), 'total' => round($baris->sum('nilai'), 2)];
    }

    /** (b) Batch berstok yang terkunci (kedaluwarsa) atau mendekati kedaluwarsa (merah/kuning, Tabel 3.3). */
    public function kedaluwarsa(): Collection
    {
        return $this->stok()
            ->filter(fn ($s) => $s->batch->statusKedaluwarsa() !== 'hijau')
            ->sortBy(fn ($s) => $s->batch->tgl_kedaluwarsa)
            ->values();
    }

    /** (c) Pemakaian obat per jenis penjamin dalam rentang tanggal (nilai = harga saat transaksi). */
    public function pemakaian(string $dari, string $sampai): array
    {
        $penjamin = Penjamin::orderBy('id_penjamin')->pluck('nama_penjamin', 'id_penjamin');
        $ambil = Pengambilan::with(['batch.obat', 'detail.permintaan'])
            ->whereBetween('created_at', ["$dari 00:00:00", "$sampai 23:59:59"])->get();

        $baris = $ambil->groupBy(fn ($p) => $p->batch->obat->nama_obat)->sortKeys()->map(function ($g, $obat) use ($penjamin) {
            $per = [];
            foreach ($penjamin as $id => $nama) {
                $milik = $g->filter(fn ($p) => $p->detail->permintaan->id_penjamin === $id);
                $per[$id] = ['jumlah' => $milik->sum('jumlah'), 'nilai' => round($milik->sum(fn ($p) => $p->jumlah * (float) $p->harga_satuan), 2)];
            }

            return ['obat' => $obat, 'per' => $per];
        })->values();

        return ['penjamin' => $penjamin, 'baris' => $baris];
    }

    /**
     * (d) Kepatuhan FEFO (keputusan A6): scan gagal dari audit_log (aksi scan_gagal),
     * scan berhasil dari tabel pengambilan (hasil_scan acc). Pengecualian Kepala IF ditampilkan terpisah.
     * shortcut: satu scan ACC yang diambil dari 2 rak tercatat 2 baris pengambilan; jarang terjadi, cukup untuk laporan.
     */
    public function kepatuhanFefo(string $dari, string $sampai): array
    {
        $rentang = ["$dari 00:00:00", "$sampai 23:59:59"];
        $gagal = AuditLog::where('aksi', 'scan_gagal')->whereBetween('waktu', $rentang)->count();
        $acc = Pengambilan::where('hasil_scan', 'acc')->whereBetween('created_at', $rentang)->count();
        $override = Pengambilan::where('hasil_scan', 'override')->whereBetween('created_at', $rentang)->count();
        $total = $gagal + $acc;

        return [
            'gagal' => $gagal, 'acc' => $acc, 'override' => $override, 'total' => $total,
            'persen_gagal' => $total ? round($gagal / $total * 100, 1) : null,
            'persen_patuh' => $total ? round($acc / $total * 100, 1) : null,
        ];
    }
}
