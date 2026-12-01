<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Batch;
use App\Models\Gudang;
use App\Models\LokasiRak;
use App\Models\Mutasi;
use App\Models\Obat;
use App\Models\StokLokasi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/** Mutasi antargudang (3.2.3, Tabel 3.2) + skenario uji Tabel 3.8 no. 6. */
class MutasiTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private function gudang(string $nama): int
    {
        return Gudang::where('nama_gudang', $nama)->value('id_gudang');
    }

    private function obat(string $kode): int
    {
        return Obat::where('kode_simrs', $kode)->value('id_obat');
    }

    private function stokGudang(int $idObat, string $gudang): int
    {
        return (int) StokLokasi::whereHas('batch', fn ($b) => $b->where('id_obat', $idObat))
            ->whereHas('lokasi', fn ($l) => $l->where('id_gudang', $this->gudang($gudang)))->sum('jumlah');
    }

    /** Depo IGD mengajukan 50 Paracetamol dari Gudang Utama. */
    private function ajukan(int $jumlah = 50, string $kode = 'SIM-PCT500'): Mutasi
    {
        $this->masukSebagai('depo.igd');
        $this->post(route('mutasi.store'), [
            'gudang_asal' => $this->gudang('Gudang Utama'),
            'item' => [['id_obat' => $this->obat($kode), 'jumlah' => $jumlah]],
        ])->assertRedirect();

        return Mutasi::latest('id_mutasi')->first();
    }

    private function setujuiDanKirim(Mutasi $m): void
    {
        $this->masukSebagai('gudang');
        $this->post(route('mutasi.setujui', $m))->assertSessionHasNoErrors();
        foreach ($m->fresh()->detail()->with('batch')->get() as $d) {
            $this->post(route('mutasi.scan-kirim', $m), ['kode' => $d->batch->kodeLabel()])->assertSessionHas('sukses');
        }
        $this->post(route('mutasi.kirim', $m))->assertSessionHasNoErrors();
    }

    #[Group('tabel-3.8')]
    public function test_no6_alur_lengkap_stok_asal_berkurang_dan_stok_depo_bertambah(): void
    {
        $pct = $this->obat('SIM-PCT500');
        $utamaAwal = $this->stokGudang($pct, 'Gudang Utama');

        $m = $this->ajukan(50);
        $this->assertSame('diajukan', $m->status);

        $this->setujuiDanKirim($m);
        $m->refresh();
        $this->assertSame('dikirim', $m->status);
        $this->assertSame($utamaAwal - 50, $this->stokGudang($pct, 'Gudang Utama'));
        // FEFO: batch merah (40) dulu, lalu kuning (10).
        $this->assertSame([40, 10], $m->detail()->orderBy('id_detail_mutasi')->pluck('jumlah_dikirim')->all());

        $this->masukSebagai('depo.igd');
        $terima = $m->detail->mapWithKeys(fn ($d) => [$d->id_detail_mutasi => ['jumlah_diterima' => $d->jumlah_dikirim, 'rak' => 'RAK-IGD-A-01']])->all();
        $this->post(route('mutasi.terima', $m), ['terima' => $terima])->assertSessionHasNoErrors();

        $m->refresh();
        $this->assertSame('diterima', $m->status);
        $this->assertSame(50, $this->stokGudang($pct, 'Depo IGD'));
        $this->assertNotNull($m->id_pengaju);
        $this->assertNotNull($m->id_penyetuju);
        $this->assertNotNull($m->id_pengirim);
        $this->assertNotNull($m->id_penerima);
    }

    public function test_selisih_penerimaan_dicatat(): void
    {
        $m = $this->ajukan(30);
        $this->setujuiDanKirim($m);
        $d = $m->fresh()->detail->first();

        $this->masukSebagai('depo.igd');
        $this->post(route('mutasi.terima', $m), ['terima' => [$d->id_detail_mutasi => ['jumlah_diterima' => 28, 'rak' => 'RAK-IGD-A-01']]])
            ->assertSessionHasNoErrors();

        $this->assertSame(28, $d->fresh()->jumlah_diterima);
        $this->assertTrue(AuditLog::where('aksi', 'selisih_mutasi')->exists());
        $this->get(route('mutasi.show', $m))->assertSee('selisih 2');
    }

    public function test_stok_asal_tidak_cukup_ditolak_saat_pengajuan(): void
    {
        $this->masukSebagai('depo.igd');

        $this->post(route('mutasi.store'), [
            'gudang_asal' => $this->gudang('Gudang Utama'),
            'item' => [['id_obat' => $this->obat('SIM-INS100'), 'jumlah' => 9999]],
        ])->assertSessionHasErrors('item');

        $this->assertSame(0, Mutasi::count());
    }

    public function test_petugas_depo_tidak_bisa_menyetujui_dan_gudang_lain_tidak_bisa_melihat(): void
    {
        $m = $this->ajukan();

        $this->post(route('mutasi.setujui', $m))->assertForbidden();
        $this->masukSebagai('depo.rajal');
        $this->get(route('mutasi.show', $m))->assertForbidden();
    }

    public function test_kepala_if_bisa_menolak_dengan_alasan(): void
    {
        $m = $this->ajukan();
        $this->masukSebagai('kepalaif');

        $this->post(route('mutasi.tolak', $m), ['alasan' => 'Stok depo masih cukup'])->assertSessionHasNoErrors();

        $this->assertSame('ditolak', $m->fresh()->status);
        $this->assertSame('Stok depo masih cukup', AuditLog::where('aksi', 'mutasi_ditolak')->first()->data_baru['alasan']);
    }

    public function test_kirim_ditolak_sebelum_semua_batch_dipindai_dan_batch_lain_ditolak(): void
    {
        $m = $this->ajukan(50);
        $this->masukSebagai('gudang');
        $this->post(route('mutasi.setujui', $m));

        $this->post(route('mutasi.scan-kirim', $m), ['kode' => Batch::where('no_batch', 'like', 'B0101%')->first()->kodeLabel()])
            ->assertSessionHas('galat');
        $this->post(route('mutasi.kirim', $m))->assertSessionHasErrors('kirim');
        $this->assertSame('disetujui', $m->fresh()->status);
    }

    public function test_terima_di_rak_yang_tidak_sesuai_kondisi_ditolak(): void
    {
        $m = $this->ajukan(5, 'SIM-INS100'); // insulin harus lemari pendingin
        $this->setujuiDanKirim($m);
        $d = $m->fresh()->detail->first();

        $this->masukSebagai('depo.igd');
        $this->post(route('mutasi.terima', $m), ['terima' => [$d->id_detail_mutasi => ['jumlah_diterima' => 5, 'rak' => 'RAK-IGD-A-01']]])
            ->assertSessionHasErrors("terima.{$d->id_detail_mutasi}.rak");
        $this->assertSame('dikirim', $m->fresh()->status);

        $this->post(route('mutasi.terima', $m), ['terima' => [$d->id_detail_mutasi => ['jumlah_diterima' => 5, 'rak' => 'RAK-IGD-K-01']]])
            ->assertSessionHasNoErrors();
        $this->assertSame(5, StokLokasi::where('id_lokasi', LokasiRak::where('kode_barcode_rak', 'RAK-IGD-K-01')->value('id_lokasi'))->sum('jumlah'));
    }

    public function test_halaman_mutasi_bisa_dibuka_tiap_tahap(): void
    {
        $m = $this->ajukan();
        $this->get(route('mutasi.index'))->assertOk()->assertSee('#'.$m->id_mutasi);
        $this->get(route('mutasi.show', $m))->assertOk()->assertSee('Menunggu persetujuan');

        $this->masukSebagai('gudang');
        $this->get(route('mutasi.show', $m))->assertOk()->assertSee('Setujui mutasi');
        $this->post(route('mutasi.setujui', $m));
        $this->get(route('mutasi.show', $m))->assertOk()->assertSee('Ambil &amp; kirim', false);
    }
}
