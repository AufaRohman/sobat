<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\KartuStok;
use App\Models\LokasiRak;
use App\Models\Obat;
use App\Models\StokLokasi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/** Obat Masuk (3.2.1) + skenario uji Tabel 3.8 no. 5. */
class ObatMasukTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        $this->masukSebagai('gudang');
    }

    private function obat(string $kodeSimrs): Obat
    {
        return Obat::where('kode_simrs', $kodeSimrs)->first();
    }

    private function gs1(Obat $obat, string $batch, ?string $ed = null): string
    {
        return '(01)'.$obat->kode_barcode.'(17)'.($ed ?? today()->addYear()->format('ymd')).'(10)'.$batch;
    }

    private function slot(string $label, string $gudang = 'UTAMA'): LokasiRak
    {
        return LokasiRak::where('kode_barcode_rak', "RAK-$gudang-$label")->first();
    }

    private function item(Obat $obat, array $ubah = []): array
    {
        return array_merge([
            'id_obat' => $obat->id_obat, 'no_batch' => 'BARU-01', 'tgl_kedaluwarsa' => today()->addYear()->toDateString(),
            'jumlah' => 100, 'harga_beli' => 700, 'id_lokasi' => $this->slot('A-01')->id_lokasi,
        ], $ubah);
    }

    private function simpan(array $item, array $ubah = [])
    {
        return $this->postJson(route('obat-masuk.store'), array_merge([
            'id_supplier' => 1, 'no_faktur' => 'FKT/UJI/001', 'tgl_terima' => today()->toDateString(), 'item' => $item,
        ], $ubah));
    }

    public function test_scan_gs1_batch_baru_mengisi_data_dan_merekomendasikan_slot_obat_yang_sama(): void
    {
        $pct = $this->obat('SIM-PCT500');

        $this->postJson(route('obat-masuk.scan'), ['kode' => $this->gs1($pct, 'BARU-01', '271231')])
            ->assertOk()
            ->assertJsonPath('obat.nama_obat', 'Paracetamol 500 mg')
            ->assertJsonPath('no_batch', 'BARU-01')
            ->assertJsonPath('kedaluwarsa', '2027-12-31')
            ->assertJsonPath('dari_barcode', true)
            ->assertJsonPath('rekomendasi.label', 'A-01'); // slot yang sudah berisi Paracetamol
    }

    public function test_scan_batch_yang_sudah_pernah_diterima_ditolak(): void
    {
        $batch = Batch::where('no_batch', 'like', 'B0101%')->first();

        $this->postJson(route('obat-masuk.scan'), ['kode' => $this->gs1($batch->obat, $batch->no_batch)])
            ->assertStatus(422)->assertJsonFragment(['pesan' => "Batch {$batch->no_batch} untuk Paracetamol 500 mg sudah pernah diterima. Nomor batch tidak boleh ganda."]);
    }

    public function test_scan_obat_belum_terdaftar_ditolak(): void
    {
        $this->postJson(route('obat-masuk.scan'), ['kode' => '(01)09999999999994(17)271231(10)X1'])
            ->assertStatus(422)->assertJsonPath('pesan', 'Obat belum terdaftar di data master. Hubungi Admin.');
    }

    public function test_obat_baru_tanpa_stok_direkomendasikan_ke_slot_kosong(): void
    {
        $this->postJson(route('obat-masuk.scan'), ['kode' => $this->gs1($this->obat('SIM-CTZ10'), 'CTZ-1')])
            ->assertOk()->assertJsonPath('rekomendasi.label', 'A-05');
    }

    public function test_insulin_ditolak_di_rak_suhu_ruang_dan_diterima_di_lemari_pendingin(): void
    {
        $insulin = $this->obat('SIM-INS100');

        $this->postJson(route('obat-masuk.rak'), ['kode' => 'RAK-UTAMA-A-06', 'id_obat' => $insulin->id_obat])
            ->assertStatus(422)->assertJsonFragment(['pesan' => 'Kondisi simpan tidak sesuai. Insulin Glargine 100 IU/ml harus disimpan di: Lemari pendingin (2–8 °C).']);

        $this->postJson(route('obat-masuk.rak'), ['kode' => 'RAK-UTAMA-K-02', 'id_obat' => $insulin->id_obat])
            ->assertOk()->assertJsonPath('label', 'K-02');
    }

    public function test_obat_lasa_tidak_boleh_satu_rak_dengan_lasa_lain(): void
    {
        // Amlodipine 5 mg (LASA) ada di rak A; Amlodipine 10 mg (LASA) tidak boleh masuk rak A.
        $aml10 = $this->obat('SIM-AML10');

        $this->postJson(route('obat-masuk.rak'), ['kode' => 'RAK-UTAMA-A-06', 'id_obat' => $aml10->id_obat])->assertStatus(422);
        $this->postJson(route('obat-masuk.rak'), ['kode' => 'RAK-UTAMA-B-06', 'id_obat' => $aml10->id_obat])->assertOk();
    }

    public function test_rak_gudang_lain_ditolak(): void
    {
        $this->postJson(route('obat-masuk.rak'), ['kode' => 'RAK-RAJAL-A-01', 'id_obat' => $this->obat('SIM-PCT500')->id_obat])
            ->assertStatus(422)->assertJsonPath('pesan', 'Rak ini bukan milik gudang Anda.');
    }

    public function test_simpan_penerimaan_menambah_stok_kartu_stok_dan_audit_trail(): void
    {
        $pct = $this->obat('SIM-PCT500');
        $a01 = $this->slot('A-01');

        $this->simpan([$this->item($pct)])->assertOk()->assertJsonPath('pesan', 'Penerimaan disimpan, stok bertambah.');

        $batch = Batch::where('no_batch', 'BARU-01')->first();
        $this->assertSame(100, StokLokasi::where('id_batch', $batch->id_batch)->where('id_lokasi', $a01->id_lokasi)->value('jumlah'));
        $kartu = KartuStok::where('id_batch', $batch->id_batch)->first();
        $this->assertSame('masuk', $kartu->jenis_transaksi);
        $this->assertSame(100, $kartu->saldo_akhir);
        $this->assertSame('Penerimaan FKT/UJI/001', $kartu->keterangan);
        $this->assertNotNull($kartu->id_pengguna);
        $this->assertDatabaseHas('audit_log', ['aksi' => 'tambah', 'tabel' => 'penerimaan']);
        $this->assertDatabaseHas('audit_log', ['aksi' => 'tambah', 'tabel' => 'batch']);
    }

    #[Group('tabel-3.8')]
    public function test_no5_jumlah_nol_atau_batch_ganda_ditolak_dan_tidak_ada_yang_tersimpan(): void
    {
        $pct = $this->obat('SIM-PCT500');
        $stokAwal = StokLokasi::sum('jumlah');

        $this->simpan([$this->item($pct, ['jumlah' => 0])])->assertStatus(422)->assertJsonValidationErrors('item.0.jumlah');
        $this->simpan([$this->item($pct), $this->item($pct)])->assertStatus(422)->assertJsonValidationErrors('item.0.no_batch');

        $this->assertSame($stokAwal, (int) StokLokasi::sum('jumlah'));
        $this->assertDatabaseMissing('penerimaan', ['no_faktur' => 'FKT/UJI/001']);
    }

    public function test_masa_simpan_terlalu_pendek_ditolak(): void
    {
        $this->simpan([$this->item($this->obat('SIM-PCT500'), ['tgl_kedaluwarsa' => today()->addDays(30)->toDateString()])])
            ->assertStatus(422)->assertJsonValidationErrors('item.0.tgl_kedaluwarsa');
    }

    public function test_lokasi_yang_melanggar_aturan_ditolak_saat_simpan(): void
    {
        // Lewati pemeriksaan di layar dan kirim langsung: server tetap menolak.
        $item = $this->item($this->obat('SIM-INS100'), ['id_lokasi' => $this->slot('A-06')->id_lokasi]);

        $this->simpan([$item])->assertStatus(422)->assertJsonValidationErrors('item.0.id_lokasi');
        $this->assertDatabaseMissing('batch', ['no_batch' => 'BARU-01']);
    }

    public function test_faktur_ganda_ditolak(): void
    {
        $pct = $this->obat('SIM-PCT500');
        $this->simpan([$this->item($pct)])->assertOk();

        $this->simpan([$this->item($pct, ['no_batch' => 'BARU-02'])])->assertStatus(422)->assertJsonValidationErrors('no_faktur');
    }

    public function test_halaman_riwayat_detail_dan_label_bisa_dibuka(): void
    {
        $this->simpan([$this->item($this->obat('SIM-PCT500'))]);
        $id = Batch::where('no_batch', 'BARU-01')->value('id_penerimaan');

        $this->get(route('obat-masuk.index'))->assertOk()->assertSee('FKT/UJI/001');
        $this->get(route('obat-masuk.create'))->assertOk();
        $this->get(route('obat-masuk.show', $id))->assertOk()->assertSee('BARU-01')->assertSee('A-01');
        $this->get(route('obat-masuk.label', $id))->assertOk()->assertSee('SBT-B');
    }

    public function test_petugas_depo_tidak_boleh_obat_masuk(): void
    {
        $this->masukSebagai('depo.rajal');

        $this->get(route('obat-masuk.index'))->assertForbidden();
        $this->postJson(route('obat-masuk.scan'), ['kode' => 'x'])->assertForbidden();
    }
}
