<?php

namespace App\Http\Controllers;

use App\Models\DetailPermintaan;
use App\Models\Gudang;
use App\Models\LogIntegrasi;
use App\Models\Obat;
use App\Models\Penjamin;
use App\Models\Permintaan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/**
 * Simulasi integrasi SIMRS (proposal 3.5, K6).
 * SIMRS → SOBAT: POST /api/simrs/permintaan (token Bearer). Data valid masuk antrean Obat Keluar;
 * data tidak valid ditolak dan dicatat di log_integrasi (skenario uji Tabel 3.8 no. 9).
 * SOBAT → SIMRS: status "selesai" dicatat oleh ObatKeluarService.
 */
class SimrsController extends Controller
{
    /** Halaman Admin: token, contoh pemanggilan, dan log integrasi. */
    public function index()
    {
        return view('simrs.index', [
            'token' => config('sobat.simrs_token'),
            'log' => LogIntegrasi::orderByDesc('waktu')->orderByDesc('id_log_integrasi')->paginate(20),
            'ringkasan' => LogIntegrasi::selectRaw('arah, status, count(*) as n')->groupBy('arah', 'status')->get(),
        ]);
    }

    public function terima(Request $request)
    {
        $token = (string) config('sobat.simrs_token');
        if ($token === '' || ! hash_equals($token, (string) $request->bearerToken())) {
            return $this->tolak($request, 401, 'Token integrasi tidak valid.');
        }

        $v = Validator::make($request->all(), [
            'no_rm' => ['required', 'string', 'max:30'],
            'penjamin' => ['required', 'string', 'exists:penjamin,nama_penjamin'],
            'gudang' => ['required', 'string', 'exists:gudang,nama_gudang'],
            'item' => ['required', 'array', 'min:1', 'max:50'],
            'item.*.kode_simrs' => ['required', 'string', 'max:50', 'distinct'],
            'item.*.jumlah' => ['required', 'integer', 'min:1', 'max:100000'],
        ]);
        if ($v->fails()) {
            return $this->tolak($request, 422, $v->errors()->first(), $v->errors()->toArray());
        }
        $data = $v->validated();

        // Pencocokan kode obat SIMRS ke master obat. Satu kode tidak dikenal → seluruh permintaan ditolak.
        $kode = collect($data['item'])->pluck('kode_simrs');
        $obat = Obat::whereIn('kode_simrs', $kode)->pluck('id_obat', 'kode_simrs');
        $tidakDikenal = $kode->diff($obat->keys())->values();
        if ($tidakDikenal->isNotEmpty()) {
            return $this->tolak($request, 422, 'Kode obat tidak dikenal: '.$tidakDikenal->implode(', '), ['kode_tidak_dikenal' => $tidakDikenal->all()]);
        }

        $permintaan = DB::transaction(function () use ($data, $obat, $request) {
            $p = Permintaan::create([
                'sumber' => 'simrs', 'no_rm' => $data['no_rm'], 'status' => 'menunggu',
                'id_penjamin' => Penjamin::where('nama_penjamin', $data['penjamin'])->value('id_penjamin'),
                'id_gudang' => Gudang::where('nama_gudang', $data['gudang'])->value('id_gudang'),
            ]);
            foreach ($data['item'] as $i) {
                DetailPermintaan::create(['id_permintaan' => $p->id_permintaan, 'id_obat' => $obat[$i['kode_simrs']], 'jumlah_diminta' => $i['jumlah']]);
            }
            LogIntegrasi::create(['waktu' => now(), 'arah' => 'masuk', 'status' => 'berhasil', 'payload' => $request->all(), 'id_permintaan' => $p->id_permintaan]);

            return $p;
        });

        return response()->json(['status' => 'diterima', 'id_permintaan' => $permintaan->id_permintaan], 201);
    }

    private function tolak(Request $request, int $kodeHttp, string $pesan, array $rincian = [])
    {
        LogIntegrasi::create([
            'waktu' => now(), 'arah' => 'masuk', 'status' => 'gagal',
            // Payload apa adanya (bisa bukan JSON objek), dibatasi agar log tidak membengkak.
            'payload' => $request->isJson() && is_array($request->json()->all()) ? $request->json()->all() : ['mentah' => mb_substr($request->getContent(), 0, 2000)],
            'pesan_error' => mb_substr($pesan, 0, 255),
        ]);

        return response()->json(['status' => 'ditolak', 'pesan' => $pesan, 'rincian' => $rincian], $kodeHttp);
    }
}
