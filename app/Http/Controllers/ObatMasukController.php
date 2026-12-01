<?php

namespace App\Http\Controllers;

use App\Models\Batch;
use App\Models\LokasiRak;
use App\Models\Obat;
use App\Models\Penerimaan;
use App\Models\Penjamin;
use App\Models\Supplier;
use App\Services\PembacaBarcode;
use App\Services\RekomendasiLokasi;
use App\Services\StokService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Penerimaan obat dari supplier (proposal 3.2.1, Gambar 3.2). */
class ObatMasukController extends Controller
{
    public function __construct(
        private PembacaBarcode $pembaca,
        private RekomendasiLokasi $rekomendasi,
        private StokService $stok,
    ) {}

    private function idGudang(Request $request): int
    {
        return $request->user()->id_gudang ?? abort(403, 'Akun Anda belum ditugaskan ke gudang.');
    }

    public function index(Request $request)
    {
        $idGudang = $this->idGudang($request);
        $penerimaan = Penerimaan::query()
            ->with(['supplier', 'pengguna'])
            ->withCount('batch')
            ->whereHas('batch.stokLokasi.lokasi', fn ($q) => $q->where('id_gudang', $idGudang))
            ->orderByDesc('id_penerimaan')
            ->paginate(15);

        return view('obat-masuk.index', compact('penerimaan'));
    }

    public function create()
    {
        return view('obat-masuk.create', [
            'supplier' => Supplier::orderBy('nama_supplier')->pluck('nama_supplier', 'id_supplier'),
            'minHari' => config('sobat.min_sisa_hari_terima'),
        ]);
    }

    /** Langkah 2: pindai barcode kemasan → data obat, batch, kedaluwarsa, rekomendasi lokasi. */
    public function scan(Request $request)
    {
        $request->validate(['kode' => ['required', 'string', 'max:200']]);
        $hasil = $this->pembaca->cocokkan($request->kode);

        if (! $hasil['obat']) {
            return response()->json(['pesan' => $hasil['pesan'] ?? 'Barcode tidak dikenali sebagai kemasan obat.'], 422);
        }
        if (in_array($hasil['jenis'], ['label_batch', 'rak'], true)) {
            return response()->json(['pesan' => 'Ini label internal SOBAT. Pindai barcode pada kemasan obat dari supplier.'], 422);
        }

        $obat = $hasil['obat'];
        if ($hasil['batch']) {
            return response()->json(['pesan' => "Batch {$hasil['no_batch']} untuk {$obat->nama_obat} sudah pernah diterima. Nomor batch tidak boleh ganda."], 422);
        }

        $rek = $this->rekomendasi->untuk($obat, $this->idGudang($request));
        $harga = Penjamin::orderBy('id_penjamin')->get()->mapWithKeys(fn ($p) => [$p->nama_penjamin => $obat->hargaBerlaku($p->id_penjamin)?->harga_jual]);

        return response()->json([
            'obat' => [
                'id_obat' => $obat->id_obat,
                'nama_obat' => $obat->nama_obat,
                'golongan' => config('sobat.golongan')[$obat->golongan] ?? $obat->golongan,
                'kondisi_simpan' => config('sobat.kondisi_simpan')[$obat->kondisi_simpan] ?? $obat->kondisi_simpan,
                'is_lasa' => $obat->is_lasa,
                'khusus' => in_array($obat->golongan, config('sobat.golongan_lemari_khusus'), true),
            ],
            'no_batch' => $hasil['no_batch'],
            'kedaluwarsa' => $hasil['kedaluwarsa'],
            'dari_barcode' => $hasil['jenis'] === 'gs1' && $hasil['no_batch'] && $hasil['kedaluwarsa'],
            'harga_jual' => $harga,
            'rekomendasi' => $rek['lokasi'] ? ['id_lokasi' => $rek['lokasi']->id_lokasi, 'label' => $rek['lokasi']->label()] : null,
            'alasan' => $rek['alasan'],
        ]);
    }

    /** Langkah 6: pindai barcode rak sebagai konfirmasi penempatan. */
    public function rak(Request $request)
    {
        $data = $request->validate(['kode' => ['required', 'string'], 'id_obat' => ['required', 'exists:obat,id_obat']]);
        $hasil = $this->pembaca->cocokkan($data['kode']);

        if (! $hasil['lokasi']) {
            return response()->json(['pesan' => 'Bukan barcode rak yang terdaftar. Pindai label pada rak.'], 422);
        }
        $galat = $this->rekomendasi->periksa(Obat::find($data['id_obat']), $hasil['lokasi'], $this->idGudang($request));
        if ($galat) {
            return response()->json(['pesan' => $galat], 422);
        }

        return response()->json(['id_lokasi' => $hasil['lokasi']->id_lokasi, 'label' => $hasil['lokasi']->label()]);
    }

