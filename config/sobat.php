<?php

/*
| Konfigurasi aturan bisnis SOBAT. Nilai di sini diambil langsung dari proposal.
*/

return [

    // Nama peran di tabel `peran` => kode yang dipakai di kode program.
    'kode_peran' => [
        'Admin' => 'admin',
        'Kepala Instalasi Farmasi' => 'kepala_if',
        'Staf Gudang' => 'staf_gudang',
        'Petugas Depo' => 'petugas_depo',
        'Manajemen' => 'manajemen',
    ],

    // Tabel 3.5 Matriks Hak Akses (RBAC): fitur => peran yang diizinkan.
    'hak_akses' => [
        'kelola_pengguna' => ['admin'],
        'kelola_master' => ['admin', 'kepala_if'],
        'kelola_harga' => ['admin', 'kepala_if'],
        'obat_masuk' => ['staf_gudang'],
        'obat_keluar' => ['staf_gudang', 'petugas_depo'],
        'ajukan_mutasi' => ['petugas_depo'],
        'setujui_mutasi' => ['kepala_if', 'staf_gudang'],
        'override_fefo' => ['kepala_if'],
        'lihat_dashboard' => ['admin', 'kepala_if', 'staf_gudang', 'petugas_depo', 'manajemen'],
        'lihat_laporan_nilai' => ['kepala_if', 'manajemen'],
        'lihat_audit_trail' => ['admin', 'kepala_if'],
        'konfigurasi_simrs' => ['admin'],
        // Tidak ada di Tabel 3.5; diputuskan: yang memegang stok fisik + Kepala IF.
        'stok_opname' => ['kepala_if', 'staf_gudang', 'petugas_depo'],
        'lihat_kartu_stok' => ['admin', 'kepala_if', 'staf_gudang', 'petugas_depo', 'manajemen'],
    ],

    // Menu samping. Item hanya tampil jika peran pengguna punya salah satu "fitur"-nya.
    'menu' => [
        'Utama' => [
            ['label' => 'Dashboard', 'route' => 'dashboard', 'fitur' => ['lihat_dashboard'], 'ikon' => 'beranda'],
        ],
        'Transaksi' => [
            ['label' => 'Obat Masuk', 'route' => 'obat-masuk.index', 'fitur' => ['obat_masuk'], 'ikon' => 'masuk'],
            ['label' => 'Obat Keluar', 'route' => 'obat-keluar.index', 'fitur' => ['obat_keluar'], 'ikon' => 'keluar'],
            ['label' => 'Mutasi', 'route' => 'mutasi.index', 'fitur' => ['ajukan_mutasi', 'setujui_mutasi'], 'ikon' => 'mutasi'],
            ['label' => 'Stock Opname', 'route' => 'opname.index', 'fitur' => ['stok_opname'], 'ikon' => 'opname'],
        ],
        'Laporan' => [
            ['label' => 'Kartu Stok', 'route' => 'kartu-stok.index', 'fitur' => ['lihat_kartu_stok'], 'ikon' => 'kartu'],
            ['label' => 'Laporan', 'route' => 'laporan.index', 'fitur' => ['lihat_laporan_nilai'], 'ikon' => 'laporan'],
            ['label' => 'Audit Trail', 'route' => 'audit.index', 'fitur' => ['lihat_audit_trail'], 'ikon' => 'audit'],
        ],
        'Master Data' => [
            ['label' => 'Obat', 'route' => 'master.obat.index', 'fitur' => ['kelola_master'], 'ikon' => 'obat'],
            ['label' => 'Harga', 'route' => 'master.harga.index', 'fitur' => ['kelola_harga'], 'ikon' => 'harga'],
            ['label' => 'Gudang & Rak', 'route' => 'master.gudang.index', 'fitur' => ['kelola_master'], 'ikon' => 'gudang'],
            ['label' => 'Supplier', 'route' => 'master.supplier.index', 'fitur' => ['kelola_master'], 'ikon' => 'supplier'],
            ['label' => 'Pengguna', 'route' => 'master.pengguna.index', 'fitur' => ['kelola_pengguna'], 'ikon' => 'pengguna'],
            ['label' => 'Integrasi SIMRS', 'route' => 'simrs.index', 'fitur' => ['konfigurasi_simrs'], 'ikon' => 'integrasi'],
        ],
    ],

    // Token Bearer untuk API simulasi SIMRS (proposal 3.5). Kosong = API menolak semua permintaan.
    'simrs_token' => env('SIMRS_TOKEN'),

    // Pilihan isian master obat & rak.
    'bentuk_sediaan' => [
        'tablet' => 'Tablet', 'kapsul' => 'Kapsul', 'kaplet' => 'Kaplet', 'sirup' => 'Sirup',
        'suspensi' => 'Suspensi', 'injeksi' => 'Injeksi', 'infus' => 'Infus', 'salep' => 'Salep/Krim',
        'tetes' => 'Tetes', 'inhaler' => 'Inhaler', 'suppositoria' => 'Suppositoria',
    ],
    'golongan' => [
        'bebas' => 'Obat Bebas', 'bebas_terbatas' => 'Obat Bebas Terbatas', 'keras' => 'Obat Keras',
        'psikotropika' => 'Psikotropika', 'narkotika' => 'Narkotika',
    ],
    'kondisi_simpan' => [
        'suhu_ruang' => 'Suhu ruang', 'lemari_pendingin' => 'Lemari pendingin (2–8 °C)', 'lemari_khusus' => 'Lemari khusus (narkotika/psikotropika)',
    ],
    // Golongan yang wajib disimpan di lemari khusus (proposal 2.1).
    'golongan_lemari_khusus' => ['narkotika', 'psikotropika'],

    // Obat Masuk (3.2.1 langkah 4): sisa masa simpan minimal saat diterima, dalam hari.
    'min_sisa_hari_terima' => 90,

    // Tabel 3.3 Indikator Status Kedaluwarsa (batas atas sisa hari).
    'kedaluwarsa' => [
        'merah' => 30,   // 1–30 hari
        'kuning' => 90,  // 31–90 hari; > 90 = hijau; <= 0 = terkunci
    ],
];
