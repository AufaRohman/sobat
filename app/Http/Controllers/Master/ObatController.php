<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Obat;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ObatController extends Controller
{
    public function index(Request $request)
    {
        $obat = Obat::query()
            ->when($request->q, fn ($q, $cari) => $q->where(fn ($w) => $w
                ->where('nama_obat', 'like', "%$cari%")
                ->orWhere('kode_barcode', 'like', "%$cari%")
                ->orWhere('kode_simrs', 'like', "%$cari%")))
            ->when($request->golongan, fn ($q, $g) => $q->where('golongan', $g))
            ->withSum('stokLokasi as total_stok', 'stok_lokasi.jumlah')
            ->orderBy('nama_obat')
            ->paginate(15)
            ->withQueryString();

        return view('master.obat.index', compact('obat'));
    }

    public function create()
    {
        return view('master.obat.form', ['obat' => new Obat(['kondisi_simpan' => 'suhu_ruang', 'stok_minimum' => 0])]);
    }

    public function store(Request $request)
    {
        $obat = Obat::create($this->validasi($request));

        return redirect()->route('master.obat.index')->with('sukses', "Obat {$obat->nama_obat} ditambahkan. Jangan lupa isi harganya di menu Harga.");
    }

    public function edit(Obat $obat)
    {
        return view('master.obat.form', compact('obat'));
    }

    public function update(Request $request, Obat $obat)
    {
        $obat->update($this->validasi($request, $obat));

        return redirect()->route('master.obat.index')->with('sukses', "Data {$obat->nama_obat} diperbarui.");
    }

    /**
     * Barcode tiruan kemasan pabrik (GS1) untuk uji coba Obat Masuk tanpa kemasan asli.
     * Batch "U…" belum ada di database, jadi bisa diterima sebagai kedatangan baru.
     */
    public function barcodeUji(Request $request)
    {
        // "Seri" membuat nomor batch baru, supaya latihan demo tidak bentrok dengan batch yang sudah diterima.
        $seri = max(1, (int) $request->query('seri', 1));
        $kode = today()->format('md').($seri > 1 ? 'S'.$seri : '');
        $contoh = [];

        foreach (Obat::orderBy('nama_obat')->get() as $o) {
            $ed = today()->addYears(2)->startOfMonth()->addDays(14);
            $batch = 'U'.str_pad((string) $o->id_obat, 2, '0', STR_PAD_LEFT).$kode;
            $contoh[] = [
                'nama' => $o->nama_obat, 'batch' => $batch, 'ed' => $ed->format('d/m/Y'), 'catatan' => null,
                'jenis' => 'gs1datamatrix',
                // Urutan AI: (01) GTIN, (17) kedaluwarsa, (10) batch di akhir agar tetap terbaca
                // walau scanner USB tidak mengirim karakter pemisah GS.
                'teks' => '(01)'.$o->kode_barcode.'(17)'.$ed->format('ymd').'(10)'.$batch,
            ];
        }

        $pct = Obat::where('kode_simrs', 'SIM-PCT500')->first() ?? Obat::first();
        if ($pct) {
            $dekat = today()->addDays(30);
            $contoh[] = ['nama' => $pct->nama_obat, 'batch' => 'UDEKAT', 'ed' => $dekat->format('d/m/Y'),
                'catatan' => 'masa simpan kurang dari '.config('sobat.min_sisa_hari_terima').' hari', 'jenis' => 'gs1datamatrix',
                'teks' => '(01)'.$pct->kode_barcode.'(17)'.$dekat->format('ymd').'(10)UDEKAT'];
            $contoh[] = ['nama' => $pct->nama_obat.' (barcode 1D, tanpa batch)', 'batch' => null, 'ed' => null,
                'catatan' => null, 'jenis' => 'code128', 'teks' => ltrim($pct->kode_barcode, '0')];
        }
        $contoh[] = ['nama' => 'Obat tidak terdaftar', 'batch' => 'X1', 'ed' => today()->addYear()->format('d/m/Y'),
            'catatan' => 'belum ada di master obat', 'jenis' => 'gs1datamatrix',
            'teks' => '(01)09999999999994(17)'.today()->addYear()->format('ymd').'(10)X1'];

        return view('master.obat.barcode-uji', compact('contoh', 'seri'));
    }

    /** Digit terakhir GTIN adalah check digit (algoritma GS1 mod-10). */
    public static function gtinValid(string $gtin): bool
    {
        if (! ctype_digit($gtin) || strlen($gtin) < 8) {
            return false;
        }
        $isi = strrev(substr($gtin, 0, -1));
        $jumlah = 0;
        for ($i = 0; $i < strlen($isi); $i++) {
            $jumlah += (int) $isi[$i] * ($i % 2 === 0 ? 3 : 1);
        }

        return (10 - $jumlah % 10) % 10 === (int) substr($gtin, -1);
    }

    private function validasi(Request $request, ?Obat $obat = null): array
    {
        // GTIN disimpan 14 digit supaya cocok dengan hasil pindai (EAN-13 diberi nol di depan).
        if ($request->filled('kode_barcode') && ctype_digit($request->kode_barcode)) {
            $request->merge(['kode_barcode' => str_pad($request->kode_barcode, 14, '0', STR_PAD_LEFT)]);
        }

        $data = $request->validate([
            'kode_barcode' => ['required', 'digits_between:8,14', Rule::unique('obat', 'kode_barcode')->ignore($obat?->id_obat, 'id_obat'),
                fn ($attr, $nilai, $gagal) => self::gtinValid($nilai) ?: $gagal('Digit pemeriksa GTIN tidak valid. Periksa kembali kode barcode.')],
            'kode_simrs' => ['nullable', 'string', 'max:50', Rule::unique('obat', 'kode_simrs')->ignore($obat?->id_obat, 'id_obat')],
            'nama_obat' => ['required', 'string', 'max:150'],
            'bentuk_sediaan' => ['required', Rule::in(array_keys(config('sobat.bentuk_sediaan')))],
            'golongan' => ['required', Rule::in(array_keys(config('sobat.golongan')))],
            'kondisi_simpan' => ['required', Rule::in(array_keys(config('sobat.kondisi_simpan')))],
            'stok_minimum' => ['required', 'integer', 'min:0'],
            'is_lasa' => ['boolean'],
            'is_fornas' => ['boolean'],
        ], [], [
            'kode_barcode' => 'kode barcode (GTIN)', 'kode_simrs' => 'kode SIMRS', 'nama_obat' => 'nama obat',
            'bentuk_sediaan' => 'bentuk sediaan', 'kondisi_simpan' => 'kondisi simpan', 'stok_minimum' => 'stok minimum',
        ]);

        if (in_array($data['golongan'], config('sobat.golongan_lemari_khusus'), true) && $data['kondisi_simpan'] !== 'lemari_khusus') {
            back()->withInput()->withErrors(['kondisi_simpan' => 'Narkotika dan psikotropika wajib disimpan di lemari khusus.'])->throwResponse();
        }

        return $data;
    }
}
