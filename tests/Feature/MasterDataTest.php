<?php

namespace Tests\Feature;

use App\Models\Gudang;
use App\Models\HargaObat;
use App\Models\Obat;
use App\Models\Pengguna;
use App\Models\Peran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MasterDataTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private function dataObat(array $ubah = []): array
    {
        return array_merge([
            'nama_obat' => 'Ibuprofen 400 mg', 'kode_barcode' => '8992000000123', 'kode_simrs' => 'SIM-IBU400',
            'bentuk_sediaan' => 'tablet', 'golongan' => 'keras', 'kondisi_simpan' => 'suhu_ruang',
            'stok_minimum' => 100, 'is_lasa' => '0', 'is_fornas' => '1',
        ], $ubah);
    }

    public function test_kepala_if_bisa_menambah_obat_dan_gtin_disimpan_14_digit(): void
    {
        $this->masukSebagai('kepalaif');

        $this->post(route('master.obat.store'), $this->dataObat())->assertRedirect(route('master.obat.index'));

        $obat = Obat::where('kode_simrs', 'SIM-IBU400')->first();
        $this->assertSame('08992000000123', $obat->kode_barcode);
        $this->assertTrue($obat->is_fornas);
        $this->assertDatabaseHas('audit_log', ['aksi' => 'tambah', 'tabel' => 'obat']);
    }

    public function test_gtin_dengan_check_digit_salah_ditolak(): void
    {
        $this->masukSebagai('kepalaif');

        $this->post(route('master.obat.store'), $this->dataObat(['kode_barcode' => '8992000000124']))
            ->assertSessionHasErrors('kode_barcode');
    }

    public function test_narkotika_wajib_lemari_khusus(): void
    {
        $this->masukSebagai('kepalaif');

        $this->post(route('master.obat.store'), $this->dataObat(['golongan' => 'narkotika', 'kondisi_simpan' => 'suhu_ruang']))
            ->assertSessionHasErrors('kondisi_simpan');
    }

    public function test_harga_baru_tidak_menimpa_riwayat_dan_langsung_berlaku(): void
    {
        $this->masukSebagai('kepalaif');
        $obat = Obat::where('kode_simrs', 'SIM-PCT500')->first();
        $umum = 1;

        $this->post(route('master.harga.store', $obat), ['id_penjamin' => $umum, 'harga_jual' => 1250, 'berlaku_mulai' => today()->toDateString()])
            ->assertSessionHasNoErrors();

        $this->assertSame(2, HargaObat::where('id_obat', $obat->id_obat)->where('id_penjamin', $umum)->count());
        $this->assertEquals(1250, $obat->hargaBerlaku($umum)->harga_jual);
    }

    public function test_tambah_slot_melanjutkan_nomor_slot_yang_ada(): void
    {
        $this->masukSebagai('admin');
        $gudang = Gudang::where('nama_gudang', 'Gudang Utama')->first();

        $this->post(route('master.gudang.rak.store', $gudang), ['kode_rak' => 'a', 'jumlah_slot' => 2, 'kondisi_simpan' => 'suhu_ruang'])
            ->assertSessionHasNoErrors();

        $slotA = $gudang->lokasi()->where('kode_rak', 'A')->orderBy('kode_slot')->pluck('kode_slot')->all();
        $this->assertSame(['01', '02', '03', '04', '05', '06', '07', '08'], $slotA);
    }

    public function test_petugas_depo_wajib_punya_gudang_dan_sandi_di_hash(): void
    {
        $this->masukSebagai('admin');
        $peranDepo = Peran::where('nama_peran', 'Petugas Depo')->value('id_peran');
        $data = ['nama_lengkap' => 'Petugas Baru', 'username' => 'depo.baru', 'id_peran' => $peranDepo,
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123', 'is_aktif' => '1'];

        $this->post(route('master.pengguna.store'), $data)->assertSessionHasErrors('id_gudang');

        $this->post(route('master.pengguna.store'), [...$data, 'id_gudang' => 3])->assertRedirect(route('master.pengguna.index'));
        $baru = Pengguna::where('username', 'depo.baru')->first();
        $this->assertTrue(Hash::check('rahasia123', $baru->password_hash));
    }

    public function test_admin_tidak_bisa_menonaktifkan_dirinya_sendiri(): void
    {
        $admin = $this->masukSebagai('admin');

        $this->put(route('master.pengguna.update', $admin), [
            'nama_lengkap' => $admin->nama_lengkap, 'username' => 'admin', 'id_peran' => $admin->id_peran, 'is_aktif' => '0',
        ])->assertSessionHas('galat');

        $this->assertTrue($admin->fresh()->is_aktif);
    }

    public function test_peran_non_master_tidak_bisa_membuka_master(): void
    {
        $this->masukSebagai('gudang');

        $this->get(route('master.obat.index'))->assertForbidden();
        $this->get(route('master.pengguna.index'))->assertForbidden();
        $this->post(route('master.obat.store'), $this->dataObat())->assertForbidden();
    }

    public function test_halaman_master_dan_label_bisa_dibuka(): void
    {
        $this->masukSebagai('admin');
        $gudang = Gudang::first();

        foreach ([route('master.obat.index'), route('master.obat.create'), route('master.obat.barcode-uji'),
            route('master.harga.index'), route('master.harga.show', Obat::first()), route('master.gudang.index'),
            route('master.gudang.show', $gudang), route('master.gudang.label', $gudang), route('master.supplier.index'),
            route('master.pengguna.index'), route('master.pengguna.create')] as $url) {
            $this->get($url)->assertOk();
        }
    }
}
