<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Batch;
use App\Models\KartuStok;
use App\Models\LogIntegrasi;
use App\Models\Pengambilan;
use App\Models\Permintaan;
use App\Models\StokLokasi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/** Obat Keluar (3.2.2) + skenario uji Tabel 3.8 no. 1, 2, 4, 8. */
class ObatKeluarTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private function batch(string $awalan): Batch
    {
        return Batch::where('no_batch', 'like', "$awalan%")->first();
    }

    /** Resep #3 di Gudang Utama: Amoxicillin 100 + Paracetamol 20, penjamin Umum. */
    private function resepUtama(): Permintaan
    {
        return Permintaan::where('no_rm', 'RM-100045')->first();
    }

    private function scan(Permintaan $p, string $kode)
    {
        return $this->post(route('obat-keluar.scan', $p), ['kode' => $kode]);
    }

    public function test_membuka_permintaan_mengubah_status_dan_menampilkan_petunjuk_fefo(): void
    {
        $this->masukSebagai('gudang');
        $p = $this->resepUtama();

        $this->get(route('obat-keluar.show', $p))->assertOk()
            ->assertSee('Petunjuk pengambilan (FEFO)')
            ->assertSee($this->batch('B0203')->no_batch)   // Amoxicillin merah (40) dulu
            ->assertSee($this->batch('B0202')->no_batch);  // lalu kuning (60)

        $this->assertSame('diproses', $p->fresh()->status);
    }

    #[Group('tabel-3.8')]
    public function test_no1_scan_bukan_urutan_fefo_gagal_stok_tetap_dan_tercatat(): void
    {
        $this->masukSebagai('gudang');
        $p = $this->resepUtama();
        $hijau = $this->batch('B0201');
        $stokAwal = StokLokasi::where('id_batch', $hijau->id_batch)->value('jumlah');

        $this->scan($p, $hijau->kodeLabel())->assertRedirect()
            ->assertSessionHas('hasil', fn ($h) => $h['status'] === 'gagal' && $h['petunjuk'][0]['no_batch'] === $this->batch('B0203')->no_batch && $h['petunjuk'][0]['lokasi'] === 'A-02');

        $this->assertSame($stokAwal, StokLokasi::where('id_batch', $hijau->id_batch)->value('jumlah'));
        $this->assertSame(1, AuditLog::where('aksi', 'scan_gagal')->count());
    }

    #[Group('tabel-3.8')]
    public function test_no2_scan_sesuai_fefo_acc_stok_berkurang_dan_kartu_stok_tercatat(): void
    {
        $this->masukSebagai('gudang');
        $merah = $this->batch('B0203');

        $this->scan($this->resepUtama(), $merah->kodeLabel())
            ->assertSessionHas('hasil', fn ($h) => $h['status'] === 'acc' && $h['jumlah'] === 40 && $h['lokasi'] === 'A-02');

        $this->assertSame(0, StokLokasi::where('id_batch', $merah->id_batch)->value('jumlah'));
        $kartu = KartuStok::where('id_batch', $merah->id_batch)->where('jenis_transaksi', 'keluar')->first();
        $this->assertSame(-40, $kartu->jumlah);
        $this->assertSame(0, $kartu->saldo_akhir);
    }

    public function test_k3_batch_kedua_boleh_dipindai_dulu_tapi_hanya_sebesar_jatahnya(): void
    {
        $this->masukSebagai('gudang');
        $kuning = $this->batch('B0202'); // stok 120, jatah di petunjuk hanya 60

        $this->scan($this->resepUtama(), $kuning->kodeLabel())
            ->assertSessionHas('hasil', fn ($h) => $h['status'] === 'acc' && $h['jumlah'] === 60);

        $this->assertSame(60, StokLokasi::where('id_batch', $kuning->id_batch)->value('jumlah'));
        // Batch merah tetap harus diambil: scan hijau masih ditolak.
        $this->scan($this->resepUtama(), $this->batch('B0201')->kodeLabel())->assertSessionHas('hasil', fn ($h) => $h['status'] === 'gagal');
    }

    #[Group('tabel-3.8')]
    public function test_no4_obat_kedaluwarsa_ditolak(): void
    {
        $this->masukSebagai('gudang');

        $this->scan($this->resepUtama(), $this->batch('BEXP')->kodeLabel())
            ->assertSessionHas('hasil', fn ($h) => $h['status'] === 'gagal' && str_contains($h['alasan'], 'kedaluwarsa'));
    }

    public function test_scan_gs1_kemasan_dengan_batch_juga_diterima(): void
    {
        $this->masukSebagai('gudang');
        $merah = $this->batch('B0103');
        $gs1 = '(01)'.$merah->obat->kode_barcode.'(17)'.$merah->tgl_kedaluwarsa->format('ymd').'(10)'.$merah->no_batch;

        $this->scan($this->resepUtama(), $gs1)->assertSessionHas('hasil', fn ($h) => $h['status'] === 'acc' && $h['jumlah'] === 20);
    }

    public function test_permintaan_selesai_otomatis_dan_status_dikirim_ke_simrs(): void
    {
        $this->masukSebagai('gudang');
        $p = $this->resepUtama();

        $this->scan($p, $this->batch('B0203')->kodeLabel()); // amox 40
        $this->scan($p, $this->batch('B0202')->kodeLabel()); // amox 60
        $this->scan($p, $this->batch('B0103')->kodeLabel()); // paracetamol 20

        $this->assertSame('selesai', $p->fresh()->status);
        $this->assertTrue(LogIntegrasi::where('id_permintaan', $p->id_permintaan)->where('arah', 'keluar')->exists());
        $this->get(route('obat-keluar.show', $p))->assertSee('Permintaan selesai');
    }

    #[Group('tabel-3.8')]
    public function test_no8_harga_tercatat_sesuai_penjamin(): void
    {
        // Depo Rawat Jalan: resep RM-102938 (BPJS) dan RM-118274 (Umum), sama-sama Paracetamol.
        $this->masukSebagai('depo.rajal');
        $kuningDepo = $this->batch('B0102');

        $this->scan(Permintaan::where('no_rm', 'RM-102938')->first(), $kuningDepo->kodeLabel());
        $this->scan(Permintaan::where('no_rm', 'RM-118274')->first(), $this->batch('B0101')->kodeLabel());

        $harga = Pengambilan::with('detail.permintaan.penjamin')->get()
            ->mapWithKeys(fn ($a) => [$a->detail->permintaan->penjamin->nama_penjamin => (float) $a->harga_satuan]);
        $this->assertSame(600.0, $harga['BPJS']);
        $this->assertSame(1000.0, $harga['Umum']);
    }

    public function test_pengecualian_disetujui_kepala_if_mengeluarkan_batch_lain_dan_menandai_batch_dilewati(): void
    {
        $this->masukSebagai('gudang');
        $p = $this->resepUtama();
        $hijau = $this->batch('B0201');

        $this->post(route('obat-keluar.pengecualian', $p), [
            'id_batch' => $hijau->id_batch, 'username' => 'kepalaif', 'password' => 'password', 'alasan' => 'Kemasan batch merah rusak',
        ])->assertSessionHas('hasil', fn ($h) => $h['status'] === 'acc' && $h['jumlah'] === 100);

        $ambil = Pengambilan::where('id_batch', $hijau->id_batch)->first();
        $this->assertSame('override', $ambil->hasil_scan);
        $this->assertSame('Kemasan batch merah rusak', $ambil->alasan_override);
        $this->assertSame('kepalaif', $ambil->penyetuju->username);
        $log = AuditLog::where('aksi', 'override_fefo')->first();
        $this->assertSame($this->batch('B0203')->no_batch, $log->data_baru['batch_dilewati']);
    }

    public function test_pengecualian_ditolak_tanpa_akun_kepala_if(): void
    {
        $this->masukSebagai('gudang');
        $p = $this->resepUtama();

        $this->post(route('obat-keluar.pengecualian', $p), [
            'id_batch' => $this->batch('B0201')->id_batch, 'username' => 'gudang', 'password' => 'password', 'alasan' => 'Coba sendiri',
        ])->assertSessionHasErrors('username');

        $this->assertSame(0, Pengambilan::count());
        $this->assertDatabaseHas('audit_log', ['aksi' => 'override_ditolak']);
    }

    public function test_pengecualian_tidak_berlaku_untuk_obat_kedaluwarsa(): void
    {
        $this->masukSebagai('gudang');

        $this->post(route('obat-keluar.pengecualian', $this->resepUtama()), [
            'id_batch' => $this->batch('BEXP')->id_batch, 'username' => 'kepalaif', 'password' => 'password', 'alasan' => 'Darurat sekali',
        ])->assertSessionHas('hasil', fn ($h) => $h['status'] === 'gagal');

        $this->assertSame(0, Pengambilan::count());
    }

    public function test_permintaan_gudang_lain_tidak_bisa_dibuka(): void
    {
        $this->masukSebagai('depo.igd');

        $this->get(route('obat-keluar.show', $this->resepUtama()))->assertForbidden();
    }

    public function test_permintaan_manual_masuk_antrean(): void
    {
        $this->masukSebagai('depo.rajal');

        $this->post(route('obat-keluar.store'), [
            'no_rm' => 'RM-999', 'id_penjamin' => 2,
            'item' => [['id_obat' => 1, 'jumlah' => 5], ['id_obat' => '', 'jumlah' => '']],
        ])->assertRedirect();

        $p = Permintaan::where('no_rm', 'RM-999')->first();
        $this->assertSame('manual', $p->sumber);
        $this->assertSame(1, $p->detail()->count());
        $this->get(route('obat-keluar.index'))->assertOk()->assertSee('RM-999');
    }

    public function test_label_stok_gudang_bisa_dicetak(): void
    {
        $this->masukSebagai('depo.rajal');

        $this->get(route('label.stok'))->assertOk()->assertSee('SBT-B')->assertSee('Stok Depo Rawat Jalan');
    }
}
