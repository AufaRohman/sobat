<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\KartuStok;
use App\Models\LokasiRak;
use App\Models\StokLokasi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Stock opname (3.2.4, K7). */
class OpnameTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private function slot(string $kode): LokasiRak
    {
        return LokasiRak::where('kode_barcode_rak', $kode)->first();
    }

    public function test_pindai_rak_membuka_daftar_batch_di_rak_itu(): void
    {
        $this->masukSebagai('gudang');

        $this->get(route('opname.index', ['rak' => 'RAK-UTAMA-A-02']))->assertRedirect(route('opname.show', $this->slot('RAK-UTAMA-A-02')));
        $this->get(route('opname.show', $this->slot('RAK-UTAMA-A-02')))->assertOk()->assertSee('Amoxicillin 500 mg');
    }

    public function test_selisih_dicatat_sebagai_penyesuaian_dan_stok_disamakan_dengan_fisik(): void
    {
        $this->masukSebagai('gudang');
        $a02 = $this->slot('RAK-UTAMA-A-02');
        $fisik = StokLokasi::where('id_lokasi', $a02->id_lokasi)->where('jumlah', '>', 0)->get()
            ->mapWithKeys(fn ($s) => [$s->id_batch => $s->jumlah])->all();
        $hilang = array_key_first($fisik);
        $fisik[$hilang] -= 3; // 3 unit tidak ditemukan

        $this->post(route('opname.store', $a02), ['fisik' => $fisik])->assertRedirect(route('opname.index'))->assertSessionHas('sukses');

        $this->assertSame($fisik[$hilang], StokLokasi::where('id_lokasi', $a02->id_lokasi)->where('id_batch', $hilang)->value('jumlah'));
        $k = KartuStok::where('jenis_transaksi', 'penyesuaian')->first();
        $this->assertSame(-3, $k->jumlah);
        $this->assertStringContainsString('Stock opname', $k->keterangan);
        $this->assertSame(1, KartuStok::where('jenis_transaksi', 'penyesuaian')->count()); // batch yang sesuai tidak dicatat
        $this->assertDatabaseHas('audit_log', ['aksi' => 'stok_opname']);
    }

    public function test_batch_tidak_tercatat_di_rak_bisa_ditambahkan(): void
    {
        $this->masukSebagai('gudang');
        $a06 = $this->slot('RAK-UTAMA-A-06'); // kosong
        $batch = Batch::where('no_batch', 'like', 'B0201%')->first();

        $this->post(route('opname.tambah', $a06), ['kode' => $batch->kodeLabel()])->assertSessionHas('sukses');
        $this->get(route('opname.show', $a06))->assertSee($batch->no_batch);
        $this->post(route('opname.store', $a06), ['fisik' => [$batch->id_batch => 5]]);

        $this->assertSame(5, StokLokasi::where('id_lokasi', $a06->id_lokasi)->where('id_batch', $batch->id_batch)->value('jumlah'));
    }

    public function test_jumlah_fisik_wajib_diisi(): void
    {
        $this->masukSebagai('gudang');
        $a02 = $this->slot('RAK-UTAMA-A-02');
        $id = StokLokasi::where('id_lokasi', $a02->id_lokasi)->value('id_batch');

        $this->post(route('opname.store', $a02), ['fisik' => [$id => '']])->assertSessionHasErrors();
    }

    public function test_rak_gudang_lain_tidak_bisa_diopname(): void
    {
        $this->masukSebagai('depo.rajal');

        $this->get(route('opname.show', $this->slot('RAK-UTAMA-A-02')))->assertForbidden();
        $this->get(route('opname.index', ['rak' => 'RAK-UTAMA-A-02']))->assertSessionHas('galat');
    }

    public function test_batch_yang_dilewati_saat_pengecualian_muncul_di_daftar_periksa(): void
    {
        $this->masukSebagai('gudang');
        $p = \App\Models\Permintaan::where('no_rm', 'RM-100045')->first();
        $this->post(route('obat-keluar.pengecualian', $p), [
            'id_batch' => Batch::where('no_batch', 'like', 'B0201%')->value('id_batch'),
            'username' => 'kepalaif', 'password' => 'password', 'alasan' => 'Kemasan rusak',
        ]);

        $this->get(route('opname.index'))->assertOk()
            ->assertSee(Batch::where('no_batch', 'like', 'B0203%')->value('no_batch'))
            ->assertSee('Kemasan rusak');
    }
}
