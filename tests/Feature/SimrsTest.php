<?php

namespace Tests\Feature;

use App\Models\LogIntegrasi;
use App\Models\Permintaan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/** Simulasi integrasi SIMRS (3.5, K6) + skenario uji Tabel 3.8 no. 9. */
class SimrsTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private const TOKEN = 'token-uji-simrs';

    protected function setUp(): void
    {
        parent::setUp();
        config(['sobat.simrs_token' => self::TOKEN]);
    }

    private function kirim(array $isi, ?string $token = self::TOKEN)
    {
        return $this->withToken((string) $token)->postJson(route('api.simrs.permintaan'), $isi);
    }

    private function isiValid(array $ubah = []): array
    {
        return array_merge(['no_rm' => 'RM-200111', 'penjamin' => 'BPJS', 'gudang' => 'Depo Rawat Jalan',
            'item' => [['kode_simrs' => 'SIM-PCT500', 'jumlah' => 10], ['kode_simrs' => 'SIM-AMX500', 'jumlah' => 6]]], $ubah);
    }

    public function test_data_valid_masuk_antrean_obat_keluar_sumber_simrs(): void
    {
        $res = $this->kirim($this->isiValid())->assertCreated()->assertJson(['status' => 'diterima']);

        $p = Permintaan::with('detail.obat', 'penjamin', 'gudang')->find($res->json('id_permintaan'));
        $this->assertSame('simrs', $p->sumber);
        $this->assertSame('menunggu', $p->status);
        $this->assertSame('BPJS', $p->penjamin->nama_penjamin);
        $this->assertSame('Depo Rawat Jalan', $p->gudang->nama_gudang);
        $this->assertEquals(['SIM-PCT500' => 10, 'SIM-AMX500' => 6], $p->detail->mapWithKeys(fn ($d) => [$d->obat->kode_simrs => $d->jumlah_diminta])->all());
        $this->assertTrue(LogIntegrasi::where('id_permintaan', $p->id_permintaan)->where('arah', 'masuk')->where('status', 'berhasil')->exists());

        $this->masukSebagai('depo.rajal');
        $this->get(route('obat-keluar.index'))->assertSee('RM-200111')->assertSee('Dari SIMRS');
    }

    #[Group('tabel-3.8')]
    public function test_no9_kode_obat_tidak_dikenal_ditolak_tidak_masuk_antrean_dan_tercatat_di_log_integrasi(): void
    {
        $jumlahPermintaan = Permintaan::count();
        $isi = $this->isiValid(['item' => [['kode_simrs' => 'SIM-PCT500', 'jumlah' => 10], ['kode_simrs' => 'SIM-TIDAKADA', 'jumlah' => 5]]]);

        $this->kirim($isi)->assertUnprocessable()
            ->assertJson(['status' => 'ditolak', 'rincian' => ['kode_tidak_dikenal' => ['SIM-TIDAKADA']]]);

        $this->assertSame($jumlahPermintaan, Permintaan::count()); // tidak ada yang masuk antrean, termasuk item yang valid
        $log = LogIntegrasi::latest('id_log_integrasi')->first();
        $this->assertSame(['masuk', 'gagal', null], [$log->arah, $log->status, $log->id_permintaan]);
        $this->assertStringContainsString('SIM-TIDAKADA', $log->pesan_error);
        $this->assertSame('RM-200111', $log->payload['no_rm']);
    }

    public function test_token_salah_atau_kosong_ditolak(): void
    {
        $this->kirim($this->isiValid(), 'token-palsu')->assertUnauthorized();
        $this->kirim($this->isiValid(), null)->assertUnauthorized();

        config(['sobat.simrs_token' => null]); // token belum diatur: semua ditolak
        $this->kirim($this->isiValid(), '')->assertUnauthorized();

        $this->assertSame(3, LogIntegrasi::where('status', 'gagal')->count());
        $this->assertSame(0, Permintaan::where('no_rm', 'RM-200111')->count());
    }

    public function test_isi_tidak_lengkap_ditolak_dengan_pesan_validasi(): void
    {
        $this->kirim($this->isiValid(['no_rm' => '']))->assertUnprocessable()->assertJsonPath('rincian.no_rm.0', fn ($m) => $m !== '');
        $this->kirim($this->isiValid(['penjamin' => 'Asuransi X']))->assertUnprocessable();
        $this->kirim($this->isiValid(['item' => []]))->assertUnprocessable();
        $this->kirim($this->isiValid(['item' => [['kode_simrs' => 'SIM-PCT500', 'jumlah' => 0]]]))->assertUnprocessable();

        $this->assertSame(0, Permintaan::where('no_rm', 'RM-200111')->count());
        $this->assertSame(4, LogIntegrasi::where('status', 'gagal')->count());
    }

    public function test_halaman_admin_menampilkan_token_dan_log(): void
    {
        $this->kirim($this->isiValid(['item' => [['kode_simrs' => 'SIM-XYZ', 'jumlah' => 1]]]));

        $this->masukSebagai('admin');
        $this->get(route('simrs.index'))->assertOk()
            ->assertSee(self::TOKEN)->assertSee('Kode obat tidak dikenal: SIM-XYZ')->assertSee('/api/simrs/permintaan');

        $this->masukSebagai('kepalaif');
        $this->get(route('simrs.index'))->assertForbidden();
    }
}
