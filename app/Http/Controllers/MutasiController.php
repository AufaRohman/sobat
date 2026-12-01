<?php

namespace App\Http\Controllers;

use App\Models\Gudang;
use App\Models\Mutasi;
use App\Models\Obat;
use App\Services\MutasiService;
use App\Services\PembacaBarcode;
use App\Services\RekomendasiLokasi;
use Illuminate\Http\Request;

/** Mutasi antargudang (proposal 3.2.3, Tabel 3.2). */
class MutasiController extends Controller
{
    public function __construct(private MutasiService $layanan, private PembacaBarcode $pembaca) {}

    /** Setiap petugas hanya melihat & mengubah mutasi gudang tempat ia ditugaskan (3.2.3). */
    private function bolehLihat(Request $request, Mutasi $mutasi): void
    {
        $g = $request->user()->id_gudang;
        abort_unless(! $g || in_array($g, [$mutasi->gudang_asal, $mutasi->gudang_tujuan], true), 403, 'Mutasi ini bukan milik gudang Anda.');
    }

    public function index(Request $request)
    {
        $g = $request->user()->id_gudang;
        $mutasi = Mutasi::with(['asal', 'tujuan', 'pengaju', 'detail'])
            ->when($g, fn ($q) => $q->where(fn ($w) => $w->where('gudang_asal', $g)->orWhere('gudang_tujuan', $g)))
            ->orderByRaw("case status when 'diajukan' then 0 when 'disetujui' then 1 when 'dikirim' then 2 else 3 end")
            ->orderByDesc('id_mutasi')
            ->paginate(15);

        return view('mutasi.index', compact('mutasi'));
    }

    public function create(Request $request)
    {
        abort_unless($request->user()->bolehAkses('ajukan_mutasi') && $request->user()->id_gudang, 403);
        $asal = Gudang::where('jenis', 'utama')->get();
        $obat = Obat::orderBy('nama_obat')->get()->mapWithKeys(fn ($o) => [$o->id_obat => $o->nama_obat]);

        return view('mutasi.create', compact('asal', 'obat'));
    }

    public function store(Request $request)
    {
        abort_unless($request->user()->bolehAkses('ajukan_mutasi') && $request->user()->id_gudang, 403);
        $request->merge(['item' => collect($request->input('item', []))->filter(fn ($i) => ! empty($i['id_obat']))->values()->all()]);
        $data = $request->validate([
            'gudang_asal' => ['required', 'exists:gudang,id_gudang', 'not_in:'.$request->user()->id_gudang],
            'item' => ['required', 'array', 'min:1'],
            'item.*.id_obat' => ['required', 'distinct', 'exists:obat,id_obat'],
            'item.*.jumlah' => ['required', 'integer', 'min:1'],
        ], ['item.required' => 'Isi minimal satu obat.', 'item.*.id_obat.distinct' => 'Obat yang sama tidak boleh diisi dua kali.',
            'gudang_asal.not_in' => 'Gudang asal tidak boleh sama dengan gudang Anda.'], ['gudang_asal' => 'gudang asal']);
        $mutasi = $this->layanan->ajukan($request->user(), Gudang::find($data['gudang_asal']), $data['item']);

        return redirect()->route('mutasi.show', $mutasi)->with('sukses', 'Mutasi diajukan. Menunggu persetujuan gudang utama.');
    }

