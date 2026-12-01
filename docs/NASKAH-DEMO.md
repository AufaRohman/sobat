# Naskah Demo SOBAT (10–12 menit)

Urutan klik untuk presentasi ke dosen. Total waktu sekitar 11 menit, dengan cadangan 1 menit untuk tanya jawab singkat di tengah.

## Persiapan (sebelum dosen datang, ±10 menit)

1. Reset data supaya angka sama dengan naskah ini:
   ```powershell
   php artisan migrate:fresh --seed
   ```
   ```powershell
   npm run build
   ```
   ```powershell
   php artisan serve
   ```
2. Pastikan `.env` berisi `SIMRS_TOKEN=simrs-uji-sobat-2026` (lihat `.env.example`).
3. Siapkan bahan scan (pilih salah satu: scanner USB, kamera HP lewat tombol kamera, atau ketik kodenya lalu Enter):
   - Login `admin` → **Master Obat** → **Barcode uji kemasan** → Cetak (atau tampilkan di HP kedua).
   - Login `gudang` → **Obat Keluar** → **Cetak label batch stok** → Cetak.
4. Buka dua jendela browser: jendela biasa dan jendela *incognito*, supaya bisa login dua peran sekaligus (mis. `gudang` dan `depo.rajal`).
5. Jalankan test sekali supaya siap ditunjukkan: `php artisan test --group=tabel-3.8` (12 test, skenario 1–9).

### Akun (kata sandi semua `password`)

| Username | Peran | Dipakai di bagian |
|---|---|---|
| `admin` | Admin | 1, 8 |
| `kepalaif` | Kepala Instalasi Farmasi | 1, 4, 7, 9 |
| `gudang` | Staf Gudang (Gudang Utama) | 2, 3, 4, 5, 6 |
| `depo.rajal` | Petugas Depo (Depo Rawat Jalan) | 1, 5 |
| `manajemen` | Manajemen | 7 |
| `mantan.staf` | Akun nonaktif | 1 |

### Kode yang akan discan (data seeder)

| Kode | Isi | Status | Dipakai di |
|---|---|---|---|
| `SBT-B000004` | Amoxicillin 500 mg, batch B020126 | Hijau (>90 hari) | 3: SCAN GAGAL |
| `SBT-B000006` | Amoxicillin 500 mg, batch B020326, rak A-02 | Merah (≤30 hari) | 3: ACC |
| `SBT-B000005` | Amoxicillin 500 mg, batch B020226 | Kuning | 3: ACC |
| `SBT-B000003` | Paracetamol 500 mg, batch B010326, rak A-01 | Merah | 3: ACC |
| `SBT-B000031` | Paracetamol 500 mg, batch BEXP26 | Terkunci | 3: ditolak (opsional) |
| `SBT-B000013` | Metformin 500 mg, batch B050126 | Hijau | 4: pengecualian |
| `SBT-B000009` | Amlodipine 5 mg, batch B030326, rak A-03 | Merah | 5: dikirim |
| `RAK-UTAMA-A-01` | Rak A slot 01, Gudang Utama | – | 2 |
| `RAK-RAJAL-A-03` | Rak A slot 03, Depo Rawat Jalan | – | 5 |
| Barcode uji Paracetamol | `(01)08992000000017(17)…(10)U01…` | – | 2 |

Nomor batch berakhiran tahun berjalan (`26` untuk 2026). Kalau seeder dijalankan di tahun lain, akhirannya ikut berubah.

---

## 1. Login dan hak akses per peran (1,5 menit)

| Langkah | Hasil yang diharapkan |
|---|---|
| Login `mantan.staf` / `password` | Ditolak dengan pesan umum "Username atau kata sandi salah." Sengaja tidak menyebut "akun nonaktif" supaya orang luar tidak bisa menebak akun mana yang ada. Akun tidak dihapus karena dirujuk audit trail (K8); percobaannya tercatat sebagai `login_gagal`. |
| Login `depo.rajal` | Menu hanya Dashboard, Obat Keluar, Mutasi, Stock Opname, Kartu Stok. Dashboard hanya stok Depo Rawat Jalan. |
| Ketik manual `/master/pengguna` di alamat browser | **403**. Percobaan tercatat di audit trail (skenario uji no. 7). |
| Logout, login `admin` | Menu Master Data lengkap + Integrasi SIMRS, tanpa Obat Masuk/Keluar (Tabel 3.5). |

Kalimat kunci: *"Hak akses diatur di satu tempat, `config/sobat.php`, sesuai Tabel 3.5. Setiap route dijaga middleware, jadi menyembunyikan menu saja tidak cukup untuk menembusnya."*

## 2. Obat Masuk dengan barcode uji (2 menit)

