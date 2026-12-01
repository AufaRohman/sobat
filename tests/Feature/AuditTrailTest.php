<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Pengguna;
use App\Models\Supplier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Halaman audit trail (3.4): filter, nilai sebelum/sesudah, hanya baca. */
class AuditTrailTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_admin_melihat_nilai_sebelum_dan_sesudah(): void
    {
        $admin = $this->masukSebagai('admin');
        $s = Supplier::first();
        $namaLama = $s->nama_supplier;
        $s->update(['nama_supplier' => 'PT Nama Baru Sekali']);

        $this->get(route('audit.index', ['aksi' => 'ubah', 'tabel' => 'supplier', 'id_pengguna' => $admin->id_pengguna]))->assertOk()
            ->assertSee('PT Nama Baru Sekali')
            ->assertSee($namaLama)
            ->assertViewHas('log', fn ($log) => $log->total() === 1);
    }

    public function test_filter_aksi_dan_tanggal(): void
    {
        $this->masukSebagai('kepalaif');
        AuditLog::catat('scan_gagal', 'pengambilan', null, ['alasan' => 'Batch salah urutan']);

        $this->get(route('audit.index', ['aksi' => 'scan_gagal']))->assertOk()->assertSee('Batch salah urutan')
            ->assertViewHas('log', fn ($log) => $log->every(fn ($l) => $l->aksi === 'scan_gagal'));
        $this->get(route('audit.index', ['aksi' => 'scan_gagal', 'sampai' => today()->subDay()->toDateString()]))
            ->assertOk()->assertSee('Tidak ada catatan');
    }

    public function test_kata_sandi_tidak_tampil(): void
    {
        $this->masukSebagai('admin');
        Pengguna::where('username', 'manajemen')->first()->update(['password_hash' => 'rahasia-baru-123']);

        $this->get(route('audit.index', ['tabel' => 'pengguna']))->assertOk()->assertSee('***')->assertDontSee('rahasia-baru-123');
    }

    public function test_hanya_admin_dan_kepala_if_dan_tidak_ada_rute_ubah(): void
    {
        foreach (['gudang', 'depo.rajal', 'manajemen'] as $u) {
            $this->masukSebagai($u);
            $this->get(route('audit.index'))->assertForbidden();
        }
        $this->masukSebagai('admin');
        $this->post('/audit-trail')->assertStatus(405);
        $this->delete('/audit-trail')->assertStatus(405);
    }
}
