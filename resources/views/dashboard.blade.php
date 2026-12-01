@extends('layouts.app')

@section('judul', 'Dashboard')

@php
    $jam = (int) now()->format('H');
    $salam = $jam < 11 ? 'Selamat pagi' : ($jam < 15 ? 'Selamat siang' : ($jam < 18 ? 'Selamat sore' : 'Selamat malam'));
    $namaPanggil = preg_replace('/^(apt\.|dr\.)\s*/i', '', explode(',', $pengguna->nama_lengkap)[0]);
    $angka = fn ($n) => number_format($n, 0, ',', '.');

    // Tabel 3.3: rentang, tindakan sistem, warna isian bar distribusi.
    $status = [
        'hijau' => ['> 90 hari', 'Normal, ikuti urutan FEFO', 'bg-emerald-500', 'text-emerald-700 bg-emerald-50 ring-emerald-600/20', 'centang'],
        'kuning' => ['31–90 hari', 'Prioritas penggunaan', 'bg-amber-400', 'text-amber-800 bg-amber-50 ring-amber-600/25', 'jam'],
        'merah' => ['1–30 hari', 'Kritis, keluarkan paling awal', 'bg-red-500', 'text-red-700 bg-red-50 ring-red-600/20', 'peringatan'],
        'terkunci' => ['Sudah kedaluwarsa', 'Dikarantina', 'bg-slate-400', 'text-slate-700 bg-slate-100 ring-slate-500/25', 'gembok'],
    ];
@endphp

@section('isi')
{{-- Kartu sapaan --}}
<section class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-teal-700 via-teal-800 to-slate-900 p-6 text-white shadow-angkat sm:p-8">
    <div class="pola-titik pointer-events-none absolute inset-0" aria-hidden="true"></div>
    <div class="pointer-events-none absolute -right-20 -top-20 h-72 w-72 rounded-full bg-teal-300/20 blur-3xl" aria-hidden="true"></div>
    <div class="relative flex flex-wrap items-end justify-between gap-6">
        <div>
            <p class="text-sm text-teal-100/90">{{ $salam }}, {{ $namaPanggil }}</p>
            <h1 class="mt-1 text-2xl font-semibold tracking-tight sm:text-3xl">Monitoring Stok &amp; Kedaluwarsa</h1>
            <p class="mt-1 text-sm text-teal-100/80">{{ $pengguna->gudang?->nama_gudang ?? 'Semua gudang' }} · diurutkan dari kedaluwarsa terdekat (FEFO)</p>
        </div>
        <dl class="grid grid-cols-3 gap-px overflow-hidden rounded-xl bg-white/15 ring-1 ring-inset ring-white/15 {{ $nilai !== null ? 'sm:grid-cols-4' : '' }}">
            @foreach (array_filter([
                ['Jenis obat', $angka($jumlahObat)],
                ['Batch', $angka($totalBatch)],
                ['Unit', $angka($totalUnit)],
                $nilai !== null ? ['Nilai persediaan', 'Rp '.$angka($nilai)] : null,
            ]) as [$label, $isi])
                <div class="bg-slate-900/30 px-4 py-3 backdrop-blur {{ $loop->last && $nilai !== null ? 'col-span-3 sm:col-span-1' : '' }}">
                    <dt class="text-xs text-teal-100/80">{{ $label }}</dt>
                    <dd class="mt-0.5 text-lg font-semibold tabular-nums">{{ $isi }}</dd>
                </div>
            @endforeach
        </dl>
    </div>
</section>

{{-- Status kedaluwarsa --}}
<section class="mt-6" aria-labelledby="judul-status">
    <div class="mb-3 flex items-end justify-between">
        <h2 id="judul-status" class="font-semibold">Status kedaluwarsa</h2>
        <p class="text-xs text-slate-500">Tabel 3.3 · {{ $angka($totalBatch) }} batch</p>
    </div>

    {{-- Bar distribusi: lebar = proporsi batch. Teks angka ada di kartu di bawahnya. --}}
    @if ($totalBatch)
        <div class="mb-3 flex h-2.5 overflow-hidden rounded-full bg-slate-200" role="img"
             aria-label="Distribusi: {{ collect($status)->keys()->map(fn ($k) => ucfirst($k).' '.($ringkasan[$k] ?? 0))->join(', ') }} batch">
            @foreach ($status as $kode => [, , $isian])
                @if (($ringkasan[$kode] ?? 0) > 0)
                    <div class="{{ $isian }} h-full border-r-2 border-white last:border-r-0" style="width: {{ round(($ringkasan[$kode] / $totalBatch) * 100, 2) }}%"></div>
                @endif
            @endforeach
        </div>
    @endif

    <ul class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        @foreach ($status as $kode => [$rentang, $tindakan, , $ubin, $ikon])
            <li class="group rounded-2xl bg-white p-4 shadow-kartu ring-1 ring-slate-200/80 transition-shadow duration-200 hover:shadow-angkat">
                <div class="flex items-start justify-between">
                    <x-status-ed :status="$kode" />
                    <span class="grid h-9 w-9 place-items-center rounded-xl ring-1 ring-inset {{ $ubin }}" aria-hidden="true"><x-ikon :nama="$ikon" class="h-5 w-5" /></span>
                </div>
                <p class="mt-3 text-3xl font-semibold tracking-tight tabular-nums">{{ $ringkasan[$kode] ?? 0 }}</p>
                <p class="text-xs font-medium text-slate-600">{{ $rentang }}</p>
                <p class="mt-0.5 text-xs text-slate-500">{{ $tindakan }}</p>
            </li>
        @endforeach
    </ul>
