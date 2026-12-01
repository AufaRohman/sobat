<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\DetailMutasi;
use App\Models\Gudang;
use App\Models\LokasiRak;
use App\Models\Mutasi;
use App\Models\Obat;
use App\Models\Pengguna;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Mutasi antargudang (proposal 3.2.3, Tabel 3.2):
 * diajukan → disetujui/ditolak → dikirim → diterima.
 *
 * Pengurangan stok asal (saat dikirim) dan penambahan stok tujuan (saat diterima) masing-masing
 * berjalan dalam transaksi DB, sehingga tidak ada obat yang hilang dari catatan.
 */
class MutasiService
{
    public function __construct(
        private FefoEngine $fefo,
        private StokService $stok,
        private RekomendasiLokasi $lokasi,
    ) {}

    /** @param  array<int, array{id_obat:int, jumlah:int}>  $item */
    public function ajukan(Pengguna $pengaju, Gudang $asal, array $item): Mutasi
    {
        return DB::transaction(function () use ($pengaju, $asal, $item) {
            $mutasi = Mutasi::create([
                'gudang_asal' => $asal->id_gudang, 'gudang_tujuan' => $pengaju->id_gudang,
                'status' => 'diajukan', 'id_pengaju' => $pengaju->id_pengguna,
            ]);
            $this->susunDetail($mutasi, collect($item)->mapWithKeys(fn ($i) => [$i['id_obat'] => (int) $i['jumlah']])->all());

            return $mutasi;
        });
    }

    /** FEFO Engine menentukan batch yang dikirim saat disetujui (Tabel 3.2). */
    public function setujui(Mutasi $mutasi, Pengguna $penyetuju): void
    {
        $this->harusStatus($mutasi, 'diajukan');

        DB::transaction(function () use ($mutasi, $penyetuju) {
            $kebutuhan = $mutasi->detail()->with('batch')->get()
                ->groupBy(fn ($d) => $d->batch->id_obat)->map->sum('jumlah_dikirim')->all();
            $mutasi->detail()->delete();
            $this->susunDetail($mutasi, $kebutuhan);
            $mutasi->update(['status' => 'disetujui', 'id_penyetuju' => $penyetuju->id_pengguna, 'tgl_disetujui' => now()]);
        });
    }

    public function tolak(Mutasi $mutasi, Pengguna $penyetuju, string $alasan): void
    {
        $this->harusStatus($mutasi, 'diajukan');
        $mutasi->update(['status' => 'ditolak', 'id_penyetuju' => $penyetuju->id_pengguna, 'tgl_disetujui' => now()]);
        AuditLog::catat('mutasi_ditolak', 'mutasi', null, ['id_mutasi' => $mutasi->id_mutasi, 'alasan' => $alasan]);
    }

    /** @param  array<int>  $terpindai  id_batch yang sudah dipindai petugas */
    public function kirim(Mutasi $mutasi, Pengguna $pengirim, array $terpindai): void
    {
        $this->harusStatus($mutasi, 'disetujui');
        $mutasi->load('detail.batch', 'tujuan');

        $belum = $mutasi->detail->reject(fn ($d) => in_array($d->id_batch, $terpindai, true));
        if ($belum->isNotEmpty()) {
            throw ValidationException::withMessages(['kirim' => 'Pindai semua batch sebelum mengirim. Belum: '.$belum->map(fn ($d) => $d->batch->no_batch)->join(', ')]);
        }

        DB::transaction(function () use ($mutasi, $pengirim) {
            foreach ($mutasi->detail as $d) {
                $sisa = $d->jumlah_dikirim;
                // Batch bisa tersebar di beberapa slot gudang asal.
                foreach ($this->fefo->antrean($d->batch->id_obat, $mutasi->gudang_asal)->where('id_batch', $d->id_batch) as $s) {
                    if ($sisa <= 0) {
                        break;
                    }
                    $ambil = min($sisa, $s->jumlah);
                    $this->stok->kurangi($d->batch, $s->lokasi, $ambil, 'mutasi_keluar', "Mutasi #{$mutasi->id_mutasi} ke {$mutasi->tujuan->nama_gudang}");
                    $sisa -= $ambil;
                }
                if ($sisa > 0) {
                    throw ValidationException::withMessages(['kirim' => "Stok batch {$d->batch->no_batch} di gudang asal tidak mencukupi."]);
                }
            }
            $mutasi->update(['status' => 'dikirim', 'id_pengirim' => $pengirim->id_pengguna, 'tgl_dikirim' => now()]);
        });
    }

