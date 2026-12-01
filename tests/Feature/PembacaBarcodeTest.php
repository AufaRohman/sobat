<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Services\PembacaBarcode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PembacaBarcodeTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private PembacaBarcode $pembaca;

    protected function setUp(): void
    {
        parent::setUp();
        $this->pembaca = new PembacaBarcode;
    }

    public function test_gs1_berkurung_terbaca_lengkap(): void
    {
        $hasil = $this->pembaca->urai('(01)08992000000017(17)271224(10)B010126');

        $this->assertSame('gs1', $hasil['jenis']);
        $this->assertSame('08992000000017', $hasil['gtin']);
        $this->assertSame('B010126', $hasil['no_batch']);
        $this->assertSame('2027-12-24', $hasil['kedaluwarsa']);
    }

    public function test_gs1_mentah_dengan_pemisah_gs_dan_awalan_scanner(): void
    {
        $hasil = $this->pembaca->urai("]d2010899200000001717271200\x1D10LOT-77\x1D21SN123");

        $this->assertSame('08992000000017', $hasil['gtin']);
        $this->assertSame('LOT-77', $hasil['no_batch']);
        $this->assertSame('2027-12-31', $hasil['kedaluwarsa']); // hari 00 = akhir bulan
    }

    public function test_ean13_polos_dinormalkan_ke_14_digit(): void
    {
        $hasil = $this->pembaca->urai('8992000000017');

        $this->assertSame(['jenis' => 'gtin', 'gtin' => '08992000000017'], $hasil);
    }

    public function test_cocokkan_gs1_menemukan_obat_dan_batch_di_database(): void
    {
        $batch = Batch::where('no_batch', 'like', 'B0101%')->first();
        $teks = '(01)'.$batch->obat->kode_barcode.'(17)'.$batch->tgl_kedaluwarsa->format('ymd').'(10)'.$batch->no_batch;

        $hasil = $this->pembaca->cocokkan($teks);

        $this->assertSame('Paracetamol 500 mg', $hasil['obat']->nama_obat);
        $this->assertSame($batch->id_batch, $hasil['batch']->id_batch);
        $this->assertNull($hasil['pesan']);
    }

    public function test_obat_belum_terdaftar_ditolak(): void
    {
        $hasil = $this->pembaca->cocokkan('(01)09999999999999(17)271231(10)X1');

        $this->assertNull($hasil['obat']);
        $this->assertStringContainsString('belum terdaftar', $hasil['pesan']);
    }

    public function test_label_batch_internal_dan_label_rak(): void
    {
        $batch = Batch::first();

        $this->assertSame($batch->id_batch, $this->pembaca->cocokkan($batch->kodeLabel())['batch']->id_batch);

        $rak = $this->pembaca->cocokkan('rak-utama-a-01');
        $this->assertSame('A-01', $rak['lokasi']->label());
        $this->assertSame('Gudang Utama', $rak['lokasi']->gudang->nama_gudang);
    }

    public function test_teks_acak_tidak_dikenali(): void
    {
        $this->assertSame('Barcode tidak dikenali.', $this->pembaca->cocokkan('halo dunia')['pesan']);
    }
}
