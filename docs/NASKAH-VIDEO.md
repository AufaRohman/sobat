# Panduan rekam video demo SOBAT (rekam layar + VO sendiri)

Video ini rekaman layar biasa, tanpa motion graphic. Suara diisi VO Anda sendiri. Rekam **per bagian** (8 klip pendek) supaya kalau salah cukup ulang satu bagian saja. Total sekitar 4–5 menit.

Semua langkah dan hasil di bawah sudah diuji pada salinan database tanggal 26/11/2026. Kalau Anda mulai dari database yang sama, layar Anda akan menampilkan angka yang sama.

> Naskah motion graphic yang lama masih ada di `aset-video/NASKAH-VIDEO.md` (tidak dihapus).

---

## 0. Persiapan (sekali saja)

1. **Server.** Pastikan `http://127.0.0.1:8010` terbuka di browser.
2. **Cadangan database.** Sebelum mulai, salin `database/database.sqlite` ke `database/sebelum-rekam.sqlite`. Setiap bagian mengubah data, jadi untuk mengulang dari awal, salin balik file cadangan itu (minta saya kalau ragu).
3. **Browser.** Pakai jendela baru (InPrivate), zoom 125% (`Ctrl` + `+`), tutup tab lain dan bookmark bar (`Ctrl+Shift+B`). Matikan notifikasi Windows: Settings → System → Notifications → *Do not disturb*.
4. **Alat rekam (bawaan Windows, tidak perlu unduh):**
   - **Snipping Tool**: `Win+Shift+R`, pilih area jendela browser, klik *Start*. Hasilnya MP4 di folder Videos/Screen Recordings.
   - **Clipchamp**: gabungkan 8 klip, rekam VO (menu *Record & create* → *Audio*), lalu ekspor 1080p.
5. **Cara VO yang paling mudah:** rekam layar dulu **tanpa bicara**, lalu isi VO per klip di Clipchamp sambil menonton klipnya. Gerakkan mouse pelan dan berhenti 2 detik di setiap hasil penting, supaya VO sempat masuk.
6. **Kode yang harus diketik** tersedia di kotak `kode` di setiap bagian. Salin–tempel saja; di aplikasi, "scan" = ketik kode lalu tekan `Enter` (sama seperti scanner barcode).

**Akun (kata sandi semua: `password`)**: `depo.rajal`, `gudang`, `kepalaif`, `admin`. Untuk ganti akun klik **Keluar** di kiri bawah.

> ⚠️ Jangan pernah merekam bagian atas halaman **Integrasi SIMRS** (kartu *Koneksi*). Di situ token uji tampil.

---

## Bagian 1 — Pembuka dan hak akses (± 35 detik)

| Lakukan | Yang muncul |
|---|---|
| Mulai rekam di halaman login. Masuk sebagai `depo.rajal`. | Dashboard *Monitoring Stok & Kedaluwarsa Depo Rawat Jalan*. |
| Arahkan mouse ke menu kiri. | Menu hanya: Dashboard, Obat Keluar, Mutasi, Stock Opname, Kartu Stok. |
| Ketik di address bar: `127.0.0.1:8010/master/pengguna`, Enter. | Halaman **403 – Anda tidak memiliki hak akses ke fitur ini.** |
| Klik Keluar. | |

**VO:**
> "Ini SOBAT, Sistem Obat Terintegrasi untuk instalasi farmasi rumah sakit. Setiap pengguna masuk dengan perannya sendiri. Petugas depo rawat jalan hanya melihat menu yang ia perlukan. Kalau ia mencoba membuka data pengguna, sistem menolak dengan kode 403, dan percobaan itu tercatat di audit trail."

---

## Bagian 2 — Obat masuk dan rak sesuai kondisi simpan (± 50 detik)

Masuk sebagai `gudang` → menu **Obat Masuk** → **Penerimaan baru**.

