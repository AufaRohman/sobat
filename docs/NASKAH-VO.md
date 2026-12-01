# Naskah VO demo SOBAT

Dibaca berurutan, satu paragraf per klip (± 4 menit). Langkah klik ada di `NASKAH-VIDEO.md`.

**1. Pembuka dan hak akses**
Ini SOBAT, Sistem Obat Terintegrasi untuk instalasi farmasi rumah sakit. Setiap pengguna masuk dengan perannya sendiri. Petugas depo rawat jalan hanya melihat menu yang ia perlukan. Kalau ia mencoba membuka data pengguna, sistem menolak dengan kode 403, dan percobaan itu tercatat di audit trail.

**2. Obat masuk**
Obat datang dari supplier. Petugas gudang cukup memindai barcode GS1 di kemasan: nomor batch dan tanggal kedaluwarsa langsung terisi. Ini insulin, jadi harus masuk lemari pendingin. Saya coba taruh di rak biasa, dan sistem menolak. Saya pindai rak K-01, lemari pendingin, baru diterima. Stok bertambah dan setiap batch tercatat dengan lokasinya.

**3. Obat keluar dengan FEFO**
Resep dari dokter masuk ke antrean. SOBAT menghitung urutan FEFO: yang kedaluwarsa paling dulu, keluar paling dulu. Kalau petugas mengambil batch yang masih lama, scan langsung ditolak dan sistem menunjukkan batch dan rak yang benar. Petugas mengambil batch yang benar, scan diterima, dan begitu semua obat lengkap, status dikirim kembali ke SIMRS beserta total harganya.

**4. Pengecualian**
Kadang batch yang ditunjuk FEFO rusak. Petugas tidak bisa melewatinya sendiri. Harus ada persetujuan Kepala Instalasi Farmasi dengan alasan yang jelas. Pengecualian ini dicatat di audit trail, dan batch yang dilewati otomatis masuk daftar periksa stock opname.

**5. Mutasi gudang ke depo**
Kalau stok depo menipis, petugas depo mengajukan mutasi. Gudang menyetujui, dan FEFO Engine yang memilih batchnya. Petugas memindai batch itu, lalu mengirim. Selama di jalan obat berstatus dalam perjalanan. Begitu depo menerima dan memindai raknya, stok depo bertambah. Setiap langkah tercatat di kartu stok.

**6. Resep dari SIMRS**
Resep tidak perlu diketik ulang. Ini simulasi SIMRS: resep dari sistem rumah sakit langsung masuk antrean depo. Kalau kode obatnya tidak dikenal, permintaan ditolak dan tercatat di log integrasi.

**7. Pantauan Kepala IF**
Kepala Instalasi Farmasi memantau semuanya dari satu tempat. Dashboard menandai batch dengan warna menurut sisa masa simpan. Batch yang dilewati karena pengecualian muncul di daftar stock opname. Laporan menghitung kepatuhan FEFO: tiga scan benar dari lima percobaan, enam puluh persen. Pengecualian dihitung terpisah. Dan setiap scan gagal bisa ditelusuri di audit trail.

**8. Penutup**
Dengan SOBAT, obat yang paling dekat kedaluwarsa keluar paling dulu, setiap pengecualian punya penanggung jawab, dan setiap perubahan stok bisa dilacak. Terima kasih.
