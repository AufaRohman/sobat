@extends('layouts.app')

@section('judul', 'Mutasi #'.$mutasi->id_mutasi)

@php
    $urutan = ['diajukan', 'disetujui', 'dikirim', 'diterima'];
    $posisi = $mutasi->status === 'ditolak' ? 1 : array_search($mutasi->status, $urutan);
    $tahap = [
        ['Diajukan', $mutasi->pengaju, $mutasi->created_at, 'Petugas depo'],
        [$mutasi->status === 'ditolak' ? 'Ditolak' : 'Disetujui', $mutasi->penyetuju, $mutasi->tgl_disetujui, 'Staf gudang / Kepala IF'],
        ['Dikirim', $mutasi->pengirim, $mutasi->tgl_dikirim, 'Staf gudang utama'],
        ['Diterima', $mutasi->penerima, $mutasi->tgl_diterima, 'Petugas depo'],
    ];
    $angka = fn ($n) => number_format($n, 0, ',', '.');
@endphp

@section('isi')
<x-judul-halaman :judul="'Mutasi #'.$mutasi->id_mutasi" kecil="Mutasi antargudang" :sub="$mutasi->asal->nama_gudang.' → '.$mutasi->tujuan->nama_gudang">
    <x-tombol jenis="sekunder" :href="route('mutasi.index')">← Semua mutasi</x-tombol>
</x-judul-halaman>

@error('status')<div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">{{ $message }}</div>@enderror
@error('kirim')<div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">{{ $message }}</div>@enderror

{{-- Linimasa Tabel 3.2 --}}
<ol class="mb-6 grid gap-3 sm:grid-cols-4" aria-label="Tahapan mutasi">
    @foreach ($tahap as $i => [$label, $pelaku, $waktu, $peran])
        @php
            $tolak = $mutasi->status === 'ditolak' && $i === 1;
            $lewat = $i < $posisi || ($i === $posisi && $mutasi->status !== 'ditolak') || $tolak;
            $aktif = $i === $posisi + 1 && ! in_array($mutasi->status, ['ditolak', 'diterima']);
        @endphp
        <li class="rounded-2xl p-4 ring-1 {{ $tolak ? 'bg-red-50 ring-red-200' : ($lewat ? 'bg-white shadow-kartu ring-emerald-200' : ($aktif ? 'bg-white shadow-kartu ring-teal-400' : 'bg-slate-50 ring-slate-200')) }}"
            @if ($aktif) aria-current="step" @endif>
            <div class="flex items-center gap-2">
                <span class="grid h-7 w-7 place-items-center rounded-full text-xs font-semibold {{ $tolak ? 'bg-red-600 text-white' : ($lewat ? 'bg-emerald-600 text-white' : ($aktif ? 'bg-teal-700 text-white' : 'bg-slate-200 text-slate-600')) }}">
                    @if ($tolak)<x-ikon nama="tutup" class="h-4 w-4" />@elseif ($lewat)<x-ikon nama="centang" class="h-4 w-4" />@else{{ $i + 1 }}@endif
                </span>
                <p class="font-semibold">{{ $label }}</p>
            </div>
            <p class="mt-2 text-sm {{ $lewat ? 'text-slate-700' : 'text-slate-500' }}">{{ $pelaku?->nama_lengkap ?? ($aktif ? 'Menunggu: '.$peran : $peran) }}</p>
            @if ($waktu)<p class="text-xs text-slate-500">{{ $waktu->format('d/m/Y H:i') }}</p>@endif
        </li>
    @endforeach
</ol>

