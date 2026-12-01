<?php

namespace Database\Seeders;

use App\Models\Batch;
use App\Models\DetailPermintaan;
use App\Models\Permintaan;
use App\Models\Gudang;
use App\Models\HargaObat;
use App\Models\KartuStok;
use App\Models\LokasiRak;
use App\Models\Obat;
use App\Models\Penerimaan;
use App\Models\Pengguna;
use App\Models\Penjamin;
use App\Models\Peran;
use App\Models\StokLokasi;
use App\Models\Supplier;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

/**
 * Data dummy SOBAT. Tanggal kedaluwarsa dibuat relatif terhadap hari ini supaya
 * dashboard selalu menampilkan keempat status (hijau, kuning, merah, terkunci).
 * Semua akun memakai kata sandi: password
 *
 * WithoutModelEvents: data awal tidak ikut dicatat di audit trail.
 */
class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        // --- Governance ---
        $peran = collect(config('sobat.kode_peran'))
            ->mapWithKeys(fn ($kode, $nama) => [$kode => Peran::create(['nama_peran' => $nama])]);

        $gudang = [
            'utama' => Gudang::create(['nama_gudang' => 'Gudang Utama', 'jenis' => 'utama']),
            'rajal' => Gudang::create(['nama_gudang' => 'Depo Rawat Jalan', 'jenis' => 'depo']),
            'ranap' => Gudang::create(['nama_gudang' => 'Depo Rawat Inap', 'jenis' => 'depo']),
            'igd' => Gudang::create(['nama_gudang' => 'Depo IGD', 'jenis' => 'depo']),
        ];

        $pengguna = [];
        foreach ([
            ['admin', 'Administrator Sistem', 'admin', null],
            ['kepalaif', 'apt. Rina Kusuma, S.Farm.', 'kepala_if', null],
            ['gudang', 'Budi Santoso', 'staf_gudang', 'utama'],
            ['depo.rajal', 'Sari Wulandari', 'petugas_depo', 'rajal'],
            ['depo.igd', 'Dimas Prakoso', 'petugas_depo', 'igd'],
            ['manajemen', 'dr. Hendra Wijaya, MARS', 'manajemen', null],
        ] as [$username, $nama, $kodePeran, $kodeGudang]) {
            $pengguna[$username] = Pengguna::create([
                'username' => $username,
                'nama_lengkap' => $nama,
                'password_hash' => 'password', // otomatis di-hash (cast "hashed")
                'id_peran' => $peran[$kodePeran]->id_peran,
                'id_gudang' => $kodeGudang ? $gudang[$kodeGudang]->id_gudang : null,
            ]);
        }

        // Akun nonaktif untuk menguji K8 (tidak bisa login).
        Pengguna::create([
            'username' => 'mantan.staf', 'nama_lengkap' => 'Staf Sudah Resign', 'password_hash' => 'password',
            'id_peran' => $peran['staf_gudang']->id_peran, 'id_gudang' => $gudang['utama']->id_gudang, 'is_aktif' => false,
        ]);

        // --- Master ---
        $umum = Penjamin::create(['nama_penjamin' => 'Umum']);
        $bpjs = Penjamin::create(['nama_penjamin' => 'BPJS']);

        $supplier = collect(['PT Kimia Farma Trading & Distribution', 'PT Anugrah Argon Medica', 'PT Enseval Putera Megatrading'])
            ->map(fn ($n) => Supplier::create(['nama_supplier' => $n]));

        // Rak per gudang: A & B (suhu ruang), K (lemari pendingin), N (lemari khusus narkotika/psikotropika).
        $denah = [
            'A' => ['suhu_ruang', 6],
            'B' => ['suhu_ruang', 6],
            'K' => ['lemari_pendingin', 3],
            'N' => ['lemari_khusus', 3],
        ];
        $slot = [];
        foreach ($gudang as $kodeGudang => $g) {
            foreach ($denah as $rak => [$kondisi, $jumlahSlot]) {
                for ($i = 1; $i <= $jumlahSlot; $i++) {
                    $kodeSlot = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
                    $slot[$kodeGudang]["$rak-$kodeSlot"] = LokasiRak::create([
                        'id_gudang' => $g->id_gudang,
                        'kode_rak' => $rak,
                        'kode_slot' => $kodeSlot,
                        'kode_barcode_rak' => strtoupper("RAK-$kodeGudang-$rak-$kodeSlot"),
                        'kondisi_simpan' => $kondisi,
                    ]);
                }
            }
        }

        // [GTIN, kode SIMRS, nama, sediaan, golongan, kondisi simpan, LASA, Fornas, stok min, harga umum, harga BPJS, slot]
        // Amlodipine 5 mg & 10 mg (LASA) sengaja diletakkan di rak berbeda.
        $daftarObat = [
            ['08992000000017', 'SIM-PCT500', 'Paracetamol 500 mg', 'tablet', 'bebas', 'suhu_ruang', false, true, 300, 1000, 600, 'A-01'],
            ['08992000000024', 'SIM-AMX500', 'Amoxicillin 500 mg', 'kapsul', 'keras', 'suhu_ruang', false, true, 200, 2500, 1500, 'A-02'],
            ['08992000000031', 'SIM-AML5', 'Amlodipine 5 mg', 'tablet', 'keras', 'suhu_ruang', true, true, 150, 1500, 900, 'A-03'],
            ['08992000000048', 'SIM-AML10', 'Amlodipine 10 mg', 'tablet', 'keras', 'suhu_ruang', true, true, 100, 2200, 1300, 'B-03'],
            ['08992000000055', 'SIM-MTF500', 'Metformin 500 mg', 'tablet', 'keras', 'suhu_ruang', false, true, 200, 1200, 700, 'A-04'],
            ['08992000000062', 'SIM-OMZ20', 'Omeprazole 20 mg', 'kapsul', 'keras', 'suhu_ruang', false, true, 150, 3000, 1800, 'B-01'],
            ['08992000000079', 'SIM-INS100', 'Insulin Glargine 100 IU/ml', 'injeksi', 'keras', 'lemari_pendingin', false, true, 20, 185000, 150000, 'K-01'],
            ['08992000000086', 'SIM-CTM4', 'Chlorpheniramine Maleate 4 mg', 'tablet', 'bebas_terbatas', 'suhu_ruang', false, true, 100, 500, 300, 'B-02'],
            ['08992000000093', 'SIM-DZP5', 'Diazepam 5 mg', 'tablet', 'psikotropika', 'lemari_khusus', false, true, 50, 1800, 1100, 'N-01'],
            ['08992000000109', 'SIM-CDN10', 'Codeine 10 mg', 'tablet', 'narkotika', 'lemari_khusus', false, true, 50, 4500, 3000, 'N-02'],
            // Obat tanpa stok: untuk mencoba Obat Masuk dari nol.
            ['08992000000116', 'SIM-CTZ10', 'Cetirizine 10 mg', 'tablet', 'keras', 'suhu_ruang', false, true, 100, 1500, 900, null],
        ];

        $penerimaan = Penerimaan::create([
            'id_supplier' => $supplier[0]->id_supplier,
            'id_pengguna' => $pengguna['gudang']->id_pengguna,
            'no_faktur' => 'FKT/'.now()->format('Y').'/0001',
            'tgl_terima' => today()->subMonths(2),
        ]);

        // Setiap obat punya 3 batch: [sisa hari kedaluwarsa, masuk berapa hari lalu, jumlah]
        $variasi = [
            [400, 60, 200],   // hijau
            [60, 90, 120],    // kuning
            [15, 120, 40],    // merah
        ];

        foreach ($daftarObat as $i => [$gtin, $simrs, $nama, $sediaan, $gol, $kondisi, $lasa, $fornas, $stokMin, $hUmum, $hBpjs, $kodeSlot]) {
            $o = Obat::create([
                'kode_barcode' => $gtin, 'kode_simrs' => $simrs, 'nama_obat' => $nama,
                'bentuk_sediaan' => $sediaan, 'golongan' => $gol, 'kondisi_simpan' => $kondisi,
                'is_lasa' => $lasa, 'is_fornas' => $fornas, 'stok_minimum' => $stokMin,
            ]);
            HargaObat::create(['id_obat' => $o->id_obat, 'id_penjamin' => $umum->id_penjamin, 'harga_jual' => $hUmum, 'berlaku_mulai' => now()->startOfYear()]);
            HargaObat::create(['id_obat' => $o->id_obat, 'id_penjamin' => $bpjs->id_penjamin, 'harga_jual' => $hBpjs, 'berlaku_mulai' => now()->startOfYear()]);

            if (! $kodeSlot) {
                continue;
            }
            foreach ($variasi as $j => [$sisaHari, $masukLalu, $jumlah]) {
                $b = Batch::create([
                    'id_obat' => $o->id_obat,
                    'id_penerimaan' => $penerimaan->id_penerimaan,
                    'no_batch' => sprintf('B%02d%02d%s', $i + 1, $j + 1, now()->format('y')),
                    'tgl_kedaluwarsa' => today()->addDays($sisaHari),
                    'tgl_masuk' => now()->subDays($masukLalu),
                    'harga_beli' => round($hUmum * 0.7, 2),
                    'status' => 'aktif',
                ]);
                $this->stokAwal($b, $slot['utama'][$kodeSlot], $jumlah, $pengguna['gudang']);
            }
        }

        // Satu batch kedaluwarsa (status "terkunci") untuk uji skenario no. 4.
        $kadaluarsa = Batch::create([
            'id_obat' => Obat::where('kode_simrs', 'SIM-PCT500')->value('id_obat'),
            'id_penerimaan' => $penerimaan->id_penerimaan,
            'no_batch' => 'BEXP'.now()->format('y'),
            'tgl_kedaluwarsa' => today()->subDays(3),
            'tgl_masuk' => now()->subYear(),
            'harga_beli' => 700,
            'status' => 'aktif',
        ]);
        $this->stokAwal($kadaluarsa, $slot['utama']['A-01'], 25, $pengguna['gudang']);

        // Sebagian stok Paracetamol sudah ada di Depo Rawat Jalan (di bawah stok minimum → muncul notifikasi).
        // Dua batch berbeda supaya FEFO juga terlihat di depo.
        $this->stokAwal(Batch::where('no_batch', 'like', 'B0101%')->first(), $slot['rajal']['A-01'], 50, $pengguna['gudang']);
        $this->stokAwal(Batch::where('no_batch', 'like', 'B0102%')->first(), $slot['rajal']['A-02'], 30, $pengguna['gudang']);

        // --- Antrean resep/order pasien (K2: Permintaan = resep pasien) ---
        $obat = fn ($kode) => Obat::where('kode_simrs', $kode)->value('id_obat');
        foreach ([
            ['simrs', 'RM-102938', $bpjs, 'rajal', [['SIM-PCT500', 40]]],
            ['manual', 'RM-118274', $umum, 'rajal', [['SIM-PCT500', 10]]],
            ['simrs', 'RM-100045', $umum, 'utama', [['SIM-AMX500', 100], ['SIM-PCT500', 20]]],
            ['simrs', 'RM-130551', $bpjs, 'utama', [['SIM-MTF500', 30], ['SIM-AML5', 30]]],
        ] as [$sumber, $rm, $penjamin, $kodeGudang, $item]) {
            $p = Permintaan::create(['sumber' => $sumber, 'no_rm' => $rm, 'id_penjamin' => $penjamin->id_penjamin,
                'id_gudang' => $gudang[$kodeGudang]->id_gudang, 'status' => 'menunggu']);
            foreach ($item as [$kode, $jumlah]) {
                DetailPermintaan::create(['id_permintaan' => $p->id_permintaan, 'id_obat' => $obat($kode), 'jumlah_diminta' => $jumlah]);
            }
        }
    }

    private function stokAwal(Batch $batch, LokasiRak $lokasi, int $jumlah, Pengguna $oleh): void
    {
        StokLokasi::create(['id_batch' => $batch->id_batch, 'id_lokasi' => $lokasi->id_lokasi, 'jumlah' => $jumlah]);
        KartuStok::create([
            'id_batch' => $batch->id_batch, 'id_lokasi' => $lokasi->id_lokasi,
            'jenis_transaksi' => 'masuk', 'jumlah' => $jumlah, 'saldo_akhir' => $jumlah,
            'id_pengguna' => $oleh->id_pengguna, 'keterangan' => 'Stok awal',
        ]);
    }
}
