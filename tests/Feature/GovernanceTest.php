<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Obat;
use App\Models\Pengguna;
use Illuminate\Database\Eloquent\MassAssignmentException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/** Login, RBAC (Tabel 3.5), dan audit trail (skenario Tabel 3.8 no. 7). */
class GovernanceTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_tamu_diarahkan_ke_halaman_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_login_berhasil_dan_tercatat_di_audit_trail(): void
    {
        $this->post('/login', ['username' => 'admin', 'password' => 'password'])
            ->assertRedirect('/dashboard');

        $this->assertAuthenticated();
        $this->assertDatabaseHas('audit_log', ['aksi' => 'login']);
    }

    public function test_login_gagal_ditolak_dan_tercatat(): void
    {
        $this->post('/login', ['username' => 'admin', 'password' => 'salah'])
            ->assertSessionHasErrors('username');

        $this->assertGuest();
        $this->assertDatabaseHas('audit_log', ['aksi' => 'login_gagal']);
    }

    #[Group('tabel-3.8')]
    public function test_no7_petugas_depo_membuka_kelola_pengguna_ditolak_dan_tercatat(): void
    {
        $this->masukSebagai('depo.rajal');

        $this->get('/master/pengguna')->assertForbidden();

        $log = AuditLog::where('aksi', 'akses_ditolak')->first();
        $this->assertNotNull($log);
        $this->assertSame('kelola_pengguna', $log->data_baru['fitur']);
    }

    public function test_admin_boleh_membuka_kelola_pengguna(): void
    {
        $this->masukSebagai('admin');

        $this->get('/master/pengguna')->assertOk();
    }

    public function test_dashboard_petugas_depo_hanya_menampilkan_gudangnya(): void
    {
        $this->masukSebagai('depo.rajal');

        $this->get('/dashboard')
            ->assertOk()
            ->assertSee('Depo Rawat Jalan')
            ->assertSee('B010126')       // batch yang ada di depo rawat jalan
            ->assertDontSee('B020126');  // batch amoxicillin hanya di gudang utama
    }

    public function test_audit_log_tidak_bisa_diubah_atau_dihapus(): void
    {
        $log = AuditLog::catat('uji');

        $this->expectException(LogicException::class);
        $log->update(['aksi' => 'diubah']);
    }

    public function test_akun_nonaktif_tidak_bisa_login(): void
    {
        $this->post('/login', ['username' => 'mantan.staf', 'password' => 'password'])
            ->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_perubahan_data_tercatat_otomatis_dengan_nilai_lama_dan_baru(): void
    {
        $this->masukSebagai('admin');
        $obat = Obat::where('kode_simrs', 'SIM-PCT500')->first();

        $obat->update(['stok_minimum' => 500]);

        $log = AuditLog::where('aksi', 'ubah')->where('tabel', 'obat')->latest('id_log')->first();
        $this->assertSame(300, $log->data_lama['stok_minimum']);
        $this->assertSame(500, $log->data_baru['stok_minimum']);
        $this->assertSame(Pengguna::where('username', 'admin')->value('id_pengguna'), $log->id_pengguna);
    }

    public function test_kata_sandi_tidak_pernah_tercatat_di_audit_log(): void
    {
        $this->masukSebagai('admin');
        $pengguna = Pengguna::where('username', 'depo.igd')->first();

        $pengguna->update(['password_hash' => 'rahasiaBaru123']);

        $log = AuditLog::where('tabel', 'pengguna')->where('aksi', 'ubah')->latest('id_log')->first();
        $this->assertSame('***', $log->data_baru['password_hash']);
        $this->assertStringNotContainsString('rahasiaBaru123', json_encode($log->data_baru));
    }

    public function test_kolom_di_luar_fillable_ditolak(): void
    {
        $this->expectException(MassAssignmentException::class);
        Obat::first()->fill(['id_obat' => 999, 'nama_obat' => 'x']);
    }

    public function test_login_terkunci_setelah_5_kali_gagal_tapi_login_berhasil_tidak_dihitung(): void
    {
        // Login berhasil berkali-kali (mis. ganti akun saat demo) tidak boleh mengunci.
        for ($i = 0; $i < 7; $i++) {
            $this->post('/login', ['username' => 'admin', 'password' => 'password'])->assertRedirect('/dashboard');
            $this->post('/logout');
        }

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['username' => 'gudang', 'password' => 'salah']);
        }
        $this->post('/login', ['username' => 'gudang', 'password' => 'password'])
            ->assertSessionHasErrors(['username' => 'Terlalu banyak percobaan gagal. Coba lagi dalam 60 detik.']);
        $this->assertGuest();
    }

    public function test_dashboard_depo_hanya_menilai_stok_minimum_obat_yang_ada_di_depo(): void
    {
        $this->masukSebagai('depo.rajal');

        $respon = $this->get('/dashboard')->assertOk();
        $minimum = $respon->viewData('dibawahMinimum')->pluck('obat.nama_obat')->all();

        $this->assertSame(['Paracetamol 500 mg'], $minimum); // 50 dari minimum 300
    }
}
