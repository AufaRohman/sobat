# SOBAT: Hospital Pharmacy Inventory System (FEFO + Barcode)

> **EN:** A web app for hospital pharmacy inventory that enforces **FEFO/FIFO** (First Expired, First Out) dispensing, **GS1 barcode** verification, role-based access, and an append-only audit trail, so expired medicines are not wasted and every stock movement is traceable. Built with Laravel 13, MySQL 8, Tailwind CSS 4. 103 automated tests.
>
> Course project (Data Management), Medical Technology, ITS, 2026. Team of 4 (Group 3C).
> **My role:** Team lead (Group 3C). Coordinated the team and contributed across the whole stack: database design, Laravel backend (FEFO engine, GS1 barcode verification, audit trail, tests), and the Tailwind UI.

**Why it matters:** obat kedaluwarsa yang terselip di gudang adalah kerugian biaya sekaligus risiko keselamatan pasien. SOBAT memastikan obat dengan tanggal kedaluwarsa terdekat selalu keluar lebih dulu, dan setiap pengecualian harus disetujui serta tercatat.

## Screenshots

| Login | Dashboard: stock and expiry monitoring (FEFO) |
|---|---|
| ![Login](docs/screenshots/01-login.jpg) | ![Dashboard](docs/screenshots/02-dashboard.jpg) |
| **Stock card: every movement per batch and rack** | **Audit trail: append-only, cannot be edited or deleted** |
| ![Kartu stok](docs/screenshots/03-kartu-stok.jpg) | ![Audit trail](docs/screenshots/04-audit-trail.jpg) |

## Ringkasan (ID)

Aplikasi web pengelolaan obat rumah sakit dengan prinsip **FEFO/FIFO**, verifikasi **barcode**, dan **data governance**.
Project mata kuliah. Kelompok 3 C, Teknologi Kedokteran, FKK ITS 2026.

Stack: **Laravel 13 (PHP 8.3+) · MySQL 8 · Blade + Tailwind CSS 4 · Vite**

## Status pengerjaan

| Bagian (Timeline Tabel 3.9) | Status |
|---|---|
| Basis data sesuai ERD + revisi K1–K8 (19 tabel) + data dummy | ✅ |
| Login username + kata sandi, akun nonaktif ditolak, sesi 30 menit, kunci setelah 5x gagal | ✅ |
| RBAC sesuai Tabel 3.5 + menu samping per peran | ✅ |
| Audit trail otomatis (semua tambah/ubah/hapus + login + akses ditolak), append-only (model; di MySQL/MariaDB juga trigger database) | ✅ |
| FEFO Engine: rekomendasi batch + verifikasi scan K3 (`app/Services/FefoEngine.php`) | ✅ |
| Pembaca barcode GS1 / EAN / label batch / label rak (`app/Services/PembacaBarcode.php`) | ✅ |
| Dashboard monitoring stok & indikator kedaluwarsa (Tabel 3.3) | ✅ |
| Master data: obat (validasi GTIN), harga + riwayat, gudang & rak/slot, supplier, pengguna (aktif/nonaktif) | ✅ |
| Obat Masuk: scan GS1, validasi, rekomendasi lokasi (suhu, lemari khusus, LASA), scan rak, label batch | ✅ |
| Cetak label rak, label batch, barcode uji kemasan; scan via kamera HP/laptop | ✅ |
| Obat Keluar: antrean resep, petunjuk FEFO, scan ACC/SCAN GAGAL, harga per penjamin, pengecualian dengan persetujuan Kepala IF | ✅ |
| Mutasi antargudang: diajukan → disetujui/ditolak → dikirim (scan) → diterima (scan rak, selisih) | ✅ |
| Stock opname per rak (penyesuaian di kartu stok, daftar batch yang dilewati saat pengecualian) | ✅ |
| Kartu stok per obat/batch/gudang/tanggal (staf & depo hanya gudangnya) | ✅ |
| Laporan: nilai persediaan, kedaluwarsa, pemakaian per penjamin, kepatuhan FEFO + ekspor CSV | ✅ |
| Halaman audit trail (hanya baca, filter aksi/pengguna/tabel/tanggal, nilai sebelum & sesudah) | ✅ |
| Integrasi SIMRS (API simulasi + token + log integrasi) | ✅ |

## Cara menjalankan

Kebutuhan: PHP 8.3+, Composer, Node.js 20+, dan MySQL 8 atau SQLite. Daftar lengkap ada di `docs/PANDUAN-TIM.md`.

```bash
git clone <url-repo>
cd sobat
composer install
npm install
cp .env.example .env        # Windows: copy .env.example .env
php artisan key:generate
```

Buat database kosong bernama `sobat` di MySQL (lewat HeidiSQL/phpMyAdmin), sesuaikan `DB_USERNAME`/`DB_PASSWORD` di `.env`, lalu:

