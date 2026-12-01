<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\Gudang;
use App\Models\KartuStok;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Kartu stok (3.2.4): filter obat/batch/gudang/tanggal, pembatasan gudang per peran. */
class KartuStokTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_kepala_if_melihat_semua_gudang_beserta_pelaku_dan_saldo(): void
    {
        $this->masukSebagai('kepalaif');

        $this->get(route('kartu-stok.index'))->assertOk()
            ->assertSee('Gudang Utama')->assertSee('Depo Rawat Jalan')
            ->assertSee('Stok awal')->assertSee('Budi Santoso');
    }

    public function test_filter_obat_dan_batch(): void
    {
        $this->masukSebagai('kepalaif');
        $b = Batch::where('no_batch', 'like', 'B0201%')->first();
        $lain = Batch::where('no_batch', 'like', 'B0301%')->first();

        $this->get(route('kartu-stok.index', ['id_obat' => $b->id_obat, 'id_batch' => $b->id_batch]))->assertOk()
            ->assertSee($b->no_batch)->assertDontSee($lain->no_batch);
    }

    public function test_filter_rentang_tanggal(): void
    {
        $this->masukSebagai('kepalaif');
        $b = Batch::where('no_batch', 'like', 'B0201%')->first(); // hanya punya satu baris "Stok awal"
        KartuStok::where('id_batch', $b->id_batch)->update(['created_at' => now()->subDays(40)]);

        $this->get(route('kartu-stok.index', ['id_batch' => $b->id_batch, 'dari' => today()->subDays(7)->toDateString()]))
            ->assertOk()->assertSee('Tidak ada transaksi');
        $this->get(route('kartu-stok.index', ['id_batch' => $b->id_batch, 'dari' => today()->subDays(41)->toDateString(), 'sampai' => today()->subDays(39)->toDateString()]))
            ->assertOk()->assertSee($b->no_batch);
    }

    public function test_petugas_depo_hanya_melihat_gudangnya_walau_memaksa_filter_gudang_lain(): void
    {
        $this->masukSebagai('depo.rajal');
        $utama = Gudang::where('nama_gudang', 'Gudang Utama')->value('id_gudang');
        $batchHanyaDiUtama = Batch::where('no_batch', 'like', 'B0201%')->first();

        $this->get(route('kartu-stok.index', ['id_gudang' => $utama]))->assertOk()
            ->assertSee('Depo Rawat Jalan')
            ->assertDontSee($batchHanyaDiUtama->no_batch);
    }

    public function test_staf_gudang_tidak_melihat_transaksi_depo(): void
    {
        $this->masukSebagai('gudang');

        $res = $this->get(route('kartu-stok.index'))->assertOk();
        $this->assertTrue($res->viewData('riwayat')->every(fn ($k) => $k->lokasi->gudang->nama_gudang === 'Gudang Utama'));
    }
}
