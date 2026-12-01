<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Services\LaporanService;
use Illuminate\Http\Request;

/** Laporan nilai persediaan, kedaluwarsa, pemakaian per penjamin, kepatuhan FEFO (3.2.4). */
class LaporanController extends Controller
{
    public function __construct(private LaporanService $laporan) {}

    private function rentang(Request $request): array
    {
        $f = $request->validate([
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
        ]);

        return [$f['dari'] ?? today()->startOfMonth()->toDateString(), $f['sampai'] ?? today()->toDateString()];
    }

    public function index(Request $request)
    {
        [$dari, $sampai] = $this->rentang($request);

        return view('laporan.index', [
            'dari' => $dari, 'sampai' => $sampai,
            'nilai' => $this->laporan->nilaiPersediaan(),
            'kedaluwarsa' => $this->laporan->kedaluwarsa(),
            'pemakaian' => $this->laporan->pemakaian($dari, $sampai),
            'fefo' => $this->laporan->kepatuhanFefo($dari, $sampai),
        ]);
    }

    /** Ekspor CSV: pemisah titik koma + BOM agar langsung terbaca Excel berbahasa Indonesia. */
    public function csv(Request $request, string $jenis)
    {
        [$dari, $sampai] = $this->rentang($request);

        if ($jenis === 'nilai') {
            $n = $this->laporan->nilaiPersediaan();
            $baris = [['Kelompok', 'Nama', 'Jumlah unit', 'Nilai (Rp)']];
            foreach ($n['per_obat'] as $r) {
                $baris[] = ['Obat', $r['nama'], $r['jumlah'], $r['nilai']];
            }
            foreach ($n['per_gudang'] as $r) {
                $baris[] = ['Gudang', $r['nama'], $r['jumlah'], $r['nilai']];
            }
            $baris[] = ['Total', '', '', $n['total']];
            $nama = 'nilai-persediaan-'.today()->toDateString().'.csv';
        } elseif ($jenis === 'pemakaian') {
            $p = $this->laporan->pemakaian($dari, $sampai);
            $kepala = ['Obat'];
            foreach ($p['penjamin'] as $pj) {
                array_push($kepala, "Jumlah $pj", "Nilai $pj (Rp)");
            }
            $baris = [$kepala];
            foreach ($p['baris'] as $r) {
                $sel = [$r['obat']];
                foreach ($r['per'] as $x) {
                    array_push($sel, $x['jumlah'], $x['nilai']);
                }
                $baris[] = $sel;
            }
            $nama = "pemakaian-penjamin-$dari-sd-$sampai.csv";
        } else {
            abort(404);
        }

        AuditLog::catat('ekspor_laporan', null, null, ['jenis' => $jenis, 'dari' => $dari, 'sampai' => $sampai]);

        return response()->streamDownload(function () use ($baris) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            foreach ($baris as $b) {
                fputcsv($out, $b, ';', '"', '');
            }
            fclose($out);
        }, $nama, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
