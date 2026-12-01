<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Batch;
use App\Models\DetailPermintaan;
use App\Models\LogIntegrasi;
use App\Models\Pengambilan;
use App\Models\Pengguna;
use App\Models\Permintaan;
use App\Models\StokLokasi;
use Illuminate\Support\Facades\DB;

/**
 * Pengeluaran obat dengan verifikasi FEFO (proposal 3.2.2, Gambar 3.3).
 *
 * Hasil scan:
 *  - ACC   → stok berkurang, harga dicatat sesuai penjamin, kartu stok + audit trail tercatat.
 *  - GAGAL → tidak ada perubahan stok; percobaan dicatat di audit trail (aksi "scan_gagal"),
 *            dipakai untuk menghitung tingkat kepatuhan FEFO (keputusan A6).
 */
class ObatKeluarService
{
    public function __construct(
        private FefoEngine $fefo,
        private StokService $stok,
        private PembacaBarcode $pembaca,
    ) {}

    public function sisa(DetailPermintaan $detail): int
    {
        return $detail->jumlah_diminta - (int) $detail->pengambilan()->sum('jumlah');
    }

    /** Petunjuk pengambilan untuk semua item yang belum terpenuhi. */
    public function petunjuk(Permintaan $permintaan): array
    {
        return $permintaan->detail->mapWithKeys(fn ($d) => [$d->id_detail => [
            'sisa' => $sisa = $this->sisa($d),
            ...$sisa > 0 ? $this->fefo->rekomendasi($d->id_obat, $permintaan->id_gudang, $sisa) : ['petunjuk' => [], 'kurang' => 0],
        ]])->all();
    }

    /** @return array{status: 'acc'|'gagal', pesan: string, alasan?: string, petunjuk?: array, id_batch?: int, jumlah?: int, lokasi?: string, obat?: string} */
    public function scan(Permintaan $permintaan, string $kode): array
    {
        $hasil = $this->pembaca->cocokkan($kode);
        $batch = $hasil['batch'];

        if (! $batch) {
            return $this->gagal($permintaan, null, $hasil['obat'] && ! $hasil['no_batch']
                ? 'Barcode ini tidak memuat nomor batch. Pindai label batch SOBAT atau barcode 2D kemasan.'
                : ($hasil['pesan'] ?? 'Batch tidak terdaftar.'));
        }

        $detail = $permintaan->detail->first(fn ($d) => $d->id_obat === $batch->id_obat && $this->sisa($d) > 0);
        if (! $detail) {
            return $this->gagal($permintaan, $batch, "{$batch->obat->nama_obat} tidak ada di permintaan ini atau sudah terpenuhi.");
        }

        $sisa = $this->sisa($detail);
        $verifikasi = $this->fefo->verifikasiScan($batch->id_obat, $permintaan->id_gudang, $batch->id_batch, $sisa);
        if ($verifikasi['status'] === 'gagal') {
            return $this->gagal($permintaan, $batch, $verifikasi['alasan'], $verifikasi['petunjuk']);
        }

        // Jumlah yang diambil dari batch ini dibatasi rencana petunjuk (K3): batch lain di petunjuk
        // tetap harus diambil sesuai urutan, walau batch ini cukup besar.
        $rencana = collect($verifikasi['petunjuk'])->where('id_batch', $batch->id_batch);
        if ($rencana->isEmpty()) {
            // Batch setara (kedaluwarsa & tanggal masuk sama) menggantikan jatah batch petunjuk yang setara.
            $setara = collect($verifikasi['petunjuk'])->first(fn ($p) => $p['tgl_kedaluwarsa'] === $batch->tgl_kedaluwarsa->toDateString());
            $jatah = $setara['ambil'] ?? $sisa;
            $rencana = $this->fefo->antrean($batch->id_obat, $permintaan->id_gudang)->where('id_batch', $batch->id_batch)
                ->map(function ($s) use (&$jatah) {
                    $ambil = min($jatah, $s->jumlah);
                    $jatah -= $ambil;

                    return ['id_stok' => $s->id_stok, 'ambil' => $ambil];
                })->filter(fn ($x) => $x['ambil'] > 0);
        }

        $jumlah = $this->ambil($permintaan, $detail, $batch, $rencana->all(), 'acc');
        $lokasi = StokLokasi::with('lokasi')->find($rencana->first()['id_stok'])->lokasi->label();

        return ['status' => 'acc', 'pesan' => 'ACC', 'id_batch' => $batch->id_batch, 'jumlah' => $jumlah,
            'lokasi' => $lokasi, 'obat' => $batch->obat->nama_obat, 'no_batch' => $batch->no_batch];
    }

