<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Gudang;
use App\Models\Pengguna;
use App\Models\Peran;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class PenggunaController extends Controller
{
    /** Peran yang wajib terikat ke satu gudang (akses dibatasi ke gudang tersebut). */
    private const PERAN_BERGUDANG = ['staf_gudang', 'petugas_depo'];

    public function index()
    {
        $pengguna = Pengguna::with(['peran', 'gudang'])->orderByDesc('is_aktif')->orderBy('nama_lengkap')->get();

        return view('master.pengguna.index', compact('pengguna'));
    }

    public function create()
    {
        return view('master.pengguna.form', ['pengguna' => new Pengguna(['is_aktif' => true]), ...$this->pilihan()]);
    }

    public function store(Request $request)
    {
        $pengguna = Pengguna::create($this->validasi($request));

        return redirect()->route('master.pengguna.index')->with('sukses', "Akun {$pengguna->username} dibuat.");
    }

    public function edit(Pengguna $pengguna)
    {
        return view('master.pengguna.form', ['pengguna' => $pengguna, ...$this->pilihan()]);
    }

    public function update(Request $request, Pengguna $pengguna)
    {
        $data = $this->validasi($request, $pengguna);

        if ($pengguna->is(auth()->user()) && (! $data['is_aktif'] || (int) $data['id_peran'] !== $pengguna->id_peran)) {
            return back()->withInput()->with('galat', 'Anda tidak bisa menonaktifkan atau mengubah peran akun Anda sendiri.');
        }

        $pengguna->update($data);

        return redirect()->route('master.pengguna.index')->with('sukses', "Akun {$pengguna->username} diperbarui.");
    }

    private function pilihan(): array
    {
        return [
            'peran' => Peran::orderBy('id_peran')->pluck('nama_peran', 'id_peran'),
            'gudang' => Gudang::orderBy('id_gudang')->pluck('nama_gudang', 'id_gudang'),
            'peranBergudang' => Peran::whereIn('nama_peran', array_keys(array_intersect(config('sobat.kode_peran'), self::PERAN_BERGUDANG)))->pluck('id_peran'),
        ];
    }

    private function validasi(Request $request, ?Pengguna $pengguna = null): array
    {
        $data = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'max:50', 'regex:/^[a-z0-9._]+$/', Rule::unique('pengguna', 'username')->ignore($pengguna?->id_pengguna, 'id_pengguna')],
            'id_peran' => ['required', 'exists:peran,id_peran'],
            'id_gudang' => ['nullable', 'exists:gudang,id_gudang'],
            'password' => [$pengguna ? 'nullable' : 'required', 'confirmed', Password::min(8)],
            'is_aktif' => ['boolean'],
        ], ['username.regex' => 'Username hanya huruf kecil, angka, titik, atau garis bawah.'], [
            'nama_lengkap' => 'nama lengkap', 'id_peran' => 'peran', 'id_gudang' => 'gudang', 'password' => 'kata sandi',
        ]);

        $kodePeran = config('sobat.kode_peran')[Peran::find($data['id_peran'])->nama_peran] ?? null;
        if (in_array($kodePeran, self::PERAN_BERGUDANG, true) && empty($data['id_gudang'])) {
            back()->withInput()->withErrors(['id_gudang' => 'Staf gudang dan petugas depo wajib ditugaskan ke satu gudang.'])->throwResponse();
        }
        if (! in_array($kodePeran, self::PERAN_BERGUDANG, true)) {
            $data['id_gudang'] = null;
        }

        if (! empty($data['password'])) {
            $data['password_hash'] = $data['password'];
        }
        unset($data['password']);
        $data['is_aktif'] = (bool) ($data['is_aktif'] ?? false);

        return $data;
    }
}