</section>

{{-- Perlu tindakan --}}
<section class="mt-6 grid items-start gap-6 lg:grid-cols-2" aria-label="Perlu tindakan">
    <x-kartu judul="Di bawah stok minimum" :sub="'Dasar pengadaan · '.($pengguna->gudang?->nama_gudang ?? 'semua gudang')">
        @forelse ($dibawahMinimum->take(6) as $x)
            @php $persen = min(100, round($x['stok'] / $x['obat']->stok_minimum * 100)); @endphp
            <div class="py-2 first:pt-0 last:pb-0">
                <div class="flex items-baseline justify-between gap-3 text-sm">
                    <span class="truncate font-medium">{{ $x['obat']->nama_obat }}</span>
                    <span class="shrink-0 tabular-nums text-slate-600"><strong class="text-slate-900">{{ $angka($x['stok']) }}</strong> / {{ $angka($x['obat']->stok_minimum) }}</span>
                </div>
                <div class="mt-1.5 h-1.5 overflow-hidden rounded-full bg-slate-100" role="progressbar" aria-valuenow="{{ $persen }}" aria-valuemin="0" aria-valuemax="100"
                     aria-label="Stok {{ $x['obat']->nama_obat }} {{ $persen }}% dari minimum">
                    <div class="h-full rounded-full {{ $persen < 25 ? 'bg-red-500' : 'bg-amber-400' }}" style="width: {{ max(2, $persen) }}%"></div>
                </div>
            </div>
        @empty
            <p class="flex items-center gap-2 text-sm text-slate-600"><x-ikon nama="centang" class="h-4 w-4 text-emerald-600" /> Semua obat di atas stok minimum.</p>
        @endforelse
        @if ($dibawahMinimum->count() > 6)
            <p class="mt-3 text-xs text-slate-500">+{{ $dibawahMinimum->count() - 6 }} obat lainnya</p>
        @endif
    </x-kartu>

    <x-kartu judul="Batch kritis" sub="Merah & terkunci, dari kedaluwarsa terdekat">
        <ul class="divide-y divide-slate-100">
            @forelse ($kritis as $s)
                <li class="flex items-center justify-between gap-3 py-2 first:pt-0 last:pb-0">
                    <div class="min-w-0 text-sm">
                        <p class="truncate font-medium">{{ $s->batch->obat->nama_obat }}</p>
                        <p class="text-xs text-slate-500"><span class="font-mono">{{ $s->batch->no_batch }}</span> · rak <span class="font-mono font-semibold text-slate-700">{{ $s->lokasi->label() }}</span> · {{ $angka($s->jumlah) }} unit</p>
                    </div>
                    <div class="shrink-0 text-right">
                        <x-status-ed :status="$s->batch->statusKedaluwarsa()" />
                        <p class="mt-0.5 text-xs tabular-nums text-slate-500">{{ $s->batch->sisaHari() <= 0 ? 'lewat '.abs($s->batch->sisaHari()).' hari' : $s->batch->sisaHari().' hari lagi' }}</p>
                    </div>
                </li>
            @empty
                <li class="flex items-center gap-2 text-sm text-slate-600"><x-ikon nama="centang" class="h-4 w-4 text-emerald-600" /> Tidak ada batch kritis.</li>
            @endforelse
        </ul>
    </x-kartu>
</section>

{{-- Tabel stok --}}
<section class="mt-8" aria-labelledby="judul-tabel">
    <h2 id="judul-tabel" class="mb-3 font-semibold">Stok per batch</h2>
    <x-tabel>
        <x-slot:kepala>
            <th scope="col">Obat</th><th scope="col">No. batch</th><th scope="col">Lokasi</th>
            <th scope="col">Kedaluwarsa</th><th scope="col" class="text-right">Jumlah</th><th scope="col">Status</th>
        </x-slot:kepala>
        @forelse ($stok as $s)
            <tr>
                <td class="font-medium">{{ $s->batch->obat->nama_obat }}</td>
                <td class="font-mono text-xs text-slate-600">{{ $s->batch->no_batch }}</td>
                <td class="whitespace-nowrap">
                    @unless ($pengguna->id_gudang)<span class="text-slate-500">{{ $s->lokasi->gudang->nama_gudang }} ·</span> @endunless
                    <span class="rounded-md bg-slate-100 px-1.5 py-0.5 font-mono text-xs font-semibold text-slate-800">{{ $s->lokasi->label() }}</span>
                </td>
                <td class="tabular-nums">{{ $s->batch->tgl_kedaluwarsa->format('d/m/Y') }}</td>
                <td class="text-right tabular-nums">{{ $angka($s->jumlah) }}</td>
                <td><x-status-ed :status="$s->batch->statusKedaluwarsa()" /></td>
            </tr>
        @empty
            <tr><td colspan="6" class="py-8 text-center text-slate-500">Belum ada stok.</td></tr>
        @endforelse
    </x-tabel>
</section>
@endsection