Login `gudang` → **Obat Masuk** → **Penerimaan baru**.

| Langkah | Hasil yang diharapkan |
|---|---|
| Pilih supplier, no. faktur `FKT/2026/DEMO1` | – |
| Pindai barcode uji **Paracetamol** (GS1 DataMatrix) | Nama obat, no. batch, dan tanggal kedaluwarsa terisi otomatis dari barcode. |
| Isi jumlah `100`, harga beli `700` | – |
| (Opsional) pindai barcode **UDEKAT** | Data terisi, tetapi tombol **Tambahkan ke daftar** terkunci dan di bawah tanggal kedaluwarsa tertulis "Minimal 90 hari dari hari ini". Tunjuk tulisan itu ke dosen, karena tidak ada pesan merah. Klik **Batalkan** sebelum lanjut. |
| (Opsional) pindai **Obat tidak terdaftar** | Ditolak: GTIN belum ada di master obat. |
| Lihat rekomendasi rak, pindai `RAK-UTAMA-A-01` | Rak terkonfirmasi (aturan suhu, lemari khusus, LASA). |
| Simpan | Stok bertambah, kartu stok tercatat, tombol cetak label batch muncul. |

Skenario uji no. 5 (jumlah nol / batch ganda) ditunjukkan lewat test otomatis, tidak perlu di layar.

## 3. Obat Keluar: SCAN GAGAL lalu ACC (2 menit)

Tetap `gudang` → **Obat Keluar** → buka **Resep RM-100045** (Umum: Amoxicillin 100, Paracetamol 20).

| Langkah | Hasil yang diharapkan |
|---|---|
| Lihat petunjuk pengambilan | Amoxicillin: B020326 (merah, rak A-02) 40, lalu B020226 (kuning) 60. |
| Pindai `SBT-B000004` (batch hijau) | **SCAN GAGAL** merah, menunjukkan batch dan rak yang benar. Stok tidak berubah (no. 1). |
| Pindai `SBT-B000006` | **ACC**, 40 unit dari A-02 (no. 2). |
| Pindai `SBT-B000005` | **ACC**, 60 unit. |
| (Opsional) pindai `SBT-B000031` | Ditolak: batch kedaluwarsa, terkunci (no. 4). |
| Pindai `SBT-B000003` | **ACC** Paracetamol 20. Resep **selesai**; status dikirim balik ke SIMRS (tercatat di log integrasi). |

## 4. Pengecualian FEFO oleh Kepala IF (1 menit)

Tetap `gudang` → buka **Resep RM-130551** (BPJS: Metformin 30, Amlodipine 5 mg 30).

| Langkah | Hasil yang diharapkan |
|---|---|
| Pindai `SBT-B000013` (Metformin hijau) | SCAN GAGAL, muncul form pengecualian. |
| Isi username `kepalaif`, kata sandi `password`, alasan `Kemasan batch merah rusak` | Pengecualian disetujui, stok diambil dari batch hijau. Siapa yang menyetujui dan alasannya tersimpan di `pengambilan` (K1). |
| (Opsional) isi username `gudang` | Ditolak: hanya Kepala IF yang boleh. Tercatat sebagai `override_ditolak`. |

## 5. Mutasi 4 tahap (2 menit)

Pakai dua jendela: `depo.rajal` (incognito) dan `gudang`.

| Tahap | Akun | Langkah | Hasil |
|---|---|---|---|
| 1. Diajukan | `depo.rajal` | **Mutasi** → **Ajukan mutasi**: ambil dari Gudang Utama, Amlodipine 5 mg, 20 | Status *diajukan*, batch dihitung FEFO. |
| 2. Disetujui | `gudang` (atau `kepalaif`) | Buka mutasi → **Setujui** | Status *disetujui*. |
| 3. Dikirim | `gudang` | Layar hanya menampilkan nomor batch (B030326), bukan kodenya. Pindai label batch hasil cetak **Cetak label batch stok**, atau ketik `SBT-B000009` lalu Enter → **Kirim ke Depo Rawat Jalan** | Stok Gudang Utama berkurang (no. 6). |
| 4. Diterima | `depo.rajal` | Isi jumlah diterima, pindai rak `RAK-RAJAL-A-03` → **Terima** | Stok depo bertambah. Kalau jumlah kurang, selisih tercatat. |

## 6. Stock opname (45 detik)

`gudang` → **Stock Opname**.

| Langkah | Hasil |
|---|---|
| Lihat kartu **Perlu diperiksa**: batch merah Metformin (B050326, rak A-04) yang dilewati saat pengecualian di bagian 4 | Petugas diarahkan memeriksa kondisi fisik batch itu. |
| Pilih rak **A-04** | Daftar batch di rak beserta jumlah sistem. |
| Ubah jumlah fisik salah satu batch (mis. kurang 2), simpan | Selisih dicatat di kartu stok sebagai **Penyesuaian** (K7). |

