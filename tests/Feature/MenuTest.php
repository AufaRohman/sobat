<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Menu samping & halaman mengikuti matriks hak akses Tabel 3.5. */
class MenuTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_menu_petugas_depo_sesuai_perannya(): void
    {
        $this->masukSebagai('depo.rajal');

        $this->get('/dashboard')->assertOk()
            ->assertSee('Obat Keluar')->assertSee('Mutasi')->assertSee('Stock Opname')
            ->assertDontSee('Obat Masuk')->assertDontSee('Audit Trail')->assertDontSee('Master Data');
    }

    public function test_menu_admin_berisi_master_dan_audit_tanpa_transaksi(): void
    {
        $this->masukSebagai('admin');

        $this->get('/dashboard')->assertOk()
            ->assertSee('Pengguna')->assertSee('Audit Trail')->assertSee('Integrasi SIMRS')
            ->assertDontSee('Obat Masuk')->assertDontSee('Obat Keluar');
    }

    public function test_manajemen_hanya_melihat_dashboard_dan_laporan(): void
    {
        $this->masukSebagai('manajemen');

        $this->get('/laporan')->assertOk();
        $this->get('/obat-masuk')->assertForbidden();
        $this->get('/master/obat')->assertForbidden();
    }

    public function test_mutasi_bisa_dibuka_pengaju_maupun_penyetuju(): void
    {
        $this->masukSebagai('depo.rajal');
        $this->get('/mutasi')->assertOk();

        $this->masukSebagai('gudang');
        $this->get('/mutasi')->assertOk();

        $this->masukSebagai('manajemen');
        $this->get('/mutasi')->assertForbidden();
    }

    public function test_semua_menu_setiap_peran_bisa_dibuka(): void
    {
        foreach (['admin', 'kepalaif', 'gudang', 'depo.rajal', 'manajemen'] as $username) {
            $pengguna = $this->masukSebagai($username);
            foreach ($pengguna->menu() as $items) {
                foreach ($items as $item) {
                    $this->get(route($item['route']))->assertOk();
                }
            }
        }
    }
}
