<?php

namespace App\Services;

use App\Models\Batch;
use App\Models\LokasiRak;
use App\Models\Obat;
use Carbon\CarbonImmutable;

/**
 * Membaca teks hasil pindai barcode (proposal 2.2 & 3.2.1).
 *
 * Jenis yang dikenali:
 *  - GS1 (barcode 2D BPOM / DataMatrix): AI (01) GTIN, (17) kedaluwarsa YYMMDD, (10) no. batch,
 *    ditulis dengan tanda kurung "(01)...(17)...(10)..." atau mentah dengan pemisah GS (ASCII 29).
 *  - GTIN/EAN polos (barcode 1D): 8, 12, 13, atau 14 digit, hanya kode produk.
 *  - Label batch internal SOBAT: "SBT-B000123".
 *  - Label rak: isi kolom lokasi_rak.kode_barcode_rak, mis. "RAK-UTAMA-A-01".
 *
 * Scanner USB bekerja seperti keyboard, jadi teks ini juga bisa diketik manual saat uji coba.
 */
class PembacaBarcode
{
    private const GS = "\x1D";

    /** AI dengan panjang tetap (jumlah digit data, tanpa kode AI). */
    private const AI_TETAP = ['00' => 18, '01' => 14, '02' => 14, '11' => 6, '13' => 6, '15' => 6, '16' => 6, '17' => 6];

    /**
     * Uraikan teks mentah menjadi bagian-bagiannya, tanpa menyentuh database.
     *
     * @return array{jenis: 'gs1'|'gtin'|'label_batch'|'rak'|'tidak_dikenal', gtin?: string, no_batch?: ?string, kedaluwarsa?: ?string, id_batch?: int, kode?: string}
     */
    public function urai(string $mentah): array
    {
        $teks = trim($mentah);
        // Awalan symbology identifier dari sebagian scanner: ]d2 (DataMatrix), ]C1 (GS1-128), ]Q3 (QR)
        $teks = preg_replace('/^\][A-Za-z]\d/', '', $teks);

        if (preg_match('/^SBT-B(\d{6})$/i', $teks, $m)) {
            return ['jenis' => 'label_batch', 'id_batch' => (int) $m[1]];
        }
        if (preg_match('/^RAK-/i', $teks)) {
            return ['jenis' => 'rak', 'kode' => strtoupper($teks)];
        }
        if (preg_match('/^\d{8}$|^\d{12,14}$/', $teks)) {
            return ['jenis' => 'gtin', 'gtin' => $this->normalGtin($teks)];
        }

        $ai = str_starts_with($teks, '(') ? $this->uraiBerkurung($teks) : $this->uraiMentah($teks);
        if (isset($ai['01'])) {
            return [
                'jenis' => 'gs1',
                'gtin' => $this->normalGtin($ai['01']),
                'no_batch' => $ai['10'] ?? null,
                'kedaluwarsa' => isset($ai['17']) ? $this->tanggalGs1($ai['17']) : null,
            ];
        }

        return ['jenis' => 'tidak_dikenal'];
    }

    /**
     * Uraikan lalu cocokkan ke database.
     *
     * @return array{jenis: string, obat: ?Obat, batch: ?Batch, lokasi: ?LokasiRak, no_batch: ?string, kedaluwarsa: ?string, pesan: ?string}
     */
    public function cocokkan(string $mentah): array
    {
        $hasil = $this->urai($mentah);
        $kosong = ['jenis' => $hasil['jenis'], 'obat' => null, 'batch' => null, 'lokasi' => null, 'no_batch' => null, 'kedaluwarsa' => null, 'pesan' => null];

        switch ($hasil['jenis']) {
            case 'label_batch':
                $batch = Batch::with('obat')->find($hasil['id_batch']);

                return [...$kosong, 'batch' => $batch, 'obat' => $batch?->obat,
                    'no_batch' => $batch?->no_batch, 'kedaluwarsa' => $batch?->tgl_kedaluwarsa?->toDateString(),
                    'pesan' => $batch ? null : 'Label batch tidak terdaftar.'];

            case 'rak':
                $lokasi = LokasiRak::with('gudang')->where('kode_barcode_rak', $hasil['kode'])->first();

                return [...$kosong, 'lokasi' => $lokasi, 'pesan' => $lokasi ? null : 'Barcode rak tidak terdaftar.'];

            case 'gtin':
            case 'gs1':
                $obat = Obat::where('kode_barcode', $hasil['gtin'])->first();
                $noBatch = $hasil['no_batch'] ?? null;
                $batch = $obat && $noBatch
                    ? Batch::where('id_obat', $obat->id_obat)->where('no_batch', $noBatch)->first()
                    : null;

                return [...$kosong, 'obat' => $obat, 'batch' => $batch, 'no_batch' => $noBatch,
                    'kedaluwarsa' => $hasil['kedaluwarsa'] ?? null,
                    // 3.2.1 langkah 2: obat yang belum ada di data master tidak dapat diterima.
                    'pesan' => $obat ? null : 'Obat belum terdaftar di data master. Hubungi Admin.'];
        }

        return [...$kosong, 'pesan' => 'Barcode tidak dikenali.'];
    }

    /** "(01)08992000000011(17)271224(10)B010126" */
    private function uraiBerkurung(string $teks): array
    {
        preg_match_all('/\((\d{2,4})\)([^(]*)/', $teks, $m, PREG_SET_ORDER);

        return collect($m)->mapWithKeys(fn ($x) => [$x[1] => trim($x[2])])->all();
    }

    /** "010899200000001117271224" . GS . "10B010126" (format mentah dari scanner) */
    private function uraiMentah(string $teks): array
    {
        $hasil = [];
        $i = 0;
        $n = strlen($teks);

        while ($i < $n) {
            if ($teks[$i] === self::GS) {
                $i++;

                continue;
            }
            $kode = substr($teks, $i, 2);
            if (! ctype_digit($kode)) {
                break;
            }
            $i += 2;
            if (isset(self::AI_TETAP[$kode])) {
                $hasil[$kode] = substr($teks, $i, self::AI_TETAP[$kode]);
                $i += self::AI_TETAP[$kode];
            } else {
                // Panjang variabel (10 batch, 21 serial, dst.): sampai GS berikutnya atau akhir teks.
                $akhir = strpos($teks, self::GS, $i);
                $akhir = $akhir === false ? $n : $akhir;
                $hasil[$kode] = substr($teks, $i, $akhir - $i);
                $i = $akhir;
            }
        }

        return $hasil;
    }

    /** GTIN disimpan 14 digit (EAN-13 diberi nol di depan). */
    private function normalGtin(string $kode): string
    {
        return str_pad($kode, 14, '0', STR_PAD_LEFT);
    }

    /** YYMMDD → Y-m-d. Hari "00" berarti hari terakhir bulan itu (aturan GS1). */
    private function tanggalGs1(string $yymmdd): ?string
    {
        if (! preg_match('/^(\d{2})(\d{2})(\d{2})$/', $yymmdd, $m) || $m[2] < 1 || $m[2] > 12) {
            return null;
        }
        $awalBulan = CarbonImmutable::create(2000 + (int) $m[1], (int) $m[2], 1);

        return ($m[3] === '00' ? $awalBulan->endOfMonth() : $awalBulan->setDay((int) $m[3]))->toDateString();
    }
}
