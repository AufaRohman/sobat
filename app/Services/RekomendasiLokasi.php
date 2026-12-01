<?php

namespace App\Services;

use App\Models\LokasiRak;
use App\Models\Obat;
use Illuminate\Support\Collection;

/**
 * Rekomendasi lokasi penyimpanan Gudang – Rak – Slot (proposal 3.2.1 langkah 5).
 *
 * Aturan berurutan:
 *  1. Kondisi simpan slot harus sama dengan kondisi simpan obat (suhu ruang / lemari pendingin /
 *     lemari khusus). Narkotika & psikotropika sudah dipaksa "lemari_khusus" di master obat.
 *  2. Obat LASA tidak diletakkan di rak yang sama dengan obat LASA lain.
 *  3. Dahulukan slot yang sudah berisi obat yang sama.
 *  4. Lalu slot kosong; terakhir slot dengan isi paling sedikit.
 */
class RekomendasiLokasi
{
    /** @return array{lokasi: ?LokasiRak, alasan: string} */
    public function untuk(Obat $obat, int $idGudang): array
    {
        $kandidat = $this->kandidat($obat, $idGudang);

        if ($kandidat->isEmpty()) {
            $kondisi = config('sobat.kondisi_simpan')[$obat->kondisi_simpan] ?? $obat->kondisi_simpan;

            return ['lokasi' => null, 'alasan' => "Tidak ada slot \"$kondisi\" yang boleh dipakai di gudang ini. Tambahkan rak di menu Gudang & Rak."];
        }

        $samaObat = $kandidat->first(fn ($l) => $l->obat_sama > 0);
        if ($samaObat) {
            return ['lokasi' => $samaObat, 'alasan' => "Slot ini sudah berisi {$obat->nama_obat}."];
        }

        $kosong = $kandidat->first(fn ($l) => (int) $l->total_isi === 0);
        if ($kosong) {
            return ['lokasi' => $kosong, 'alasan' => 'Slot kosong yang sesuai kondisi simpan.'.($obat->is_lasa ? ' Dipisah dari obat LASA lain.' : '')];
        }

        $palingLega = $kandidat->sortBy('total_isi')->first();

        return ['lokasi' => $palingLega, 'alasan' => 'Tidak ada slot kosong; dipilih slot dengan isi paling sedikit.'];
    }

    /**
     * Periksa slot pilihan petugas (hasil scan barcode rak). Mengembalikan pesan galat, atau null jika boleh.
     */
    public function periksa(Obat $obat, LokasiRak $lokasi, int $idGudang): ?string
    {
        if ($lokasi->id_gudang !== $idGudang) {
            return 'Rak ini bukan milik gudang Anda.';
        }
        if ($lokasi->kondisi_simpan !== $obat->kondisi_simpan) {
            $harus = config('sobat.kondisi_simpan')[$obat->kondisi_simpan] ?? $obat->kondisi_simpan;

            return "Kondisi simpan tidak sesuai. {$obat->nama_obat} harus disimpan di: $harus.";
        }
        if ($obat->is_lasa && $this->rakBerisiLasaLain($obat, $lokasi->id_gudang)->contains($lokasi->kode_rak)) {
            return "Rak {$lokasi->kode_rak} sudah berisi obat LASA lain. Obat LASA tidak boleh diletakkan berdekatan.";
        }

        return null;
    }

    /** @return Collection<int, LokasiRak> */
    private function kandidat(Obat $obat, int $idGudang): Collection
    {
        $rakTerlarang = $obat->is_lasa ? $this->rakBerisiLasaLain($obat, $idGudang) : collect();

        return LokasiRak::query()
            ->where('id_gudang', $idGudang)
            ->where('kondisi_simpan', $obat->kondisi_simpan)
            ->whereNotIn('kode_rak', $rakTerlarang)
            ->withSum('stok as total_isi', 'jumlah')
            ->withSum(['stok as obat_sama' => fn ($q) => $q->where('jumlah', '>', 0)
                ->whereHas('batch', fn ($b) => $b->where('id_obat', $obat->id_obat))], 'jumlah')
            ->orderBy('kode_rak')->orderBy('kode_slot')
            ->get();
    }

    /** Kode rak di gudang ini yang berisi obat LASA selain obat ini. */
    private function rakBerisiLasaLain(Obat $obat, int $idGudang): Collection
    {
        return LokasiRak::query()
            ->where('id_gudang', $idGudang)
            ->whereHas('stok', fn ($s) => $s->where('jumlah', '>', 0)->whereHas('batch.obat', fn ($o) => $o
                ->where('is_lasa', true)->where('id_obat', '!=', $obat->id_obat)))
            ->distinct()
            ->pluck('kode_rak');
    }
}