| Lakukan | Yang muncul |
|---|---|
| Supplier: pilih yang pertama (PT Anugrah Argon Medica). No. faktur: `FKT/2026/DEMO1`. | |
| Klik kolom **Barcode kemasan**, tempel kode di bawah, Enter. | No. batch **UDEMO1**, kedaluwarsa **15/11/2028** terisi sendiri; rekomendasi rak **K-01**. |
| Jumlah diterima `12`, harga beli `129500`. | |
| Kolom **Pindai barcode rak sebagai konfirmasi**: `RAK-UTAMA-A-01`, Enter. | Merah: **Kondisi simpan tidak sesuai… harus disimpan di: Lemari pendingin (2–8 °C).** Berhenti 2 detik. |
| Kolom barcode rak: `RAK-UTAMA-K-01`, Enter. | **Lokasi K-01 terkonfirmasi.** |
| Klik **Tambahkan ke daftar**, lalu **Simpan penerimaan & tambah stok**. | Halaman faktur FKT/2026/DEMO1. |

```kode
(01)08992000000079(17)281115(10)UDEMO1
RAK-UTAMA-A-01
RAK-UTAMA-K-01
```

**VO:**
> "Obat datang dari supplier. Petugas gudang cukup memindai barcode GS1 di kemasan: nomor batch dan tanggal kedaluwarsa langsung terisi. Ini insulin, jadi harus masuk lemari pendingin. Saya coba taruh di rak biasa, dan sistem menolak. Saya pindai rak K-01, lemari pendingin, baru diterima. Stok bertambah dan setiap batch tercatat dengan lokasinya."

---

## Bagian 3 — Obat keluar dengan FEFO (± 50 detik)

Masih sebagai `gudang` → menu **Obat Keluar** → buka resep **RM-100045 (Umum)**: Amoxicillin 100, Paracetamol 20.

| Lakukan | Yang muncul |
|---|---|
| Tunjuk kotak *Petunjuk pengambilan (FEFO)*. | Batch dengan ED paling dekat ada di urutan pertama. |
| Scan `SBT-B000004` (batch yang "salah", ED 2027). | Merah **SCAN GAGAL – Batch tidak sesuai urutan FEFO/FIFO. Ambil: batch B020326 di rak A-02…** Berhenti 2 detik. |
| Scan `SBT-B000006`. | **ACC** · batch B020326 · 40 unit dari rak A-02 |
| Scan `SBT-B000005`. | **ACC** · batch B020226 · 60 unit |
| Scan `SBT-B000003`. | **ACC** Paracetamol · B010326 · 20 unit → **Permintaan selesai**, total **Rp 270.000** |

```kode
SBT-B000004
SBT-B000006
SBT-B000005
SBT-B000003
```

**VO:**
> "Resep dari dokter masuk ke antrean. SOBAT menghitung urutan FEFO: yang kedaluwarsa paling dulu, keluar paling dulu. Kalau petugas mengambil batch yang masih lama, scan langsung ditolak dan sistem menunjukkan batch dan rak yang benar. Petugas mengambil batch yang benar, scan diterima, dan begitu semua obat lengkap, status dikirim kembali ke SIMRS beserta total harganya."

---

## Bagian 4 — Pengecualian oleh Kepala IF (± 35 detik)

Masih sebagai `gudang` → **Obat Keluar** → resep **RM-130551 (BPJS)**: Metformin 30, Amlodipine 30.

| Lakukan | Yang muncul |
|---|---|
| Scan `SBT-B000013`. | **SCAN GAGAL** – ambil batch B050326 di rak A-04. |
| Klik **Ajukan pengecualian**. Alasan: `Kemasan batch merah rusak`. Username Kepala IF: `kepalaif`, kata sandi: `password` (tampil sebagai titik). | |
| Klik **Setujui pengecualian**. | **Pengecualian disetujui** · Metformin · batch B050126 · 30 unit |

```kode
SBT-B000013
Kemasan batch merah rusak
kepalaif
```

**VO:**
> "Kadang batch yang ditunjuk FEFO rusak. Petugas tidak bisa melewatinya sendiri. Harus ada persetujuan Kepala Instalasi Farmasi dengan alasan yang jelas. Pengecualian ini dicatat di audit trail, dan batch yang dilewati otomatis masuk daftar periksa stock opname."

---

## Bagian 5 — Mutasi gudang ke depo (± 50 detik)