    /** Langkah 3–7: validasi & simpan seluruh penerimaan dalam satu transaksi. */
    public function store(Request $request)
    {
        $idGudang = $this->idGudang($request);
        $minTanggal = today()->addDays(config('sobat.min_sisa_hari_terima'))->toDateString();

        $data = $request->validate([
            'id_supplier' => ['required', 'exists:supplier,id_supplier'],
            'no_faktur' => ['required', 'string', 'max:50'],
            'tgl_terima' => ['required', 'date', 'before_or_equal:today'],
            'item' => ['required', 'array', 'min:1'],
            'item.*.id_obat' => ['required', 'exists:obat,id_obat'],
            'item.*.no_batch' => ['required', 'string', 'max:50', 'distinct'],
            'item.*.tgl_kedaluwarsa' => ['required', 'date', 'after_or_equal:'.$minTanggal],
            'item.*.jumlah' => ['required', 'integer', 'min:1', 'max:1000000'],
            'item.*.harga_beli' => ['required', 'numeric', 'min:0'],
            'item.*.id_lokasi' => ['required', 'exists:lokasi_rak,id_lokasi'],
        ], [
            'item.required' => 'Belum ada obat yang dipindai.',
            'item.*.no_batch.distinct' => 'Nomor batch yang sama tidak boleh tercatat ganda dalam satu penerimaan.',
            'item.*.tgl_kedaluwarsa.after_or_equal' => 'Masa simpan kurang dari '.config('sobat.min_sisa_hari_terima').' hari (batas minimum rumah sakit).',
            'item.*.jumlah.min' => 'Jumlah harus lebih dari nol.',
        ], ['id_supplier' => 'supplier', 'no_faktur' => 'nomor faktur', 'tgl_terima' => 'tanggal terima']);

        if (Penerimaan::where('id_supplier', $data['id_supplier'])->where('no_faktur', $data['no_faktur'])->exists()) {
            throw ValidationException::withMessages(['no_faktur' => 'Faktur ini sudah pernah dicatat untuk supplier tersebut.']);
        }

        foreach ($data['item'] as $i => $item) {
            $obat = Obat::find($item['id_obat']);
            if (Batch::where('id_obat', $obat->id_obat)->where('no_batch', $item['no_batch'])->exists()) {
                throw ValidationException::withMessages(["item.$i.no_batch" => "Batch {$item['no_batch']} ({$obat->nama_obat}) sudah pernah diterima."]);
            }
            if ($galat = $this->rekomendasi->periksa($obat, LokasiRak::find($item['id_lokasi']), $idGudang)) {
                throw ValidationException::withMessages(["item.$i.id_lokasi" => "{$obat->nama_obat}: $galat"]);
            }
        }

        $penerimaan = DB::transaction(function () use ($data, $request) {
            $penerimaan = Penerimaan::create([
                'id_supplier' => $data['id_supplier'],
                'id_pengguna' => $request->user()->id_pengguna,
                'no_faktur' => $data['no_faktur'],
                'tgl_terima' => $data['tgl_terima'],
            ]);

            foreach ($data['item'] as $item) {
                $batch = Batch::create([
                    'id_obat' => $item['id_obat'],
                    'id_penerimaan' => $penerimaan->id_penerimaan,
                    'no_batch' => $item['no_batch'],
                    'tgl_kedaluwarsa' => $item['tgl_kedaluwarsa'],
                    'tgl_masuk' => now(), // waktu server (3.2.1 langkah 3)
                    'harga_beli' => $item['harga_beli'],
                    'status' => 'aktif',
                ]);
                $this->stok->tambah($batch, LokasiRak::find($item['id_lokasi']), (int) $item['jumlah'], 'masuk', "Penerimaan {$data['no_faktur']}");
            }

            return $penerimaan;
        });

        return response()->json([
            'pesan' => 'Penerimaan disimpan, stok bertambah.',
            'url' => route('obat-masuk.show', $penerimaan),
        ]);
    }

    public function show(Penerimaan $penerimaan)
    {
        $penerimaan->load(['supplier', 'pengguna', 'batch.obat', 'batch.stokLokasi.lokasi']);

        return view('obat-masuk.show', compact('penerimaan'));
    }

    public function label(Penerimaan $penerimaan)
    {
        $batch = $penerimaan->batch()->with('obat')->get();

        return view('label.batch', ['batch' => $batch, 'judul' => "Faktur {$penerimaan->no_faktur}"]);
    }
}