## 7. Dashboard, Kartu Stok, Laporan (1,5 menit)

| Langkah | Hasil |
|---|---|
| `kepalaif` → **Dashboard** | Ringkasan status kedaluwarsa (Tabel 3.3), obat di bawah stok minimum, batch kritis, nilai persediaan. |
| **Kartu Stok** → filter obat Amoxicillin 500 mg | Riwayat masuk/keluar dengan jenis, jumlah, saldo, pelaku, keterangan (mis. `Resep #3 · RM-100045`). |
| Login `depo.rajal` → **Kartu Stok** | Gudang terkunci ke Depo Rawat Jalan. |
| `manajemen` → **Laporan** | Kepatuhan FEFO **60%**: 2 scan gagal (Amoxicillin di bagian 3 + Metformin di bagian 4) dan 3 scan ACC; pengecualian Kepala IF dihitung terpisah. Kalau langkah opsional `SBT-B000031` ikut dijalankan, menjadi 3 gagal dan **50%**. Lalu nilai persediaan per obat & gudang, daftar batch terkunci/merah/kuning, pemakaian per penjamin Umum vs BPJS (no. 8: harga beda). |
| Klik **Unduh CSV** di nilai persediaan | File CSV langsung terbuka di Excel. |

## 8. Integrasi SIMRS (1 menit)

Jalankan di PowerShell (jendela terminal kedua):

```powershell
$h = @{ Authorization = 'Bearer simrs-uji-sobat-2026'; Accept = 'application/json' }; Invoke-RestMethod -Method Post -Uri http://127.0.0.1:8000/api/simrs/permintaan -Headers $h -ContentType 'application/json' -Body '{"no_rm":"RM-200111","penjamin":"BPJS","gudang":"Depo Rawat Jalan","item":[{"kode_simrs":"SIM-PCT500","jumlah":10}]}'
```

Hasil: `status = diterima`. Login `depo.rajal` → **Obat Keluar**: resep RM-200111 muncul dengan tanda *Dari SIMRS*.

```powershell
$h = @{ Authorization = 'Bearer simrs-uji-sobat-2026'; Accept = 'application/json' }; Invoke-RestMethod -Method Post -Uri http://127.0.0.1:8000/api/simrs/permintaan -Headers $h -ContentType 'application/json' -Body '{"no_rm":"RM-200112","penjamin":"Umum","gudang":"Depo Rawat Jalan","item":[{"kode_simrs":"SIM-TIDAKADA","jumlah":5}]}'
```

Hasil: error merah **422**. Windows PowerShell 5.1 hanya menampilkan kode "(422)" tanpa isi pesannya, dan itu memang yang diharapkan. Isi pesannya, `Kode obat tidak dikenal: SIM-TIDAKADA`, ditunjukkan di halaman Integrasi SIMRS. Data tidak masuk antrean. Login `admin` → **Integrasi SIMRS**: baris log *gagal* lengkap dengan payload (skenario uji no. 9).

## 9. Audit trail (45 detik)

`kepalaif` → **Audit Trail**.

| Langkah | Hasil |
|---|---|
| Filter aksi `scan gagal` | Percobaan SCAN GAGAL dari bagian 3 dan 4, lengkap dengan batch yang dipindai dan batch yang seharusnya. |
| Filter aksi `akses ditolak` | Percobaan `depo.rajal` membuka kelola pengguna (bagian 1). |
| Filter aksi `ubah`, tabel `stok_lokasi` | Kolom *Sebelum* dan *Sesudah*: jumlah stok sebelum dan sesudah setiap transaksi dari demo tadi. Kata sandi selalu tampil `***`. |
| (Opsional) filter tabel `harga_obat` | Pilihan ini hanya muncul kalau ada perubahan harga selama demo, karena data seeder tidak tercatat di audit trail. Kalau ingin menunjukkannya, tambahkan harga baru di **Master → Harga** (admin/kepalaif) sebelum bagian ini. |
| Tunjukkan tidak ada tombol ubah/hapus | Audit log append-only; model menolak update/delete. Di MySQL/MariaDB ada juga trigger; di SQLite trigger ini tidak dibuat. |

## Penutup: bukti pengujian (30 detik)

```powershell
php artisan test --group=tabel-3.8
```

12 test lulus, mencakup skenario Tabel 3.8 no. 1–9. Seluruh test (`php artisan test`) berjumlah 103.