    /**
     * Pengecualian FEFO (3.2.2 paragraf akhir, K1): batch rekomendasi tidak bisa diambil (rusak/tidak ditemukan),
     * petugas memakai batch lain dengan persetujuan Kepala IF + alasan.
     */
    public function override(Permintaan $permintaan, Batch $batch, Pengguna $penyetuju, string $alasan): array
    {
        $detail = $permintaan->detail->first(fn ($d) => $d->id_obat === $batch->id_obat && $this->sisa($d) > 0);
        if (! $detail) {
            return ['status' => 'gagal', 'pesan' => 'Obat batch ini tidak ada di permintaan atau sudah terpenuhi.'];
        }
        // Pengecualian tidak berlaku untuk obat kedaluwarsa/karantina: tetap terkunci.
        if ($batch->sisaHari() <= 0 || $batch->status !== 'aktif') {
            return ['status' => 'gagal', 'pesan' => 'Batch kedaluwarsa atau dikarantina tidak bisa dikeluarkan, termasuk dengan pengecualian.'];
        }

        $sisa = $this->sisa($detail);
        $dilewati = $this->fefo->rekomendasi($batch->id_obat, $permintaan->id_gudang, $sisa)['petunjuk'][0] ?? null;
        $jatah = $sisa;
        $rencana = $this->fefo->antrean($batch->id_obat, $permintaan->id_gudang)->where('id_batch', $batch->id_batch)
            ->map(function ($s) use (&$jatah) {
                $ambil = min($jatah, $s->jumlah);
                $jatah -= $ambil;

                return ['id_stok' => $s->id_stok, 'ambil' => $ambil];
            })->filter(fn ($x) => $x['ambil'] > 0);

        if ($rencana->isEmpty()) {
            return ['status' => 'gagal', 'pesan' => 'Batch ini tidak punya stok di gudang Anda.'];
        }

        $jumlah = $this->ambil($permintaan, $detail, $batch, $rencana->all(), 'override', $penyetuju, $alasan);

        // Batch yang dilewati ditandai untuk diperiksa saat stock opname.
        AuditLog::catat('override_fefo', 'pengambilan', null, [
            'id_permintaan' => $permintaan->id_permintaan,
            'batch_dipakai' => $batch->no_batch,
            'batch_dilewati' => $dilewati['no_batch'] ?? null,
            'id_batch_dilewati' => $dilewati['id_batch'] ?? null,
            'lokasi_dilewati' => $dilewati['lokasi'] ?? null,
            'id_gudang' => $permintaan->id_gudang,
            'penyetuju' => $penyetuju->username,
            'alasan' => $alasan,
        ]);

        return ['status' => 'acc', 'pesan' => 'Pengecualian disetujui', 'jumlah' => $jumlah, 'obat' => $batch->obat->nama_obat, 'no_batch' => $batch->no_batch];
    }

    /** @param  array<int, array{id_stok:int, ambil:int}>  $rencana */
    private function ambil(Permintaan $permintaan, DetailPermintaan $detail, Batch $batch, array $rencana, string $hasil, ?Pengguna $penyetuju = null, ?string $alasan = null): int
    {
        return DB::transaction(function () use ($permintaan, $detail, $batch, $rencana, $hasil, $penyetuju, $alasan) {
            // Harga sesuai jenis penjamin pasien, dibekukan pada saat transaksi (3.3).
            $harga = $batch->obat->hargaBerlaku($permintaan->id_penjamin)?->harga_jual ?? 0;
            $total = 0;

            foreach ($rencana as $r) {
                $stok = StokLokasi::with('lokasi')->find($r['id_stok']);
                $this->stok->kurangi($batch, $stok->lokasi, $r['ambil'], 'keluar', "Resep #{$permintaan->id_permintaan} · {$permintaan->no_rm}");
                Pengambilan::create([
                    'id_detail' => $detail->id_detail, 'id_batch' => $batch->id_batch, 'jumlah' => $r['ambil'],
                    'harga_satuan' => $harga, 'hasil_scan' => $hasil,
                    'id_penyetuju' => $penyetuju?->id_pengguna, 'alasan_override' => $alasan,
                ]);
                $total += $r['ambil'];
            }

            $permintaan->load('detail');
            $selesai = $permintaan->detail->every(fn ($d) => $this->sisa($d) <= 0);
            $permintaan->update(['status' => $selesai ? 'selesai' : 'diproses']);

            // Status dikirim kembali ke SIMRS (3.5); SIMRS disimulasikan, pertukaran dicatat di log integrasi (K6).
            if ($selesai && $permintaan->sumber === 'simrs') {
                LogIntegrasi::create(['waktu' => now(), 'arah' => 'keluar', 'status' => 'berhasil', 'id_permintaan' => $permintaan->id_permintaan,
                    'payload' => ['no_rm' => $permintaan->no_rm, 'status' => 'selesai']]);
            }

            return $total;
        });
    }

    private function gagal(Permintaan $permintaan, ?Batch $batch, string $alasan, ?array $petunjuk = null): array
    {
        AuditLog::catat('scan_gagal', 'pengambilan', null, [
            'id_permintaan' => $permintaan->id_permintaan,
            'id_gudang' => $permintaan->id_gudang,
            'batch_dipindai' => $batch?->no_batch,
            'id_batch' => $batch?->id_batch,
            'alasan' => $alasan,
            'seharusnya' => $petunjuk[0]['no_batch'] ?? null,
        ]);

        return ['status' => 'gagal', 'pesan' => 'SCAN GAGAL', 'alasan' => $alasan, 'petunjuk' => $petunjuk ?? [], 'id_batch' => $batch?->id_batch];
    }
}
