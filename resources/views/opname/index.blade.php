@extends('layouts.app')

@section('judul', 'Stock Opname')

@section('isi')
<x-judul-halaman judul="Stock Opname" kecil="3.2.4" sub="Cocokkan stok fisik di rak dengan sistem. Selisih dicatat di kartu stok sebagai penyesuaian.">
    @if (auth()->user()->bolehAkses('kelola_master'))
        <x-tombol jenis="sekunder" :href="route('master.gudang.label', $gudang)" ikon="kartu" target="_blank">Cetak label rak</x-tombol>
    @endif
</x-judul-halaman>

<div class="grid gap-6 lg:grid-cols-5">
    <div class="space-y-6 lg:col-span-2">
        <x-kartu judul="Mulai dari rak" :sub="$gudang->nama_gudang">
            @if ($semuaGudang)
                <form method="GET" class="mb-4">
                    <x-select label="Gudang" name="gudang" :options="$semuaGudang" :value="$gudang->id_gudang" onchange="this.form.submit()" />
                </form>
            @endif
            <form method="GET" action="{{ route('opname.index') }}">
                <label for="rak" class="mb-1.5 block text-sm font-medium text-slate-700">Pindai barcode rak</label>
                <input id="rak" name="rak" data-scan data-scan-kirim autofocus placeholder="RAK-…"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2.5 font-mono text-sm shadow-kartu focus:border-teal-600 focus:outline-none focus:ring-4 focus:ring-teal-600/15">
            </form>
            <p class="mb-2 mt-5 text-xs font-semibold uppercase tracking-wider text-slate-500">Atau pilih slot</p>
            <div class="grid grid-cols-4 gap-2 sm:grid-cols-6 lg:grid-cols-4">
                @foreach ($rak as $r)
                    <a href="{{ route('opname.show', $r) }}" class="rounded-lg p-2 text-center font-mono text-sm ring-1 transition-colors {{ $r->total ? 'bg-teal-50 font-semibold text-teal-900 ring-teal-200 hover:bg-teal-100' : 'bg-white text-slate-600 ring-slate-200 hover:bg-slate-50' }}">{{ $r->label() }}</a>
                @endforeach
            </div>
        </x-kartu>

        <x-kartu judul="Perlu diperiksa" sub="Batch yang dilewati saat pengecualian FEFO">
            <ul class="divide-y divide-slate-100 text-sm">
                @forelse ($ditandai as $log)
                    <li class="py-2 first:pt-0 last:pb-0">
                        <p><span class="font-mono font-semibold">{{ $log->data_baru['batch_dilewati'] }}</span> di rak <span class="font-mono">{{ $log->data_baru['lokasi_dilewati'] }}</span></p>
                        <p class="text-xs text-slate-500">{{ $log->waktu->format('d/m H:i') }} · {{ $log->data_baru['alasan'] }}</p>
                    </li>
                @empty
                    <li class="flex items-center gap-2 text-slate-600"><x-ikon nama="centang" class="h-4 w-4 text-emerald-600" /> Tidak ada batch yang ditandai.</li>
                @endforelse
            </ul>
        </x-kartu>
    </div>

    <div class="lg:col-span-3">
        <h2 class="mb-3 font-semibold">Penyesuaian terakhir</h2>
        <x-tabel>
            <x-slot:kepala><th>Waktu</th><th>Obat / batch</th><th>Rak</th><th class="text-right">Selisih</th><th>Oleh</th></x-slot:kepala>
            @forelse ($riwayat as $k)
                <tr>
                    <td class="whitespace-nowrap text-slate-600">{{ $k->created_at->format('d/m H:i') }}</td>
                    <td>{{ $k->batch->obat->nama_obat }} <span class="font-mono text-xs text-slate-500">{{ $k->batch->no_batch }}</span></td>
                    <td class="font-mono">{{ $k->lokasi->label() }}</td>
                    <td class="text-right font-semibold tabular-nums {{ $k->jumlah < 0 ? 'text-red-700' : 'text-emerald-700' }}">{{ $k->jumlah > 0 ? '+' : '' }}{{ $k->jumlah }}</td>
                    <td class="text-slate-600">{{ $k->pengguna?->nama_lengkap }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="py-8 text-center text-slate-500">Belum ada penyesuaian.</td></tr>
            @endforelse
        </x-tabel>
    </div>
</div>
@endsection
