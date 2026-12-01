# Rencana Pembuatan Website SOBAT

**Deadline:** Senin. Website harus selesai **Minggu malam**.
**Waktu tersedia:** Kamis 19 – Minggu 22 November 2026 (±3,5 hari).
**Pembagian kerja:** Claude membangun; tim mereview, mempelajari kode, menyiapkan bahan uji dan presentasi.

---

## 1. Keputusan hasil diskusi

| # | Topik | Keputusan |
|---|---|---|
| K1 | Override FEFO | Kolom `id_penyetuju` + `alasan_override` di tabel **Pengambilan** |
| K2 | Permintaan vs Mutasi | **Dipisah tegas.** Permintaan = resep/order pasien. Mutasi = perpindahan stok gudang utama → depo |
| K3 | Urutan scan FEFO | Scan diterima selama batch **ada di daftar petunjuk**. Batch di luar petunjuk = SCAN GAGAL |
| K4 | Slot & stok minimum | Kolom `kode_slot` di **Lokasi_Rak**, `stok_minimum` di **Obat** |
| K5 | Pelaku transaksi | `id_pengguna` di **Penerimaan** & **Kartu_Stok**; `id_pengaju`, `id_penyetuju`, `id_pengirim`, `id_penerima` di **Mutasi** |
| K6 | Log integrasi | Tabel baru **log_integrasi** (waktu, arah, payload, status, pesan_error) |
| K7 | Stock opname | Tanpa tabel baru: selisih dicatat di **Kartu_Stok** dengan jenis `penyesuaian` |
| K8 | Akun pengguna | Kolom `nama_lengkap` + `is_aktif` di **Pengguna**. Akun dinonaktifkan, tidak dihapus |
| K9 | Kerangka yang sudah ada | Dilanjutkan, kelemahan hasil evaluasi diperbaiki di Hari 1 |

**Prioritas demo:** ① Obat Masuk + Obat Keluar (FEFO) · ② Mutasi · ③ Master data + laporan.
**Opsional (kalau sempat):** simulasi integrasi SIMRS.

> **Untuk tim:** ERD Gambar 3.4 di proposal perlu direvisi sesuai K1, K4–K8. File `docs/sobat.dbml` akan diperbarui Hari 1. Tempel ke dbdiagram.io lalu ekspor gambarnya.

---

## 2. Jadwal

### Hari 1 · Kamis: fondasi ✅
- [x] Revisi database sesuai keputusan K1–K8 (migration + DBML + data dummy)
- [x] FEFO Engine: verifikasi scan sesuai K3
- [x] Pembaca barcode **GS1** (kode produk `(01)`, batch `(10)`, kedaluwarsa `(17)`) + barcode internal batch/rak
- [x] Audit trail otomatis untuk setiap tambah/ubah/hapus data (nilai sebelum & sesudah)
- [x] Perlindungan form (hanya kolom yang diizinkan yang bisa diisi)
- [x] Layout + menu samping yang menyesuaikan peran

### Hari 2 · Jumat: master data + Obat Masuk ✅
- [x] Master data: Obat, Harga (Umum/BPJS), Gudang & Rak, Supplier, Pengguna (aktif/nonaktif)
- [x] **Obat Masuk**: data faktur → scan barcode → isi jumlah & harga → validasi → rekomendasi rak → scan rak konfirmasi → stok bertambah
- [x] Cetak label barcode batch & rak (untuk bahan uji)

### Hari 3 · Sabtu: Obat Keluar + Mutasi ✅
- [x] Cetak label batch untuk stok yang sudah ada (data dummy belum punya label)
- [x] **Obat Keluar**: antrean permintaan → petunjuk pengambilan FEFO → scan → ACC / SCAN GAGAL → selesai
- [x] Override FEFO dengan persetujuan Kepala IF
- [x] **Mutasi**: diajukan → disetujui/ditolak → dikirim (scan) → diterima (scan, catat selisih)
- [x] Stock opname

### Hari 4 · Minggu: laporan, pengujian, persiapan demo ✅
- [x] Laporan: kartu stok, nilai persediaan, obat mendekati kedaluwarsa, pemakaian per penjamin, tingkat kepatuhan FEFO (+ ekspor CSV)
- [x] Halaman audit trail + notifikasi stok minimum di dashboard
- [x] Uji black-box **9 skenario Tabel 3.8** otomatis (`php artisan test --group=tabel-3.8`)
- [ ] Uji manual 9 skenario di browser mengikuti `docs/NASKAH-DEMO.md` (tim)
- [ ] Coba jalankan di laptop tim dengan MySQL 8 asli (tim; yang sudah dicoba: SQLite)
- [x] **Naskah demo**: `docs/NASKAH-DEMO.md`
- [x] Simulasi integrasi SIMRS

---

## 3. Tugas tim (paralel dengan Claude)

| Kapan | Tugas |
|---|---|
| Kamis malam | Pasang **Laragon** (atau XAMPP), Node.js, Git, VS Code di minimal 1 laptop untuk demo |
| Kamis malam | Revisi ERD & teks proposal sesuai tabel keputusan di atas |
| Jumat | Clone repo, jalankan sesuai `README.md`, login dengan tiap akun dummy |
| Jumat–Sabtu | Setiap malam: baca kode modul hari itu, catat pertanyaan, lalu tanyakan ke Claude |
| Sabtu | Siapkan **alat scan**: scanner USB, atau HP dengan kamera. Cetak lembar barcode uji dari website |
| Minggu | Latihan demo mengikuti naskah, siapkan slide (bisa pakai Canva) |

**Pembagian materi supaya semua bisa menjawab dosen:**

| Anggota | Kuasai |
|---|---|
| Anggota 1 | Basis data: ERD, normalisasi 3NF, transaksi (ACID) |
| Anggota 2 | Governance: login, RBAC Tabel 3.5, audit trail, UU PDP |
| Anggota 3 | Obat Masuk, barcode GS1, lokasi rak, mutasi |
| Anggota 4 | Obat Keluar, FEFO Engine, laporan & dashboard |

---

## 4. Risiko & cara mengatasinya

| Risiko | Antisipasi |
|---|---|
| Tidak punya scanner barcode | Scanner USB bekerja seperti keyboard, jadi kolom scan juga bisa diketik manual atau di-scan dengan kamera HP/laptop |
| Website gagal jalan di laptop saat demo | Dites di laptop tim hari Minggu. Cadangan: rekam video demo |
| Waktu tidak cukup | Urutan prioritas di atas. SIMRS dikorbankan pertama, lalu sebagian laporan |
| Dosen bertanya kenapa ERD berubah | Tabel keputusan K1–K8 menjelaskan alasannya, semuanya untuk memenuhi fitur yang sudah ada di proposal |
