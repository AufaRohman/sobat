<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Kelompok GOVERNANCE (Tabel 3.4): Peran, Pengguna, Audit_Log
 * + tabel Gudang (dibutuhkan Pengguna.id_gudang) dan sessions (bawaan Laravel).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('peran', function (Blueprint $table) {
            $table->id('id_peran');
            $table->string('nama_peran', 50)->unique();
            $table->timestamps();
        });

        Schema::create('gudang', function (Blueprint $table) {
            $table->id('id_gudang');
            $table->string('nama_gudang', 100)->unique();
            $table->string('jenis', 30); // utama | depo
            $table->timestamps();
        });

        Schema::create('pengguna', function (Blueprint $table) {
            $table->id('id_pengguna');
            $table->foreignId('id_peran')->constrained('peran', 'id_peran');
            // Null untuk peran yang tidak terikat satu gudang (Admin, Kepala IF, Manajemen).
            $table->foreignId('id_gudang')->nullable()->constrained('gudang', 'id_gudang');
            $table->string('username', 50)->unique();
            $table->string('nama_lengkap', 100);                 // K8
            $table->string('password_hash');
            $table->boolean('is_aktif')->default(true);         // K8: dinonaktifkan, bukan dihapus
            $table->timestamps();
        });

        // Append-only: aplikasi tidak pernah UPDATE/DELETE tabel ini (lihat App\Models\AuditLog).
        Schema::create('audit_log', function (Blueprint $table) {
            $table->id('id_log');
            $table->foreignId('id_pengguna')->nullable()->constrained('pengguna', 'id_pengguna');
            $table->dateTime('waktu')->useCurrent()->index();
            $table->string('aksi', 50)->index();
            $table->string('tabel', 50)->nullable();
            $table->json('data_lama')->nullable();
            $table->json('data_baru')->nullable();
            $table->string('ip_address', 45)->nullable();
        });

        // Append-only juga di level database (MySQL/MariaDB): UPDATE/DELETE ditolak trigger.
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::unprepared("CREATE TRIGGER audit_log_no_update BEFORE UPDATE ON audit_log FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'audit_log append-only'");
            DB::unprepared("CREATE TRIGGER audit_log_no_delete BEFORE DELETE ON audit_log FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'audit_log append-only'");
        }

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('audit_log');
        Schema::dropIfExists('pengguna');
        Schema::dropIfExists('gudang');
        Schema::dropIfExists('peran');
    }
};
