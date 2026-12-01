# Panduan Tim SOBAT

Ringkasan dari proposal **"SOBAT: Sistem Informasi Obat dan Farmasi Terintegrasi"** (Kelompok 3 C):
apa yang perlu dipelajari, diunduh, dikoneksikan, dan didiskusikan.

Stack sesuai Tabel 3.7 proposal: **MySQL 8 · Laravel (PHP) · Blade + Tailwind CSS · JavaScript · Git/GitHub**.

---

## 1. Yang perlu dipelajari

Urutkan sesuai timeline (Pekan 11–15). Tidak semua orang harus menguasai semuanya. Bagi per modul.

| Topik | Kenapa perlu | Dipakai di modul | Sumber belajar |
|---|---|---|---|
| **SQL dasar & normalisasi 3NF** | Fondasi semua tabel; dosen akan menguji ERD | Semua | Buku Elmasri/Silberschatz (sudah di dapus), sqlbolt.com |
| **Transaksi database (ACID)** | Obat keluar & mutasi mengubah beberapa tabel sekaligus. Kalau gagal di tengah, stok harus batal semua | Obat Keluar, Mutasi | Laravel docs: *Database → Transactions* (`DB::transaction`) |
| **Laravel dasar**: routing, controller, Blade, Eloquent, migration, seeder, validation | Inti backend | Semua | laravel.com/docs, Laracasts "30 Days to Learn Laravel" (gratis) |
| **Autentikasi + middleware** | Login, batas waktu sesi | Governance | Kode sendiri, tanpa Breeze: `app/Http/Controllers/AuthController.php`. Laravel docs: *Authentication*, *Rate Limiting* |
| **RBAC dengan middleware sendiri** | Tabel 3.5 Matriks Hak Akses | Governance | `config/sobat.php` + `app/Http/Middleware/CekHakAkses.php`. Laravel docs: *Middleware* |
| **Tailwind CSS** | Tampilan antarmuka | Frontend | tailwindcss.com/docs |
| **Barcode GS1 DataMatrix** | Barcode 2D BPOM berisi GTIN, no. batch, tanggal kedaluwarsa dengan format *Application Identifier* (AI): `(01)` GTIN, `(10)` batch, `(17)` expired YYMMDD | Obat Masuk, Obat Keluar | gs1.org → "GS1 General Specifications", Peraturan BPOM No. 22/2022 |
| **Pemindai barcode di browser** | Scanner USB bekerja seperti keyboard (paling mudah). Kamera HP pakai pustaka JS | Obat Masuk/Keluar | `html5-qrcode` atau `@zxing/browser` |
| **REST API + JSON + token** | Integrasi SIMRS (simulasi) | Integrasi | Laravel docs: *API Resources*, *Sanctum* |
| **HL7 FHIR (pengenalan)** | Proposal menyebut FHIR & SATUSEHAT. Cukup paham resource `Medication`, `MedicationRequest`, `MedicationDispense` | Integrasi | hl7.org/fhir, satusehat.kemkes.go.id/platform/docs |
| **Black-box testing & UAT** | Tabel 3.8 + kuesioner | Pengujian | Laravel docs: *HTTP Tests* (opsional otomatis), Google Form untuk UAT |

## 2. Yang perlu diunduh / dipasang (di laptop masing-masing)

| Kebutuhan | Windows (disarankan) | macOS | Catatan |
|---|---|---|---|
| PHP 8.3+ & Composer & MySQL | **Laragon** (laragon.org) sudah satu paket | **Laravel Herd** + DBngin | Alternatif: XAMPP (lebih repot) |
| Node.js 20+ LTS | nodejs.org | nodejs.org / Herd | Untuk build Tailwind (Vite) |
| Git | git-scm.com | sudah ada / `xcode-select --install` | |
| Editor | VS Code + ekstensi: *PHP Intelephense*, *Laravel Blade Snippets*, *Tailwind CSS IntelliSense* | sama | |
| Klien database | HeidiSQL (ikut Laragon) / DBeaver | TablePlus / DBeaver | Untuk melihat isi tabel |
| Uji API | Postman / Bruno / Thunder Client (VS Code) | sama | Untuk simulasi SIMRS |
| Barcode | Scanner USB murah (opsional) atau kamera HP | | Generator barcode uji: barcode.tec-it.com (pilih *GS1 DataMatrix*) |

**Opsional (kalau semua laptop beda-beda):** Docker Desktop. Project ini sudah menyertakan `docker-compose.yml` berisi MySQL 8.

## 3. Yang perlu dikoneksikan

1. **GitHub**: satu repo untuk tim. Semua anggota jadi *collaborator*. Pakai branch per fitur (`fitur/obat-masuk`, `fitur/fefo`) dan Pull Request supaya bisa saling review.
2. **Laravel ↔ MySQL**: atur file `.env` (lihat bagian *Cara menjalankan* di README).
3. **Figma**: wireframe & mockup (Pekan 11–12). Bisa pakai skill `ui-ux-pro-max` di repo ini untuk minta rekomendasi warna/font untuk dashboard kesehatan.
4. **dbdiagram.io**: ERD final. File `docs/sobat.dbml` bisa langsung di-*paste* ke dbdiagram.io.
5. **SIMRS tiruan**: endpoint API *dummy* di dalam Laravel sendiri (`/api/simrs/...`) atau Mockoon. Tidak perlu SIMRS sungguhan.
6. **(Opsional) Google Drive/Sheets**: kamus data & pembagian tugas.

## 4. Pembagian kerja yang disarankan (4 orang)

| Anggota | Fokus |
|---|---|
| A | Basis data: migration, seeder dummy, kamus data, ERD final |
| B | Governance: login, RBAC, audit trail, master data (obat, gudang, rak, harga, pengguna) |
| C | Obat Masuk + barcode + lokasi rak; Mutasi antargudang |
| D | Obat Keluar + FEFO Engine; dashboard monitoring & laporan; integrasi SIMRS |

Semua: desain UI/UX bersama di Figma, pengujian black-box di Pekan 15.

## 5. Yang perlu didiskusikan

Lihat **`docs/DISKUSI-ERD.md`**: daftar hal di ERD/alur yang belum lengkap atau perlu diputuskan tim sebelum coding.