| No | Skenario | Test |
|---|---|---|
| 1 | Scan bukan urutan FEFO | `FefoEngineTest`, `ObatKeluarTest::test_no1_…` |
| 2 | Scan sesuai FEFO | `FefoEngineTest`, `ObatKeluarTest::test_no2_…` |
| 3 | Kedaluwarsa sama → FIFO | `FefoEngineTest::test_no3_…` |
| 4 | Obat kedaluwarsa | `FefoEngineTest`, `ObatKeluarTest::test_no4_…` |
| 5 | Jumlah nol / batch ganda | `ObatMasukTest::test_no5_…` |
| 6 | Mutasi dikirim lalu diterima | `MutasiTest::test_no6_…` |
| 7 | Petugas depo buka kelola pengguna | `GovernanceTest::test_no7_…` |
| 8 | Harga per penjamin | `ObatKeluarTest::test_no8_…` |
| 9 | SIMRS kirim kode obat tidak dikenal | `SimrsTest::test_no9_…` |

---

## Jawaban singkat untuk pertanyaan dosen

**Kenapa 3NF?**
Supaya setiap fakta disimpan sekali. Obat dipisah dari Batch (satu obat banyak batch dengan kedaluwarsa berbeda, dasar FEFO). Harga dipisah per penjamin dan per tanggal berlaku, jadi perubahan harga tidak menimpa riwayat. Gudang → Lokasi_Rak → Stok_Lokasi memisahkan tempat dari isi. Tanpa ini, mengubah satu data harus di banyak baris dan rawan tidak konsisten (anomali update).

**Bukankah `stok_lokasi.jumlah` melanggar 3NF karena bisa dihitung dari kartu stok?**
Benar, itu denormalisasi yang disengaja. Petugas perlu stok terkini setiap scan; menjumlah seluruh riwayat kartu stok setiap kali akan lambat. Risiko tidak konsisten ditutup dengan dua hal: (1) semua perubahan stok hanya lewat `StokService`, yang mengubah `stok_lokasi` dan menulis `kartu_stok` dalam satu transaksi database (ACID, gagal satu batal semua); (2) stok tidak bisa negatif: `StokService` menolaknya di aplikasi, dan di MySQL/MariaDB kolom `jumlah` *unsigned* juga menolaknya (SQLite tidak mengenal *unsigned*). Ini juga sesuai praktik kartu stok farmasi yang mencatat saldo di setiap baris.

**Bagaimana RBAC diterapkan?**
Peran disimpan di tabel `peran`, matriks Tabel 3.5 di `config/sobat.php`. Setiap route memakai middleware `akses:<fitur>`; menu samping dibentuk dari matriks yang sama, jadi tampilan dan pemeriksaan server tidak bisa berbeda. Akses ditolak dicatat di audit trail. Staf gudang dan petugas depo juga dibatasi ke gudangnya sendiri (dashboard, obat keluar, kartu stok).

**Bagaimana kaitannya dengan UU PDP (UU 27/2022)?**
Minimisasi data: SOBAT hanya menyimpan nomor rekam medis, tanpa nama, alamat, atau diagnosis pasien. Akuntabilitas: semua perubahan data dan akses ditolak tercatat di audit trail append-only. Keamanan: kata sandi di-*hash* (bcrypt) dan tidak pernah masuk audit log, login dikunci sementara setelah 5 kali gagal, sesi habis 30 menit, akun pegawai keluar dinonaktifkan bukan dihapus. Integrasi SIMRS memakai token dan setiap pertukaran data tercatat.

**Kenapa belum FHIR?**
Integrasi di project ini simulasi dengan JSON sederhana supaya fokus ke validasi dan log. Struktur tabelnya sudah bisa dipetakan ke FHIR: `obat` ≈ *Medication*, `permintaan` + `detail_permintaan` ≈ *MedicationRequest*, `pengambilan` ≈ *MedicationDispense*, dan `kode_simrs` menjadi kode pemetaan. Langkah berikutnya: endpoint menerima resource FHIR *MedicationRequest* dan mengirim balik *MedicationDispense* ke SATUSEHAT.

**Bagaimana tingkat kepatuhan FEFO dihitung?**
Scan ACC ÷ total percobaan scan (ACC + gagal), mis. 3 ÷ 5 = 60%. Scan gagal diambil dari audit trail (aksi `scan_gagal`), scan berhasil dari tabel pengambilan. Pengecualian yang disetujui Kepala IF ditampilkan terpisah supaya tidak tercampur dengan kesalahan petugas.

**Kenapa SIMRS dengan satu kode salah ditolak semuanya, bukan sebagian?**
Satu resep adalah satu kesatuan. Kalau sebagian obat masuk dan sebagian hilang, petugas bisa menyerahkan resep tidak lengkap tanpa sadar. Lebih aman ditolak utuh, dicatat di log integrasi, lalu SIMRS memperbaiki pemetaan kodenya.
