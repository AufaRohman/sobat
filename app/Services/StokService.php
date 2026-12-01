<?php

namespace App\Services;

use App\Models\Batch;
use App\Models\KartuStok;
use App\Models\LokasiRak;
use App\Models\StokLokasi;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Satu-satunya pintu untuk mengubah stok (proposal 2.4: transaksi ACID).
 *
 * Setiap perubahan memperbarui stok_lokasi + menulis kartu_stok (+ audit_log otomatis
 * lewat trait Diaudit). Dipanggil di dalam DB::transaction() oleh modul pemanggil,
 * sehingga kalau satu langkah gagal, semua perubahan dibatalkan.
 */
class StokService
{
    public function tambah(Batch $batch, LokasiRak $lokasi, int $jumlah, string $jenis, ?string $keterangan = null): StokLokasi
    {
        if ($jumlah <= 0) {
            throw new RuntimeException('Jumlah harus lebih dari nol.');
        }

        return DB::transaction(function () use ($batch, $lokasi, $jumlah, $jenis, $keterangan) {
            $stok = StokLokasi::where('id_batch', $batch->id_batch)
                ->where('id_lokasi', $lokasi->id_lokasi)
                ->lockForUpdate()
                ->first()
                ?? new StokLokasi(['id_batch' => $batch->id_batch, 'id_lokasi' => $lokasi->id_lokasi, 'jumlah' => 0]);

            $stok->jumlah += $jumlah;
            $stok->save();

            $this->catatKartu($stok, $jenis, $jumlah, $keterangan);

            return $stok;
        });
    }

    public function kurangi(Batch $batch, LokasiRak $lokasi, int $jumlah, string $jenis, ?string $keterangan = null): StokLokasi
    {
        if ($jumlah <= 0) {
            throw new RuntimeException('Jumlah harus lebih dari nol.');
        }

        return DB::transaction(function () use ($batch, $lokasi, $jumlah, $jenis, $keterangan) {
            $stok = StokLokasi::where('id_batch', $batch->id_batch)
                ->where('id_lokasi', $lokasi->id_lokasi)
                ->lockForUpdate()
                ->first();

            // Kualitas data (Tabel 2.1): stok tidak boleh bernilai negatif.
            if (! $stok || $stok->jumlah < $jumlah) {
                throw new RuntimeException("Stok batch {$batch->no_batch} di {$lokasi->label()} tidak mencukupi (tersedia ".($stok->jumlah ?? 0).').');
            }

            $stok->jumlah -= $jumlah;
            $stok->save();

            $this->catatKartu($stok, $jenis, -$jumlah, $keterangan);

            return $stok;
        });
    }

    /** Stock opname: set stok ke hasil hitung fisik, selisihnya dicatat sebagai "penyesuaian" (K7). */
    public function sesuaikan(Batch $batch, LokasiRak $lokasi, int $jumlahFisik, ?string $keterangan = null): int
    {
        return DB::transaction(function () use ($batch, $lokasi, $jumlahFisik, $keterangan) {
            $stok = StokLokasi::where('id_batch', $batch->id_batch)->where('id_lokasi', $lokasi->id_lokasi)->lockForUpdate()->first();
            $selisih = $jumlahFisik - ($stok->jumlah ?? 0);

            if ($selisih > 0) {
                $this->tambah($batch, $lokasi, $selisih, 'penyesuaian', $keterangan);
            } elseif ($selisih < 0) {
                $this->kurangi($batch, $lokasi, -$selisih, 'penyesuaian', $keterangan);
            }

            return $selisih;
        });
    }

    private function catatKartu(StokLokasi $stok, string $jenis, int $jumlah, ?string $keterangan): void
    {
        KartuStok::create([
            'id_batch' => $stok->id_batch,
            'id_lokasi' => $stok->id_lokasi,
            'jenis_transaksi' => $jenis,
            'jumlah' => $jumlah,
            'saldo_akhir' => $stok->jumlah,
            'id_pengguna' => auth()->id(),
            'keterangan' => $keterangan,
        ]);
    }
}
