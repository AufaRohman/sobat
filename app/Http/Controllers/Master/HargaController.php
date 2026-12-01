<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\HargaObat;
use App\Models\Obat;
use App\Models\Penjamin;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Harga jual per obat per penjamin (Umum/BPJS). Harga tidak pernah ditimpa:
 * perubahan harga = baris baru dengan tanggal berlaku_mulai, sehingga riwayat tersimpan.
 */
class HargaController extends Controller
{
    public function index(Request $request)
    {
        $penjamin = Penjamin::orderBy('id_penjamin')->get();
        $obat = Obat::query()
            ->when($request->q, fn ($q, $cari) => $q->where('nama_obat', 'like', "%$cari%"))
            ->orderBy('nama_obat')
            ->paginate(20)
            ->withQueryString();

        return view('master.harga.index', compact('obat', 'penjamin'));
    }

    public function show(Obat $obat)
    {
        $penjamin = Penjamin::orderBy('id_penjamin')->get();
        $riwayat = $obat->harga()->with('penjamin')->orderByDesc('berlaku_mulai')->orderBy('id_penjamin')->get();

        return view('master.harga.show', compact('obat', 'penjamin', 'riwayat'));
    }

    public function store(Request $request, Obat $obat)
    {
        $data = $request->validate([
            'id_penjamin' => ['required', 'exists:penjamin,id_penjamin'],
            'harga_jual' => ['required', 'numeric', 'min:0', 'max:9999999999'],
            'berlaku_mulai' => ['required', 'date', Rule::unique('harga_obat')->where(fn ($q) => $q
                ->where('id_obat', $obat->id_obat)->where('id_penjamin', $request->id_penjamin))],
        ], ['berlaku_mulai.unique' => 'Sudah ada harga untuk penjamin ini pada tanggal tersebut.'], [
            'id_penjamin' => 'penjamin', 'harga_jual' => 'harga jual', 'berlaku_mulai' => 'tanggal berlaku',
        ]);

        HargaObat::create([...$data, 'id_obat' => $obat->id_obat]);

        return back()->with('sukses', 'Harga baru disimpan. Harga lama tetap tersimpan sebagai riwayat.');
    }
}
