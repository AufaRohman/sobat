# Bahan Diskusi Tim: ERD & Alur SOBAT

> **Status:** sudah didiskusikan 19 Nov 2026. Keputusannya ada di `docs/RENCANA.md` bagian 1 (K1–K9).

Hasil membandingkan **ERD (Gambar 3.4)** dengan **alur kerja di Bab 3**. Setiap poin berisi fitur yang
dijanjikan proposal tetapi belum punya tempat di basis data, atau keputusan yang belum diambil.
Sebaiknya diputuskan **sebelum finalisasi ERD (Pekan 11)** karena dosen kemungkinan akan menanyakannya.

Status kolom "Di kode sekarang": apa yang sudah dibuat di project `sobat/` agar tetap jalan.
Semua masih bisa diubah sesuai keputusan tim.

## A. Fitur di proposal yang belum punya tabel/kolom

| # | Temuan | Rujukan proposal | Usulan | Di kode sekarang |
|---|---|---|---|---|
| A1 | **Override FEFO** wajib disetujui Kepala IF *disertai alasan*, tetapi ERD tidak menyimpan siapa yang menyetujui dan alasannya | 3.2.2 paragraf akhir | Tambah tabel `override_fefo` (id_pengambilan, id_pengaju, id_penyetuju, alasan, waktu) **atau** kolom `id_penyetuju` + `alasan_override` di `pengambilan` | `pengambilan.hasil_scan` bisa bernilai `override`, belum ada kolom alasan |
| A2 | **Log integrasi**: data SIMRS yang gagal validasi "dicatat pada log integrasi" | 3.5, skenario uji no. 9 | Tabel `log_integrasi` (waktu, arah, payload JSON, status, pesan_error) | Belum ada |
| A3 | **Stok minimum / reorder point** untuk notifikasi pengadaan | 3.2.4 | Kolom `stok_minimum` di `obat` (sederhana) atau tabel `stok_minimum` per obat per gudang (lebih tepat karena kebutuhan tiap depo beda) | Belum ada |
| A4 | Lokasi disebut **Gudang – Rak – Slot**, tetapi `Lokasi_Rak` hanya punya `kode_rak` | 3.2.1 langkah 5, 3.2.2 langkah 3 | Tambah kolom `kode_slot`, atau sepakati `kode_rak` berformat `A1-03` (rak A1 slot 03) | Hanya `kode_rak` |
| A5 | **Stock opname** dan selisihnya | 3.2.4 | Minimal: catat selisih di `kartu_stok` dengan `jenis_transaksi = 'penyesuaian'`. Lebih rapi: tabel `stok_opname` + `detail_stok_opname` | Jenis `penyesuaian` disiapkan di komentar |
| A6 | **Tingkat kepatuhan FEFO** = scan ACC ÷ total percobaan scan (rumus final: E1). Dari mana angka "scan gagal" diambil? | 3.2.4 | Putuskan: scan gagal disimpan di `pengambilan` (jumlah 0, hasil_scan `gagal`) **atau** dihitung dari `audit_log` | Belum diputuskan |

## B. Kolom yang sebaiknya ditambah

| # | Tabel | Masalah | Usulan |
|---|---|---|---|
| B1 | `kartu_stok` | Tidak ada **waktu**, **pengguna**, dan **referensi transaksi** (penerimaan/pengambilan/mutasi mana). Kartu stok tanpa tanggal tidak bisa dipakai | Tambah `waktu`, `id_pengguna`, `ref_tipe` + `ref_id`. *Di kode: `created_at` sudah ditambahkan sebagai waktu* |
| B2 | `mutasi` | Tidak tercatat siapa yang mengajukan, menyetujui, mengirim, menerima, dan kapan (Tabel 3.2 punya 4 pelaku) | Tambah `id_pengaju`, `id_penyetuju`, `tgl_diajukan`, `tgl_dikirim`, `tgl_diterima` |
| B3 | `penerimaan` | Tidak tercatat staf yang menerima | Tambah `id_pengguna` |
| B4 | `pengguna` | Tidak ada nama lengkap dan **status aktif**. Akun pegawai yang keluar tidak boleh dihapus karena dirujuk `audit_log` | Tambah `nama_lengkap`, `is_aktif` |
| B5 | Semua tabel | ERD tidak punya `created_at`/`updated_at` | *Di kode: sudah ditambahkan (standar Laravel)*. Cantumkan di ERD final sebagai metadata administratif (Tabel 2.1) |

## C. Keputusan desain yang perlu disepakati

