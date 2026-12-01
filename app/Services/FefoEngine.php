<?php

namespace App\Services;

use App\Models\Batch;
use App\Models\StokLokasi;
use Illuminate\Support\Collection;

/**
 * FEFO Engine (proposal 3.2.2).
 *
 * Aturan:
 *  1. FEFO: tanggal kedaluwarsa paling dekat keluar lebih dulu.
 *  2. FIFO sebagai pendamping: jika kedaluwarsa sama, tanggal masuk paling awal didahulukan.
 *  3. Batch kedaluwarsa atau berstatus selain "aktif" (karantina/dimusnahkan) tidak ikut.
 *  4. Jika jumlah diminta > stok satu batch, pengambilan dibagi ke beberapa batch berurutan.
 */
class FefoEngine
{
    /**
     * Semua stok obat di satu gudang yang boleh dikeluarkan, sudah terurut FEFO/FIFO.
     *
     * @return Collection<int, StokLokasi>
     */
    public function antrean(int $idObat, int $idGudang): Collection
    {
        return StokLokasi::query()
            ->select('stok_lokasi.*')
            ->join('batch', 'batch.id_batch', '=', 'stok_lokasi.id_batch')
            ->join('lokasi_rak', 'lokasi_rak.id_lokasi', '=', 'stok_lokasi.id_lokasi')
            ->where('batch.id_obat', $idObat)
            ->where('lokasi_rak.id_gudang', $idGudang)
            ->where('batch.status', 'aktif')
            ->whereDate('batch.tgl_kedaluwarsa', '>', today())
            ->where('stok_lokasi.jumlah', '>', 0)
            ->orderBy('batch.tgl_kedaluwarsa')
            ->orderBy('batch.tgl_masuk')
            ->orderBy('stok_lokasi.id_stok')
            ->with(['batch', 'lokasi'])
            ->get();
    }

    /**
     * Petunjuk pengambilan: batch + lokasi + jumlah yang harus diambil.
     *
     * @return array{petunjuk: list<array{id_stok:int,id_batch:int,no_batch:string,lokasi:string,tgl_kedaluwarsa:string,ambil:int}>, kurang: int}
     */
    public function rekomendasi(int $idObat, int $idGudang, int $jumlah): array
    {
        $sisa = $jumlah;
        $petunjuk = [];

        foreach ($this->antrean($idObat, $idGudang) as $stok) {
            if ($sisa <= 0) {
                break;
            }
            $ambil = min($sisa, $stok->jumlah);
            $petunjuk[] = [
                'id_stok' => $stok->id_stok,
                'id_batch' => $stok->id_batch,
                'no_batch' => $stok->batch->no_batch,
                'lokasi' => $stok->lokasi->label(),
                'tgl_kedaluwarsa' => $stok->batch->tgl_kedaluwarsa->toDateString(),
                'ambil' => $ambil,
            ];
            $sisa -= $ambil;
        }

        return ['petunjuk' => $petunjuk, 'kurang' => max(0, $sisa)];
    }

    /**
     * Verifikasi hasil pindai di panel Obat Keluar (3.2.2 langkah 5).
     *
     * Keputusan K3: scan diterima selama batch termasuk dalam daftar petunjuk untuk
     * sisa jumlah yang belum diambil (urutan pemindaian di antara batch petunjuk bebas).
     * Batch yang setara (tanggal kedaluwarsa & tanggal masuk sama dengan salah satu batch
     * petunjuk) juga diterima karena posisinya di urutan FEFO/FIFO sama.
     *
     * @param  int  $sisaDiminta  jumlah yang masih harus diambil untuk item permintaan ini
     * @return array{status: 'acc'|'gagal', alasan: ?string, petunjuk: list<array>}
     */
    public function verifikasiScan(int $idObatDiminta, int $idGudang, int $idBatchDipindai, int $sisaDiminta): array
    {
        $dipindai = Batch::find($idBatchDipindai);
        $petunjuk = $this->rekomendasi($idObatDiminta, $idGudang, $sisaDiminta)['petunjuk'];

        $gagal = fn (string $alasan) => ['status' => 'gagal', 'alasan' => $alasan, 'petunjuk' => $petunjuk];

        if (! $dipindai || $dipindai->id_obat !== $idObatDiminta) {
            return $gagal('Obat tidak sesuai dengan permintaan.');
        }
        if ($dipindai->sisaHari() <= 0 || $dipindai->status !== 'aktif') {
            return $gagal('Batch sudah kedaluwarsa atau dikarantina (terkunci).');
        }
        if ($petunjuk === []) {
            return $gagal('Tidak ada stok yang boleh dikeluarkan di gudang ini.');
        }

        $adaDiPetunjuk = in_array($dipindai->id_batch, array_column($petunjuk, 'id_batch'), true);

        $setara = ! $adaDiPetunjuk && $this->antrean($idObatDiminta, $idGudang)
            ->whereIn('id_batch', array_column($petunjuk, 'id_batch'))
            ->contains(fn ($s) => $s->batch->tgl_kedaluwarsa->equalTo($dipindai->tgl_kedaluwarsa)
                && $s->batch->tgl_masuk->equalTo($dipindai->tgl_masuk))
            && $this->antrean($idObatDiminta, $idGudang)->contains('id_batch', $dipindai->id_batch);

        if (! $adaDiPetunjuk && ! $setara) {
            return $gagal('Batch tidak sesuai urutan FEFO/FIFO.');
        }

        return ['status' => 'acc', 'alasan' => null, 'petunjuk' => $petunjuk];
    }
}