    public function show(Request $request, Mutasi $mutasi, RekomendasiLokasi $rekomendasi)
    {
        $this->bolehLihat($request, $mutasi);
        $mutasi->load(['asal', 'tujuan', 'pengaju', 'penyetuju', 'pengirim', 'penerima', 'detail.batch.obat']);
        $pengguna = $request->user();
        $terpindai = session("mutasi.{$mutasi->id_mutasi}.terpindai", []);

        $saran = $mutasi->status === 'dikirim'
            ? $mutasi->detail->mapWithKeys(fn ($d) => [$d->id_detail_mutasi => $rekomendasi->untuk($d->batch->obat, $mutasi->gudang_tujuan)])
            : collect();

        return view('mutasi.show', [
            'mutasi' => $mutasi,
            'terpindai' => $terpindai,
            'saran' => $saran,
            'bolehSetujui' => $mutasi->status === 'diajukan' && $pengguna->bolehAkses('setujui_mutasi') && (! $pengguna->id_gudang || $pengguna->id_gudang === $mutasi->gudang_asal),
            'bolehKirim' => $mutasi->status === 'disetujui' && $pengguna->id_gudang === $mutasi->gudang_asal,
            'bolehTerima' => $mutasi->status === 'dikirim' && $pengguna->id_gudang === $mutasi->gudang_tujuan,
        ]);
    }

    public function setujui(Request $request, Mutasi $mutasi)
    {
        $this->cekPenyetuju($request, $mutasi);
        $this->layanan->setujui($mutasi, $request->user());

        return back()->with('sukses', 'Mutasi disetujui. Batch dipilih FEFO Engine; staf gudang dapat mengambil dan mengirimnya.');
    }

    public function tolak(Request $request, Mutasi $mutasi)
    {
        $this->cekPenyetuju($request, $mutasi);
        $data = $request->validate(['alasan' => ['required', 'string', 'min:3', 'max:255']], [], ['alasan' => 'alasan penolakan']);
        $this->layanan->tolak($mutasi, $request->user(), $data['alasan']);

        return back()->with('sukses', 'Mutasi ditolak.');
    }

    /** Pindai batch yang diambil untuk dikirim (sama seperti Obat Keluar, Tabel 3.2). */
    public function scanKirim(Request $request, Mutasi $mutasi)
    {
        abort_unless($mutasi->status === 'disetujui' && $request->user()->id_gudang === $mutasi->gudang_asal, 403);
        $batch = $this->pembaca->cocokkan((string) $request->input('kode'))['batch'];
        $kunci = "mutasi.{$mutasi->id_mutasi}.terpindai";

        if (! $batch || ! $mutasi->detail()->where('id_batch', $batch->id_batch)->exists()) {
            return back()->with('galat', 'SCAN GAGAL: batch '.($batch?->no_batch ?? 'tidak dikenal').' bukan batch yang ditentukan untuk mutasi ini.');
        }
        session([$kunci => array_values(array_unique([...session($kunci, []), $batch->id_batch]))]);

        return back()->with('sukses', "Batch {$batch->no_batch} ({$batch->obat->nama_obat}) siap dikirim.");
    }

    public function kirim(Request $request, Mutasi $mutasi)
    {
        abort_unless($request->user()->id_gudang === $mutasi->gudang_asal, 403);
        $kunci = "mutasi.{$mutasi->id_mutasi}.terpindai";
        $this->layanan->kirim($mutasi, $request->user(), session($kunci, []));
        session()->forget($kunci);

        return back()->with('sukses', 'Obat dikirim. Stok gudang asal berkurang; obat berstatus dalam perjalanan.');
    }

    public function terima(Request $request, Mutasi $mutasi)
    {
        abort_unless($request->user()->id_gudang === $mutasi->gudang_tujuan, 403);
        $terima = collect($request->input('terima', []))->map(fn ($isi) => [
            'jumlah_diterima' => $isi['jumlah_diterima'] ?? null,
            'id_lokasi' => ($kode = trim($isi['rak'] ?? '')) !== '' ? $this->pembaca->cocokkan($kode)['lokasi']?->id_lokasi : null,
        ])->all();

        $this->layanan->terima($mutasi, $request->user(), $terima);

        return back()->with('sukses', 'Mutasi diterima. Stok depo bertambah.');
    }

    private function cekPenyetuju(Request $request, Mutasi $mutasi): void
    {
        $u = $request->user();
        abort_unless($u->bolehAkses('setujui_mutasi') && (! $u->id_gudang || $u->id_gudang === $mutasi->gudang_asal), 403);
    }
}
