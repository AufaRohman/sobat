<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kelompok STOK dan TRANSAKSI (Tabel 3.4):
 * Penerimaan, Batch, Stok_Lokasi, Kartu_Stok,
 * Permintaan, Detail_Permintaan, Pengambilan, Mutasi, Detail_Mutasi.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penerimaan', function (Blueprint $table) {
            $table->id('id_penerimaan');
            $table->foreignId('id_supplier')->constrained('supplier', 'id_supplier');
            $table->foreignId('id_pengguna')->constrained('pengguna', 'id_pengguna'); // K5: staf penerima
            $table->string('no_faktur', 50);
            $table->date('tgl_terima');
            $table->timestamps();
            $table->unique(['id_supplier', 'no_faktur']);
        });

        Schema::create('batch', function (Blueprint $table) {
            $table->id('id_batch');
            $table->foreignId('id_obat')->constrained('obat', 'id_obat');
            $table->foreignId('id_penerimaan')->constrained('penerimaan', 'id_penerimaan');
            $table->string('no_batch', 50);
            $table->date('tgl_kedaluwarsa')->index();
            $table->dateTime('tgl_masuk');
            $table->decimal('harga_beli', 12, 2);
            $table->string('status', 20)->default('aktif'); // aktif | karantina | dimusnahkan
            $table->timestamps();
            // "Nomor batch tidak boleh ganda" (3.2.1 langkah 4).
            $table->unique(['id_obat', 'no_batch']);
        });

        Schema::create('stok_lokasi', function (Blueprint $table) {
            $table->id('id_stok');
            $table->foreignId('id_batch')->constrained('batch', 'id_batch');
            $table->foreignId('id_lokasi')->constrained('lokasi_rak', 'id_lokasi');
            $table->unsignedInteger('jumlah'); // unsigned: stok tidak boleh negatif
            $table->timestamps();
            $table->unique(['id_batch', 'id_lokasi']);
        });

        Schema::create('kartu_stok', function (Blueprint $table) {
            $table->id('id_kartu');
            $table->foreignId('id_batch')->constrained('batch', 'id_batch');
            $table->foreignId('id_lokasi')->constrained('lokasi_rak', 'id_lokasi');
            $table->string('jenis_transaksi', 30); // masuk | keluar | mutasi_keluar | mutasi_masuk | penyesuaian
            $table->integer('jumlah');             // + masuk, - keluar
            $table->unsignedInteger('saldo_akhir');
            $table->foreignId('id_pengguna')->nullable()->constrained('pengguna', 'id_pengguna'); // K5
            $table->string('keterangan', 150)->nullable(); // mis. no. faktur, no. mutasi, alasan penyesuaian
            $table->timestamps(); // created_at = waktu transaksi
        });

        Schema::create('permintaan', function (Blueprint $table) {
            $table->id('id_permintaan');
            $table->string('sumber', 20);          // depo | simrs
            $table->string('no_rm', 30)->nullable(); // hanya no. rekam medis (minimisasi data pasien)
            $table->foreignId('id_penjamin')->nullable()->constrained('penjamin', 'id_penjamin');
            $table->foreignId('id_gudang')->constrained('gudang', 'id_gudang');
            $table->string('status', 20)->default('menunggu'); // menunggu | diproses | selesai
            $table->timestamps();
        });

        Schema::create('detail_permintaan', function (Blueprint $table) {
            $table->id('id_detail');
            $table->foreignId('id_permintaan')->constrained('permintaan', 'id_permintaan')->cascadeOnDelete();
            $table->foreignId('id_obat')->constrained('obat', 'id_obat');
            $table->unsignedInteger('jumlah_diminta');
            $table->timestamps();
        });

        Schema::create('pengambilan', function (Blueprint $table) {
            $table->id('id_pengambilan');
            $table->foreignId('id_detail')->constrained('detail_permintaan', 'id_detail');
            $table->foreignId('id_batch')->constrained('batch', 'id_batch');
            $table->unsignedInteger('jumlah');
            $table->decimal('harga_satuan', 12, 2); // harga saat transaksi (tidak ikut berubah)
            $table->string('hasil_scan', 20);       // acc | override
            $table->foreignId('id_penyetuju')->nullable()->constrained('pengguna', 'id_pengguna'); // K1
            $table->string('alasan_override', 255)->nullable();                                   // K1
            $table->timestamps();
        });

        Schema::create('mutasi', function (Blueprint $table) {
            $table->id('id_mutasi');
            $table->foreignId('gudang_asal')->constrained('gudang', 'id_gudang');
            $table->foreignId('gudang_tujuan')->constrained('gudang', 'id_gudang');
            $table->string('status', 20)->default('diajukan'); // diajukan | disetujui | ditolak | dikirim | diterima
            // K5: pelaku tiap tahap (Tabel 3.2)
            $table->foreignId('id_pengaju')->constrained('pengguna', 'id_pengguna');
            $table->foreignId('id_penyetuju')->nullable()->constrained('pengguna', 'id_pengguna');
            $table->foreignId('id_pengirim')->nullable()->constrained('pengguna', 'id_pengguna');
            $table->foreignId('id_penerima')->nullable()->constrained('pengguna', 'id_pengguna');
            $table->dateTime('tgl_disetujui')->nullable();
            $table->dateTime('tgl_dikirim')->nullable();
            $table->dateTime('tgl_diterima')->nullable();
            $table->timestamps(); // created_at = tanggal diajukan
        });

        Schema::create('detail_mutasi', function (Blueprint $table) {
            $table->id('id_detail_mutasi');
            $table->foreignId('id_mutasi')->constrained('mutasi', 'id_mutasi')->cascadeOnDelete();
            $table->foreignId('id_batch')->constrained('batch', 'id_batch');
            $table->unsignedInteger('jumlah_dikirim');
            $table->unsignedInteger('jumlah_diterima')->nullable();
            $table->timestamps();
        });

        // K6: pertukaran data dengan SIMRS, termasuk yang gagal validasi (skenario uji no. 9)
        Schema::create('log_integrasi', function (Blueprint $table) {
            $table->id('id_log_integrasi');
            $table->dateTime('waktu')->useCurrent()->index();
            $table->string('arah', 20);            // masuk (SIMRS→SOBAT) | keluar (SOBAT→SIMRS)
            $table->json('payload');
            $table->string('status', 20);          // berhasil | gagal
            $table->string('pesan_error', 255)->nullable();
            $table->foreignId('id_permintaan')->nullable()->constrained('permintaan', 'id_permintaan');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('log_integrasi');
        Schema::dropIfExists('detail_mutasi');
        Schema::dropIfExists('mutasi');
        Schema::dropIfExists('pengambilan');
        Schema::dropIfExists('detail_permintaan');
        Schema::dropIfExists('permintaan');
        Schema::dropIfExists('kartu_stok');
        Schema::dropIfExists('stok_lokasi');
        Schema::dropIfExists('batch');
        Schema::dropIfExists('penerimaan');
    }
};