    /** @param  array<int, array{jumlah_diterima:int, id_lokasi:int}>  $terima  per id_detail_mutasi */
    public function terima(Mutasi $mutasi, Pengguna $penerima, array $terima): void
    {
        $this->harusStatus($mutasi, 'dikirim');
        $mutasi->load('detail.batch.obat', 'asal');

        DB::transaction(function () use ($mutasi, $penerima, $terima) {
            foreach ($mutasi->detail as $d) {
                $isi = $terima[$d->id_detail_mutasi] ?? null;
                $jumlah = (int) ($isi['jumlah_diterima'] ?? -1);
                if ($jumlah < 0 || $jumlah > $d->jumlah_dikirim) {
                    throw ValidationException::withMessages(["terima.{$d->id_detail_mutasi}.jumlah_diterima" => "Jumlah diterima {$d->batch->obat->nama_obat} harus 0–{$d->jumlah_dikirim}."]);
                }
                if ($jumlah > 0) {
                    $lokasi = LokasiRak::find($isi['id_lokasi'] ?? 0);
                    $galat = $lokasi ? $this->lokasi->periksa($d->batch->obat, $lokasi, $mutasi->gudang_tujuan) : 'Pindai rak tempat menyimpan.';
                    if ($galat) {
                        throw ValidationException::withMessages(["terima.{$d->id_detail_mutasi}.rak" => "{$d->batch->obat->nama_obat}: $galat"]);
                    }
                    $this->stok->tambah($d->batch, $lokasi, $jumlah, 'mutasi_masuk', "Mutasi #{$mutasi->id_mutasi} dari {$mutasi->asal->nama_gudang}");
                }
                $d->update(['jumlah_diterima' => $jumlah]);
                if ($jumlah !== $d->jumlah_dikirim) {
                    AuditLog::catat('selisih_mutasi', 'detail_mutasi', ['dikirim' => $d->jumlah_dikirim], ['diterima' => $jumlah, 'id_mutasi' => $mutasi->id_mutasi, 'batch' => $d->batch->no_batch]);
                }
            }
            $mutasi->update(['status' => 'diterima', 'id_penerima' => $penerima->id_pengguna, 'tgl_diterima' => now()]);
        });
    }

    /** @param  array<int, int>  $kebutuhan  id_obat => jumlah */
    private function susunDetail(Mutasi $mutasi, array $kebutuhan): void
    {
        foreach ($kebutuhan as $idObat => $jumlah) {
            $rek = $this->fefo->rekomendasi($idObat, $mutasi->gudang_asal, $jumlah);
            if ($rek['kurang'] > 0) {
                $nama = Obat::find($idObat)->nama_obat;
                throw ValidationException::withMessages(['item' => "Stok $nama di gudang asal hanya ".($jumlah - $rek['kurang']).' unit (diminta '.$jumlah.').']);
            }
            // Satu baris per batch (batch yang tersebar di beberapa slot digabung).
            foreach (collect($rek['petunjuk'])->groupBy('id_batch') as $idBatch => $baris) {
                DetailMutasi::create(['id_mutasi' => $mutasi->id_mutasi, 'id_batch' => $idBatch, 'jumlah_dikirim' => $baris->sum('ambil')]);
            }
        }
    }

    private function harusStatus(Mutasi $mutasi, string $status): void
    {
        if ($mutasi->status !== $status) {
            throw ValidationException::withMessages(['status' => "Mutasi berstatus \"{$mutasi->status}\", tidak bisa diproses pada tahap ini."]);
        }
    }
}
