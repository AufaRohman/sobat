<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Batch;
use App\Models\Gudang;
use App\Models\KartuStok;
use App\Models\LokasiRak;
use App\Models\StokLokasi;
use App\Services\PembacaBarcode;
use App\Services\StokService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Stock opname (3.2.4): pindai rak, hitung fisik setiap batch, selisih dicatat sebagai
 * penyesuaian di kartu stok (K7). Satu rak per sesi supaya mudah dikerjakan bertahap.
 */
class OpnameController extends Controller
{
    public function __construct(private PembacaBarcode $pembaca, private StokService $stok) {}

    private function idGudang(Request $request): int
    {
        return $request->user()->id_gudang
            ?? (int) $request->query('gudang', $request->session()->get('opname.gudang', Gudang::where('jenis', 'utama')->value('id_gudang')));
    }

    public function index(Request $request)
    {
        $idGudang = $this->idGudang($request);
        $request->session()->put('opname.gudang', $idGudang);

        // Pindai rak → langsung ke halaman hitung rak itu.
        if ($request->filled('rak')) {
            $lokasi = $this->pembaca->cocokkan($request->rak)['lokasi'];
            if (! $lokasi || $lokasi->id_gudang !== $idGudang) {
                return back()->with('galat', 'Barcode rak tidak dikenali di gudang ini.');
            }

            return redirect()->route('opname.show', $lokasi);
        }

        // Batch yang dilewati saat pengecualian FEFO → perlu diperiksa (3.2.2 paragraf akhir).
        $ditandai = AuditLog::where('aksi', 'override_fefo')->where('waktu', '>=', now()->subDays(60))->orderByDesc('id_log')->get()
            ->filter(fn ($l) => ($l->data_baru['id_gudang'] ?? null) === $idGudang && ! empty($l->data_baru['id_batch_dilewati']));

        $riwayat = KartuStok::with(['batch.obat', 'lokasi', 'pengguna'])
            ->where('jenis_transaksi', 'penyesuaian')
            ->whereHas('lokasi', fn ($l) => $l->where('id_gudang', $idGudang))
            ->orderByDesc('id_kartu')->limit(10)->get();

        $rak = LokasiRak::where('id_gudang', $idGudang)->withSum('stok as total', 'jumlah')->orderBy('kode_rak')->orderBy('kode_slot')->get();

        return view('opname.index', [
            'gudang' => Gudang::find($idGudang),
            'semuaGudang' => $request->user()->id_gudang ? null : Gudang::orderBy('id_gudang')->pluck('nama_gudang', 'id_gudang'),
            'ditandai' => $ditandai,
            'riwayat' => $riwayat,
            'rak' => $rak,
        ]);
    }

    public function show(Request $request, LokasiRak $lokasi)
    {
        $this->cekGudang($request, $lokasi);
        $tambahan = collect($request->session()->get("opname.tambahan.{$lokasi->id_lokasi}", []));

        $baris = StokLokasi::with('batch.obat')->where('id_lokasi', $lokasi->id_lokasi)
            ->where(fn ($q) => $q->where('jumlah', '>', 0)->orWhereIn('id_batch', $tambahan))
            ->get()->keyBy('id_batch');
        // Batch yang ditemukan fisik di rak tapi tidak tercatat di sistem (stok sistem 0).
        foreach (Batch::with('obat')->whereIn('id_batch', $tambahan)->whereNotIn('id_batch', $baris->keys())->get() as $b) {
            $baris[$b->id_batch] = new StokLokasi(['id_batch' => $b->id_batch, 'id_lokasi' => $lokasi->id_lokasi, 'jumlah' => 0]);
            $baris[$b->id_batch]->setRelation('batch', $b);
        }

        return view('opname.show', ['lokasi' => $lokasi->load('gudang'), 'baris' => $baris->sortBy(fn ($s) => $s->batch->obat->nama_obat)]);
    }

    /** Batch ditemukan di rak tetapi tidak ada di daftar sistem. */
    public function tambah(Request $request, LokasiRak $lokasi)
    {
        $this->cekGudang($request, $lokasi);
        $batch = $this->pembaca->cocokkan((string) $request->input('kode'))['batch'];
        if (! $batch) {
            return back()->with('galat', 'Label batch tidak dikenali.');
        }
        $kunci = "opname.tambahan.{$lokasi->id_lokasi}";
        $request->session()->put($kunci, array_values(array_unique([...$request->session()->get($kunci, []), $batch->id_batch])));

        return back()->with('sukses', "Batch {$batch->no_batch} ({$batch->obat->nama_obat}) ditambahkan ke daftar hitung.");
    }

    public function store(Request $request, LokasiRak $lokasi)
    {
        $this->cekGudang($request, $lokasi);
        $data = $request->validate([
            'fisik' => ['required', 'array', 'min:1'],
            'fisik.*' => ['required', 'integer', 'min:0', 'max:10000000'],
        ], ['fisik.*.required' => 'Isi jumlah fisik setiap batch (isi 0 jika tidak ditemukan).']);

        $label = "Stock opname {$lokasi->gudang->nama_gudang} {$lokasi->label()}";
        $selisih = DB::transaction(function () use ($data, $lokasi, $label) {
            $hasil = [];
            foreach ($data['fisik'] as $idBatch => $fisik) {
                $batch = Batch::with('obat')->findOrFail($idBatch);
                $beda = $this->stok->sesuaikan($batch, $lokasi, (int) $fisik, $label);
                if ($beda !== 0) {
                    $hasil[] = "{$batch->obat->nama_obat} ({$batch->no_batch}) ".($beda > 0 ? '+' : '').$beda;
                }
            }
            AuditLog::catat('stok_opname', 'stok_lokasi', null, ['lokasi' => $lokasi->label(), 'id_gudang' => $lokasi->id_gudang, 'diperiksa' => count($data['fisik']), 'selisih' => $hasil]);

            return $hasil;
        });
        $request->session()->forget("opname.tambahan.{$lokasi->id_lokasi}");

        $pesan = "Rak {$lokasi->label()}: ".count($data['fisik']).' batch diperiksa. '
            .($selisih ? 'Penyesuaian: '.implode(', ', $selisih).'.' : 'Semua sesuai dengan sistem.');

        return redirect()->route('opname.index')->with('sukses', $pesan);
    }

    private function cekGudang(Request $request, LokasiRak $lokasi): void
    {
        $g = $request->user()->id_gudang;
        abort_if($g && $lokasi->id_gudang !== $g, 403, 'Rak ini bukan milik gudang Anda.');
    }
}