<div class="grid gap-6 lg:grid-cols-5">
    {{-- Detail batch --}}
    <div class="lg:col-span-3">
        <h2 class="mb-3 font-semibold">Batch {{ $mutasi->status === 'diajukan' ? '(perkiraan FEFO, dihitung ulang saat disetujui)' : '' }}</h2>
        <x-tabel>
            <x-slot:kepala><th>Obat</th><th>Batch</th><th>ED</th><th class="text-right">Dikirim</th><th class="text-right">Diterima</th></x-slot:kepala>
            @foreach ($mutasi->detail as $d)
                <tr>
                    <td class="font-medium">
                        {{ $d->batch->obat->nama_obat }}
                        @if (in_array($d->id_batch, $terpindai, true))<x-lencana warna="hijau" class="ml-1">terpindai</x-lencana>@endif
                    </td>
                    <td class="font-mono text-xs">{{ $d->batch->no_batch }}</td>
                    <td><x-status-ed :status="$d->batch->statusKedaluwarsa()" /></td>
                    <td class="text-right tabular-nums">{{ $angka($d->jumlah_dikirim) }}</td>
                    <td class="text-right tabular-nums">
                        @if ($d->jumlah_diterima === null) <span class="text-slate-500">–</span>
                        @else {{ $angka($d->jumlah_diterima) }}
                            @if ($d->jumlah_diterima !== $d->jumlah_dikirim)<span class="block text-xs font-medium text-red-700">selisih {{ $d->jumlah_dikirim - $d->jumlah_diterima }}</span>@endif
                        @endif
                    </td>
                </tr>
            @endforeach
        </x-tabel>
    </div>

    {{-- Aksi sesuai tahap & peran --}}
    <div class="space-y-4 lg:col-span-2">
        @if ($bolehSetujui)
            <x-kartu judul="Persetujuan" sub="Periksa ketersediaan stok di gudang asal">
                <form method="POST" action="{{ route('mutasi.setujui', $mutasi) }}">@csrf<x-tombol class="w-full" ikon="centang">Setujui mutasi</x-tombol></form>
                <form method="POST" action="{{ route('mutasi.tolak', $mutasi) }}" class="mt-4 space-y-3 border-t border-slate-100 pt-4">
                    @csrf
                    <x-input label="Alasan menolak" name="alasan" required />
                    <x-tombol jenis="bahaya" class="w-full">Tolak</x-tombol>
                </form>
            </x-kartu>
        @elseif ($bolehKirim)
            <x-kartu judul="Ambil & kirim" sub="Pindai label setiap batch yang diambil">
                <form method="POST" action="{{ route('mutasi.scan-kirim', $mutasi) }}">
                    @csrf
                    <label for="kode" class="sr-only">Barcode batch</label>
                    <input id="kode" name="kode" data-scan data-scan-kirim autofocus placeholder="Pindai label batch…"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2.5 font-mono text-sm shadow-kartu focus:border-teal-600 focus:outline-none focus:ring-4 focus:ring-teal-600/15">
                </form>
                <p class="mt-3 text-sm text-slate-600 tabular-nums">{{ count(array_intersect($terpindai, $mutasi->detail->pluck('id_batch')->all())) }} dari {{ $mutasi->detail->count() }} batch terpindai</p>
                <form method="POST" action="{{ route('mutasi.kirim', $mutasi) }}" class="mt-4">
                    @csrf
                    <x-tombol class="w-full" ikon="keluar" :disabled="count(array_intersect($terpindai, $mutasi->detail->pluck('id_batch')->all())) < $mutasi->detail->count()">Kirim ke {{ $mutasi->tujuan->nama_gudang }}</x-tombol>
                </form>
            </x-kartu>
        @elseif ($bolehTerima)
            <x-kartu judul="Terima di {{ $mutasi->tujuan->nama_gudang }}" sub="Cek jumlah fisik, lalu pindai rak tempat menyimpan">
                <form method="POST" action="{{ route('mutasi.terima', $mutasi) }}" class="space-y-5">
                    @csrf
                    @foreach ($mutasi->detail as $d)
                        @php $s = $saran[$d->id_detail_mutasi] ?? null; @endphp
                        <fieldset class="rounded-xl bg-slate-50 p-4 ring-1 ring-inset ring-slate-200">
                            <legend class="sr-only">{{ $d->batch->obat->nama_obat }}</legend>
                            <p class="font-medium">{{ $d->batch->obat->nama_obat }} <span class="font-mono text-xs text-slate-500">{{ $d->batch->no_batch }}</span></p>
                            <p class="text-xs text-slate-600">Dikirim {{ $d->jumlah_dikirim }} · saran rak <span class="font-mono font-semibold">{{ $s['lokasi']?->label() ?? '–' }}</span></p>
                            <div class="mt-3 grid grid-cols-[7rem_1fr] gap-3">
                                <x-input label="Diterima" name="terima[{{ $d->id_detail_mutasi }}][jumlah_diterima]" id="jml-{{ $d->id_detail_mutasi }}" type="number" min="0" :max="$d->jumlah_dikirim" :value="$d->jumlah_dikirim" required />
                                <x-input label="Barcode rak" name="terima[{{ $d->id_detail_mutasi }}][rak]" id="rak-{{ $d->id_detail_mutasi }}" data-scan placeholder="RAK-…" :value="old('terima.'.$d->id_detail_mutasi.'.rak')" />
                            </div>
                            @error('terima.'.$d->id_detail_mutasi.'.rak')<p class="mt-1 text-xs text-red-700">{{ $message }}</p>@enderror
                            @error('terima.'.$d->id_detail_mutasi.'.jumlah_diterima')<p class="mt-1 text-xs text-red-700">{{ $message }}</p>@enderror
                        </fieldset>
                    @endforeach
                    <x-tombol class="w-full" ikon="masuk">Terima &amp; tambah stok</x-tombol>
                </form>
            </x-kartu>
        @else
            <x-kartu>
                <p class="text-sm text-slate-600">
                    @switch($mutasi->status)
                        @case('diajukan') Menunggu persetujuan staf gudang utama atau Kepala IF. @break
                        @case('disetujui') Menunggu staf gudang utama mengambil dan mengirim obat. @break
                        @case('dikirim') Obat dalam perjalanan. Menunggu diterima petugas depo. @break
                        @case('ditolak') Mutasi ditolak. Alasannya tercatat di audit trail. @break
                        @default Mutasi selesai. Stok sudah berpindah.
                    @endswitch
                </p>
            </x-kartu>
        @endif
    </div>
</div>
@endsection
