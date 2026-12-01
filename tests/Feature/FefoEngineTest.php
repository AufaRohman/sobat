<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\Gudang;
use App\Models\Obat;
use App\Models\StokLokasi;
use App\Services\FefoEngine;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/** Skenario black-box Tabel 3.8 no. 1–4 untuk FEFO Engine. */
class FefoEngineTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private FefoEngine $fefo;

    private Obat $paracetamol;

    private int $gudangUtama;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fefo = new FefoEngine;
        $this->paracetamol = Obat::where('nama_obat', 'Paracetamol 500 mg')->first();
        $this->gudangUtama = Gudang::where('nama_gudang', 'Gudang Utama')->value('id_gudang');
    }

    private function batchParacetamol(string $awalan): Batch
    {
        return Batch::where('id_obat', $this->paracetamol->id_obat)->where('no_batch', 'like', "$awalan%")->first();
    }

    #[Group('tabel-3.8')]
    public function test_no1_scan_batch_bukan_urutan_fefo_ditolak_dan_menunjukkan_batch_benar(): void
    {
        $batchHijau = $this->batchParacetamol('B0101'); // kedaluwarsa paling lama
        $batchMerah = $this->batchParacetamol('B0103'); // kedaluwarsa paling dekat

        $hasil = $this->fefo->verifikasiScan($this->paracetamol->id_obat, $this->gudangUtama, $batchHijau->id_batch, 10);

        $this->assertSame('gagal', $hasil['status']);
        $this->assertSame($batchMerah->id_batch, $hasil['petunjuk'][0]['id_batch']);
        $this->assertSame('A-01', $hasil['petunjuk'][0]['lokasi']);
    }

    #[Group('tabel-3.8')]
    public function test_no2_scan_batch_sesuai_urutan_fefo_diterima(): void
    {
        $batchMerah = $this->batchParacetamol('B0103');

        $hasil = $this->fefo->verifikasiScan($this->paracetamol->id_obat, $this->gudangUtama, $batchMerah->id_batch, 10);

        $this->assertSame('acc', $hasil['status']);
    }

    #[Group('tabel-3.8')]
    public function test_no3_kedaluwarsa_sama_maka_tanggal_masuk_lebih_awal_didahulukan(): void
    {
        $lama = $this->batchParacetamol('B0103');
        // Batch baru dengan kedaluwarsa sama, tetapi masuk lebih belakangan.
        $baru = $lama->replicate()->fill(['no_batch' => 'BBARU', 'tgl_masuk' => now()]);
        $baru->save();
        StokLokasi::create(['id_batch' => $baru->id_batch, 'id_lokasi' => $lama->stokLokasi()->value('id_lokasi'), 'jumlah' => 10]);

        $rekomendasi = $this->fefo->rekomendasi($this->paracetamol->id_obat, $this->gudangUtama, 1);

        $this->assertSame($lama->id_batch, $rekomendasi['petunjuk'][0]['id_batch']);
        $this->assertSame('gagal', $this->fefo->verifikasiScan($this->paracetamol->id_obat, $this->gudangUtama, $baru->id_batch, 1)['status']);
    }

    #[Group('tabel-3.8')]
    public function test_no4_obat_kedaluwarsa_ditolak_dan_tidak_pernah_direkomendasikan(): void
    {
        $expired = $this->batchParacetamol('BEXP');

        $this->assertSame('terkunci', $expired->statusKedaluwarsa());
        $hasil = $this->fefo->verifikasiScan($this->paracetamol->id_obat, $this->gudangUtama, $expired->id_batch, 10);
        $this->assertSame('gagal', $hasil['status']);

        $semua = $this->fefo->rekomendasi($this->paracetamol->id_obat, $this->gudangUtama, 100000);
        $this->assertNotContains($expired->id_batch, array_column($semua['petunjuk'], 'id_batch'));
    }

    public function test_jumlah_melebihi_satu_batch_dibagi_ke_beberapa_batch_berurutan(): void
    {
        // Batch merah 40 + kuning 120 = 160; minta 100 → 40 dari merah, 60 dari kuning.
        $hasil = $this->fefo->rekomendasi($this->paracetamol->id_obat, $this->gudangUtama, 100);

        $this->assertSame([40, 60], array_column($hasil['petunjuk'], 'ambil'));
        $this->assertSame(0, $hasil['kurang']);
    }

    public function test_k3_batch_kedua_di_petunjuk_boleh_dipindai_lebih_dulu(): void
    {
        // Minta 100: petunjuk = merah (40) + kuning (60). Kuning dipindai duluan tetap ACC.
        $batchKuning = $this->batchParacetamol('B0102');
        $batchHijau = $this->batchParacetamol('B0101');

        $acc = $this->fefo->verifikasiScan($this->paracetamol->id_obat, $this->gudangUtama, $batchKuning->id_batch, 100);
        $gagal = $this->fefo->verifikasiScan($this->paracetamol->id_obat, $this->gudangUtama, $batchHijau->id_batch, 100);

        $this->assertSame('acc', $acc['status']);
        $this->assertSame('gagal', $gagal['status']);
    }

    public function test_stok_tidak_cukup_melaporkan_kekurangan(): void
    {
        $hasil = $this->fefo->rekomendasi($this->paracetamol->id_obat, $this->gudangUtama, 1000);

        $this->assertSame(1000 - (200 + 120 + 40), $hasil['kurang']);
    }

    public function test_obat_yang_dipindai_berbeda_dengan_permintaan_ditolak(): void
    {
        $amoxicillin = Batch::whereHas('obat', fn ($q) => $q->where('nama_obat', 'Amoxicillin 500 mg'))->first();

        $hasil = $this->fefo->verifikasiScan($this->paracetamol->id_obat, $this->gudangUtama, $amoxicillin->id_batch, 10);

        $this->assertSame('gagal', $hasil['status']);
        $this->assertSame('Obat tidak sesuai dengan permintaan.', $hasil['alasan']);
    }
}