```bash
php artisan migrate:fresh --seed
npm run build
php artisan serve
```

Buka http://127.0.0.1:8000.

> **Tanpa MySQL?** Di `.env` ganti `DB_CONNECTION=sqlite` dan hapus baris `DB_HOST` s.d. `DB_PASSWORD`. Laravel akan memakai file `database/database.sqlite`.
>
> **Pakai Docker?** `docker compose up -d` menyalakan MySQL 8 (user/password: `sobat`/`sobat`).

### Akun dummy (kata sandi semua: `password`)

| Username | Peran | Gudang |
|---|---|---|
| `admin` | Admin | – |
| `kepalaif` | Kepala Instalasi Farmasi | – |
| `gudang` | Staf Gudang | Gudang Utama |
| `depo.rajal` | Petugas Depo | Depo Rawat Jalan |
| `depo.igd` | Petugas Depo | Depo IGD |
| `manajemen` | Manajemen | – |
| `mantan.staf` | Staf Gudang (**nonaktif**, untuk uji login ditolak) | Gudang Utama |

## Uji coba tanpa kemasan obat asli

1. Login `admin` → **Master Obat** → **Barcode uji kemasan** → Cetak (atau tampilkan di layar HP lain).
2. Login `gudang` → **Obat Masuk** → **Penerimaan baru** → pindai barcode dengan scanner USB atau tombol kamera.
3. Untuk konfirmasi rak, cetak label dari **Gudang & Rak** → pilih gudang → **Cetak label rak**, atau ketik kodenya (mis. `RAK-UTAMA-A-05`) lalu Enter.
4. Latihan berulang: di halaman barcode uji klik **buat seri baru** supaya nomor batch tidak bentrok.

## Integrasi SIMRS (simulasi)

`POST /api/simrs/permintaan` dengan header `Authorization: Bearer <SIMRS_TOKEN>` (isi `SIMRS_TOKEN` di `.env`, contoh di `.env.example`).

```json
{"no_rm": "RM-200111", "penjamin": "BPJS", "gudang": "Depo Rawat Jalan",
 "item": [{"kode_simrs": "SIM-PCT500", "jumlah": 10}]}
```

Data valid masuk antrean Obat Keluar (sumber `simrs`). Kode obat tidak dikenal, isi tidak lengkap, atau token salah ditolak dan dicatat di `log_integrasi` (halaman Admin → **Integrasi SIMRS**). Contoh perintah PowerShell ada di `docs/NASKAH-DEMO.md` bagian 8.

## Pengujian

```bash
php artisan test                      # semua test (103)
php artisan test --group=tabel-3.8    # hanya skenario black-box Tabel 3.8 no. 1–9
```

## Peta folder penting

| Lokasi | Isi |
|---|---|
| `database/migrations/` | Struktur tabel sesuai ERD (kelompok Governance, Master, Stok & Transaksi) |
| `database/seeders/DatabaseSeeder.php` | Data dummy: 11 obat, 31 batch, 4 gudang × 18 slot rak, 7 akun (1 nonaktif) |
| `config/sobat.php` | Matriks hak akses (Tabel 3.5) dan batas hari kedaluwarsa (Tabel 3.3) |
| `app/Services/FefoEngine.php` | Logika FEFO/FIFO |
| `app/Services/StokService.php` | Satu-satunya pintu perubahan stok (stok_lokasi + kartu_stok) |
| `app/Services/RekomendasiLokasi.php` | Aturan lokasi simpan: suhu, lemari khusus, LASA |
| `app/Services/PembacaBarcode.php` | Membaca GS1/EAN/label batch/label rak |
| `app/Services/ObatKeluarService.php` | Scan obat keluar, ACC/SCAN GAGAL, pengecualian FEFO |
| `app/Services/MutasiService.php` | Empat tahap mutasi (Tabel 3.2) |
| `app/Http/Middleware/CekHakAkses.php` | Pemeriksaan RBAC + pencatatan akses ditolak |
| `app/Models/AuditLog.php` | Audit trail append-only, pakai `AuditLog::catat(...)` |
| `app/Services/LaporanService.php` | Perhitungan laporan (nilai persediaan, pemakaian, kepatuhan FEFO) |
| `app/Http/Controllers/SimrsController.php` | API simulasi SIMRS + halaman log integrasi |
| `docs/NASKAH-DEMO.md` | Urutan demo 10–12 menit + jawaban pertanyaan dosen |
| `docs/PANDUAN-TIM.md` | Yang perlu dipelajari, diunduh, dikoneksikan |
| `docs/DISKUSI-ERD.md` | Temuan & keputusan yang perlu dibahas tim |
| `docs/sobat.dbml` | ERD untuk dbdiagram.io |
