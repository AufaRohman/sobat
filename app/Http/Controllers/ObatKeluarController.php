<?php

namespace App\Http\Controllers;

use App\Models\Batch;
use App\Models\DetailPermintaan;
use App\Models\Obat;
use App\Models\Pengguna;
use App\Models\Penjamin;
use App\Models\Permintaan;
use App\Services\ObatKeluarService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/** Permintaan & pengeluaran obat (proposal 3.2.2). */
class ObatKeluarController extends Controller
{
    public function __construct(private ObatKeluarService $layanan) {}

    private function idGudang(Request $request): int
    {
        return $request->user()->id_gudang ?? abort(403, 'Akun Anda belum ditugaskan ke gudang.');
    }

    private function milikGudang(Request $request, Permintaan $permintaan): void
    {
        abort_unless($permintaan->id_gudang === $this->idGudang($request), 403, 'Permintaan ini milik gudang lain.');
    }

    public function index(Request $request)
    {
        $idGudang = $this->idGudang($request);
        $dasar = Permintaan::with(['penjamin', 'detail.obat'])->where('id_gudang', $idGudang);

        return view('obat-keluar.index', [
            'antrean' => (clone $dasar)->whereIn('status', ['menunggu', 'diproses'])->orderByRaw("status = 'diproses' desc")->orderBy('id_permintaan')->get(),
            'selesai' => (clone $dasar)->where('status', 'selesai')->orderByDesc('updated_at')->limit(10)->get(),
        ]);
    }

    public function create()
    {
        return view('obat-keluar.create', [
            'penjamin' => Penjamin::orderBy('id_penjamin')->pluck('nama_penjamin', 'id_penjamin'),
            'obat' => Obat::orderBy('nama_obat')->pluck('nama_obat', 'id_obat'),
        ]);
    }

    /** Permintaan manual (resep diinput petugas). Permintaan dari SIMRS masuk lewat API (hari Minggu). */
    public function store(Request $request)
    {
        $idGudang = $this->idGudang($request);
        $request->merge(['item' => collect($request->input('item', []))->filter(fn ($i) => ! empty($i['id_obat']))->values()->all()]);

        $data = $request->validate([
            'no_rm' => ['required', 'string', 'max:30'],
            'id_penjamin' => ['required', 'exists:penjamin,id_penjamin'],
            'item' => ['required', 'array', 'min:1'],
            'item.*.id_obat' => ['required', 'distinct', 'exists:obat,id_obat'],
            'item.*.jumlah' => ['required', 'integer', 'min:1', 'max:100000'],
        ], ['item.required' => 'Isi minimal satu obat.', 'item.*.id_obat.distinct' => 'Obat yang sama tidak boleh diisi dua kali.'],
            ['no_rm' => 'nomor rekam medis', 'id_penjamin' => 'penjamin']);

        $permintaan = DB::transaction(function () use ($data, $idGudang) {
            $p = Permintaan::create(['sumber' => 'manual', 'no_rm' => $data['no_rm'], 'id_penjamin' => $data['id_penjamin'], 'id_gudang' => $idGudang, 'status' => 'menunggu']);
            foreach ($data['item'] as $i) {
                DetailPermintaan::create(['id_permintaan' => $p->id_permintaan, 'id_obat' => $i['id_obat'], 'jumlah_diminta' => $i['jumlah']]);
            }

            return $p;
        });

        return redirect()->route('obat-keluar.show', $permintaan)->with('sukses', 'Permintaan masuk antrean.');
    }

    /** Proses permintaan: petunjuk pengambilan + kolom scan. */
    public function show(Request $request, Permintaan $permintaan)
    {
        $this->milikGudang($request, $permintaan);
        if ($permintaan->status === 'menunggu') {
            $permintaan->update(['status' => 'diproses']); // 3.2.2 langkah 3
        }
        $permintaan->load(['penjamin', 'detail.obat', 'detail.pengambilan.batch', 'detail.pengambilan.penyetuju']);

        return view('obat-keluar.show', [
            'permintaan' => $permintaan,
            'petunjuk' => $this->layanan->petunjuk($permintaan),
            'hasil' => session('hasil'),
        ]);
    }

    public function scan(Request $request, Permintaan $permintaan)
    {
        $this->milikGudang($request, $permintaan);
        $request->validate(['kode' => ['required', 'string', 'max:200']]);
        abort_if($permintaan->status === 'selesai', 422, 'Permintaan sudah selesai.');

        $permintaan->load('detail');
        $hasil = $this->layanan->scan($permintaan, $request->kode);

        return redirect()->route('obat-keluar.show', $permintaan)->with('hasil', $hasil);
    }

    /** Pengecualian FEFO: Kepala IF menyetujui di tempat dengan akunnya sendiri (K1). */
    public function pengecualian(Request $request, Permintaan $permintaan)
    {
        $this->milikGudang($request, $permintaan);
        $data = $request->validate([
            'id_batch' => ['required', 'exists:batch,id_batch'],
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
            'alasan' => ['required', 'string', 'min:5', 'max:255'],
        ], [], ['username' => 'username Kepala IF', 'password' => 'kata sandi Kepala IF', 'alasan' => 'alasan pengecualian']);

        $penyetuju = Pengguna::where('username', $data['username'])->where('is_aktif', true)->first();
        if (! $penyetuju || ! Hash::check($data['password'], $penyetuju->password_hash) || ! $penyetuju->bolehAkses('override_fefo')) {
            \App\Models\AuditLog::catat('override_ditolak', 'pengambilan', null, ['id_permintaan' => $permintaan->id_permintaan, 'username' => $data['username']]);

            return back()->withInput($request->except('password'))
                ->withErrors(['username' => 'Persetujuan ditolak: hanya Kepala Instalasi Farmasi dengan akun aktif yang dapat menyetujui pengecualian.'])
                ->with('hasil', ['status' => 'gagal', 'pesan' => 'SCAN GAGAL', 'alasan' => 'Menunggu persetujuan pengecualian.', 'petunjuk' => [], 'id_batch' => (int) $data['id_batch']]);
        }

        $permintaan->load('detail');
        $hasil = $this->layanan->override($permintaan, Batch::with('obat')->find($data['id_batch']), $penyetuju, $data['alasan']);

        return redirect()->route('obat-keluar.show', $permintaan)->with('hasil', $hasil);
    }
}