1. **Permintaan dari depo vs Mutasi**: proposal menyebut permintaan bisa "dari depo farmasi (permintaan stok)" (3.2.2), tetapi depo yang minta stok ke gudang utama juga dijelaskan sebagai **Mutasi** (3.2.3). Ini dua jalur untuk hal yang sama. **Usulan:** `permintaan` khusus resep pasien dari SIMRS/depo ke pasien, sedangkan perpindahan stok antargudang selalu lewat `mutasi`.
2. **Status "Terkunci"**: dihitung otomatis dari tanggal (seperti di kode sekarang) atau disimpan di `batch.status`? **Usulan:** tetap dihitung saat ditampilkan, plus *scheduler* harian yang mengubah `batch.status` menjadi `karantina` agar laporan pemusnahan mudah.
3. **Audit_Log append-only di level database.** Proposal menyebut akun aplikasi hanya boleh INSERT. Laravel memakai satu akun DB, jadi cara paling sederhana adalah trigger MySQL:
   ```sql
   CREATE TRIGGER audit_log_no_update BEFORE UPDATE ON audit_log
   FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'audit_log append-only';
   CREATE TRIGGER audit_log_no_delete BEFORE DELETE ON audit_log
   FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'audit_log append-only';
   ```
   *Di kode: lapisan aplikasi sudah menolak update/delete (`App\Models\AuditLog`); trigger dibuat oleh migrasi, hanya di MySQL/MariaDB.*
4. **Klaim 3NF**: `stok_lokasi.jumlah` dan `kartu_stok.saldo_akhir` sebenarnya nilai turunan (bisa dihitung dari riwayat transaksi). Siapkan jawaban: ini **denormalisasi yang disengaja** demi kecepatan baca dan sesuai praktik kartu stok farmasi. Keduanya selalu diubah dalam satu transaksi DB.
5. **Nama kolom `is_formas`** di ERD kemungkinan maksudnya **Fornas** (Formularium Nasional). *Di kode: dinamai `is_fornas`.* Perbaiki di ERD final.
6. **Satu pengguna satu gudang?** `pengguna.id_gudang` hanya satu. Kalau ada petugas yang bergantian jaga depo rawat jalan dan IGD, perlu tabel `pengguna_gudang`.
7. **Pemetaan ke FHIR** (untuk menjawab pertanyaan dosen): `obat` ≈ *Medication*, `permintaan` + `detail_permintaan` ≈ *MedicationRequest*, `pengambilan` ≈ *MedicationDispense*.

## D. Yang sudah sesuai proposal (tidak perlu diubah)

- Obat dipisah dari Batch (dasar FEFO Engine). Stok dicatat per batch per rak.
- Harga dipisah per penjamin dengan `berlaku_mulai`, dan harga transaksi dibekukan di `pengambilan.harga_satuan`.
- Data pasien hanya `no_rm` (prinsip minimisasi data UU PDP).
- Matriks RBAC Tabel 3.5 sudah konsisten dengan modul.

## E. Keputusan Hari 4 (diambil saat membangun, boleh direvisi tim)

| # | Topik | Keputusan | Alasan |
|---|---|---|---|
| E1 | Kepatuhan FEFO (A6) | Kepatuhan = ACC ÷ (ACC + gagal). Scan gagal dihitung dari `audit_log` aksi `scan_gagal`; scan berhasil dari `pengambilan` dengan `hasil_scan = acc`. Pengecualian Kepala IF (`override`) ditampilkan terpisah, tidak masuk persentase | Tanpa tabel baru. Satu scan ACC yang diambil dari dua rak tercatat dua baris pengambilan (jarang terjadi) |
| E2 | Saldo di kartu stok | `saldo_akhir` = sisa batch di **rak itu** setelah transaksi, bukan total obat | Sesuai struktur kartu_stok (per batch per lokasi) |
| E3 | Cakupan gudang | Pengguna yang punya `id_gudang` (staf gudang, petugas depo) dikunci ke gudangnya di kartu stok; filter gudang dari URL diabaikan | Sama dengan aturan dashboard |
| E4 | Token SIMRS | Satu token statis di `.env` (`SIMRS_TOKEN`), ditampilkan di halaman Admin. Token kosong = API menolak semua | Paling sederhana untuk simulasi. Produksi: token per sistem + rotasi (mis. Laravel Sanctum) |
| E5 | Gudang tujuan resep SIMRS | Dikirim SIMRS sebagai **nama gudang** (`gudang`), mis. `Depo Rawat Jalan` | Tabel gudang belum punya kode untuk sistem luar |
| E6 | Validasi SIMRS | Satu kode obat tidak dikenal → seluruh resep ditolak, tidak ada yang masuk antrean | Resep satu kesatuan; mencegah resep diserahkan tidak lengkap |
| E7 | Ekspor CSV | Pemisah titik koma + BOM UTF-8 | Excel berbahasa Indonesia membaca koma sebagai desimal |
