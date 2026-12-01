<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kelompok MASTER (Tabel 3.4): Obat, Supplier, Penjamin, Harga_Obat, Lokasi_Rak.
 * (Gudang dibuat di migration governance karena dirujuk Pengguna.)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('supplier', function (Blueprint $table) {
            $table->id('id_supplier');
            $table->string('nama_supplier', 150);
            $table->timestamps();
        });

        Schema::create('penjamin', function (Blueprint $table) {
            $table->id('id_penjamin');
            $table->string('nama_penjamin', 50)->unique(); // Umum, BPJS
            $table->timestamps();
        });

        Schema::create('obat', function (Blueprint $table) {
            $table->id('id_obat');
            $table->string('kode_barcode', 50)->unique(); // GTIN dari barcode kemasan
            $table->string('kode_simrs', 50)->nullable()->unique(); // pemetaan kode obat SIMRS
            $table->string('nama_obat', 150);
            $table->string('bentuk_sediaan', 50);      // tablet, kapsul, sirup, injeksi, ...
            $table->string('golongan', 50);            // bebas, keras, narkotika, psikotropika, ...
            $table->string('kondisi_simpan', 50);      // suhu_ruang | lemari_pendingin | lemari_khusus
            $table->boolean('is_lasa')->default(false);   // Look Alike Sound Alike
            $table->boolean('is_fornas')->default(false); // masuk Formularium Nasional (BPJS)
            $table->unsignedInteger('stok_minimum')->default(0); // K4: reorder point
            $table->timestamps();
        });

        Schema::create('harga_obat', function (Blueprint $table) {
            $table->id('id_harga');
            $table->foreignId('id_obat')->constrained('obat', 'id_obat');
            $table->foreignId('id_penjamin')->constrained('penjamin', 'id_penjamin');
            $table->decimal('harga_jual', 12, 2);
            $table->date('berlaku_mulai');
            $table->timestamps();
            // Riwayat harga disimpan: satu harga per obat-penjamin-tanggal.
            $table->unique(['id_obat', 'id_penjamin', 'berlaku_mulai']);
        });

        Schema::create('lokasi_rak', function (Blueprint $table) {
            $table->id('id_lokasi');
            $table->foreignId('id_gudang')->constrained('gudang', 'id_gudang');
            $table->string('kode_rak', 30);
            $table->string('kode_slot', 10);                    // K4: Gudang – Rak – Slot
            $table->string('kode_barcode_rak', 50)->unique();
            $table->string('kondisi_simpan', 50);
            $table->timestamps();
            $table->unique(['id_gudang', 'kode_rak', 'kode_slot']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lokasi_rak');
        Schema::dropIfExists('harga_obat');
        Schema::dropIfExists('obat');
        Schema::dropIfExists('penjamin');
        Schema::dropIfExists('supplier');
    }
};
