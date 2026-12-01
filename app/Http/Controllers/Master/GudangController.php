<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Gudang;
use App\Models\LokasiRak;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class GudangController extends Controller
{
    public function index()
    {
        $gudang = Gudang::withCount('lokasi')->orderBy('id_gudang')->get();

        return view('master.gudang.index', compact('gudang'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nama_gudang' => ['required', 'string', 'max:100', 'unique:gudang,nama_gudang'],
            'jenis' => ['required', Rule::in(['utama', 'depo'])],
        ], [], ['nama_gudang' => 'nama gudang']);

        $gudang = Gudang::create($data);

        return redirect()->route('master.gudang.show', $gudang)->with('sukses', "Gudang {$gudang->nama_gudang} dibuat. Tambahkan raknya di bawah.");
    }

    public function show(Gudang $gudang)
    {
        $rak = $gudang->lokasi()
            ->withSum('stok as total_stok', 'jumlah')
            ->orderBy('kode_rak')->orderBy('kode_slot')
            ->get()
            ->groupBy('kode_rak');

        return view('master.gudang.show', compact('gudang', 'rak'));
    }

    /** Tambah satu rak sekaligus beberapa slot: A-01 … A-06. */
    public function storeRak(Request $request, Gudang $gudang)
    {
        $data = $request->validate([
            'kode_rak' => ['required', 'string', 'max:10', 'regex:/^[A-Za-z0-9]+$/'],
            'jumlah_slot' => ['required', 'integer', 'min:1', 'max:50'],
            'kondisi_simpan' => ['required', Rule::in(array_keys(config('sobat.kondisi_simpan')))],
        ], ['kode_rak.regex' => 'Kode rak hanya huruf/angka tanpa spasi, mis. A atau K2.'], [
            'kode_rak' => 'kode rak', 'jumlah_slot' => 'jumlah slot', 'kondisi_simpan' => 'kondisi simpan',
        ]);

        $kodeRak = strtoupper($data['kode_rak']);
        $terakhir = (int) $gudang->lokasi()->where('kode_rak', $kodeRak)->max('kode_slot');
        $prefixBarcode = 'RAK-'.strtoupper(Str::slug($gudang->nama_gudang === 'Gudang Utama' ? 'utama' : $gudang->nama_gudang, '')).'-'.$kodeRak;

        for ($i = $terakhir + 1; $i <= $terakhir + $data['jumlah_slot']; $i++) {
            $slot = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            LokasiRak::create([
                'id_gudang' => $gudang->id_gudang,
                'kode_rak' => $kodeRak,
                'kode_slot' => $slot,
                'kode_barcode_rak' => "$prefixBarcode-$slot",
                'kondisi_simpan' => $data['kondisi_simpan'],
            ]);
        }

        return back()->with('sukses', "Rak $kodeRak: {$data['jumlah_slot']} slot ditambahkan.");
    }

    public function label(Gudang $gudang)
    {
        $lokasi = $gudang->lokasi()->orderBy('kode_rak')->orderBy('kode_slot')->get();

        return view('label.rak', compact('gudang', 'lokasi'));
    }
}