1. **Keluar** → masuk `depo.rajal` → **Mutasi** → **Ajukan mutasi**. Ambil dari: **Gudang Utama**. Obat 1: **Amlodipine 5 mg**, jumlah `20`. Klik **Ajukan mutasi**.
2. **Keluar** → masuk `gudang` → **Mutasi** → buka mutasi tadi → **Setujui mutasi** → muncul *Mutasi disetujui. Batch dipilih FEFO Engine…* → scan `SBT-B000009` → *Batch B030326 (Amlodipine 5 mg) siap dikirim* → klik **Kirim ke Depo Rawat Jalan** → *Obat dikirim.*
3. **Keluar** → masuk `depo.rajal` → **Mutasi** → buka mutasi tadi → Barcode rak: `RAK-RAJAL-A-03` → **Terima & tambah stok** → *Mutasi diterima. Stok depo bertambah.*

Tip: proses ganti akun bisa dipotong di Clipchamp; cukup sisakan hasil tiap tahap.

```kode
SBT-B000009
RAK-RAJAL-A-03
```

**VO:**
> "Kalau stok depo menipis, petugas depo mengajukan mutasi. Gudang menyetujui, dan FEFO Engine yang memilih batchnya. Petugas memindai batch itu, lalu mengirim. Selama di jalan obat berstatus dalam perjalanan. Begitu depo menerima dan memindai raknya, stok depo bertambah. Setiap langkah tercatat di kartu stok."

---

## Bagian 6 — Resep dari SIMRS (± 25 detik)

Masih sebagai `depo.rajal`, buka menu **Obat Keluar**. Bilang ke saya **"kirim SIMRS"**; saya kirim dua resep simulasi dari sini (satu benar, satu kode obat salah). Lalu tekan `F5`.

| Yang muncul |
|---|
| Baris baru **RM-200111 · Dari SIMRS · BPJS · Menunggu · Paracetamol 500 mg 10**. |

Opsional (sebagai `admin`): buka **Integrasi SIMRS**, **gulir dulu ke tabel *Log integrasi* sebelum mulai rekam**, lalu tunjukkan baris *Berhasil* dan *Gagal – Kode obat tidak dikenal: SIM-TIDAKADA*.

**VO:**
> "Resep tidak perlu diketik ulang. Ini simulasi SIMRS: resep dari sistem rumah sakit langsung masuk antrean depo. Kalau kode obatnya tidak dikenal, permintaan ditolak dan tercatat di log integrasi."

---

## Bagian 7 — Pantauan Kepala IF (± 50 detik)

**Keluar** → masuk `kepalaif`.

| Lakukan | Yang muncul |
|---|---|
| **Dashboard**, tunjuk *Status kedaluwarsa*. | 34 batch: hijau > 90 hari, kuning 31–90 hari, merah 1–30 hari. |
| **Stock Opname**. | *Perlu diperiksa*: **B050326 di rak A-04 · Kemasan batch merah rusak** (dari Bagian 4). |
| **Laporan**, gulir ke *Tingkat kepatuhan FEFO*. | **Kepatuhan 60%** · scan gagal 2 · scan ACC 3 (total percobaan 5) · pengecualian 1, dihitung terpisah. Berhenti 3 detik. |
| **Audit Trail**, filter Aksi: `scan_gagal`, Tampilkan. | **2 catatan**. |

**VO:**
> "Kepala Instalasi Farmasi memantau semuanya dari satu tempat. Dashboard menandai batch dengan warna menurut sisa masa simpan. Batch yang dilewati karena pengecualian muncul di daftar stock opname. Laporan menghitung kepatuhan FEFO: tiga scan benar dari lima percobaan, enam puluh persen. Pengecualian dihitung terpisah. Dan setiap scan gagal bisa ditelusuri di audit trail."

---

## Bagian 8 — Penutup (± 15 detik)

Kembali ke Dashboard `kepalaif`, diam 5–10 detik (atau tampilkan slide judul).

**VO:**
> "Dengan SOBAT, obat yang paling dekat kedaluwarsa keluar paling dulu, setiap pengecualian punya penanggung jawab, dan setiap perubahan stok bisa dilacak. Terima kasih."

---

## Kalau salah di tengah jalan

- **Salah ketik / klik kecil**: terus saja, potong di Clipchamp.
- **Data sudah tersimpan salah** (mis. scan batch lain): hentikan rekaman, bilang ke saya. Saya kembalikan database ke cadangan `sebelum-rekam.sqlite`, lalu Anda ulangi bagian itu dari awal. Bagian sebelumnya yang sudah benar perlu diulang cepat tanpa direkam supaya datanya sama (saya bisa bantu menjalankannya otomatis).
