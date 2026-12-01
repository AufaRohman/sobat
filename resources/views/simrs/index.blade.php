@extends('layouts.app')

@section('judul', 'Integrasi SIMRS')

@php
    $contoh = json_encode(['no_rm' => 'RM-200111', 'penjamin' => 'BPJS', 'gudang' => 'Depo Rawat Jalan',
        'item' => [['kode_simrs' => 'SIM-PCT500', 'jumlah' => 10], ['kode_simrs' => 'SIM-AMX500', 'jumlah' => 6]]], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
@endphp

@section('isi')
<x-judul-halaman judul="Integrasi SIMRS" kecil="Simulasi" sub="SIMRS mengirim resep pasien lewat API. Data yang valid masuk antrean Obat Keluar; data yang tidak valid ditolak dan dicatat di log integrasi." />

<div class="mb-8 grid gap-4 lg:grid-cols-2">
    <x-kartu judul="Koneksi" sub="Endpoint dan token untuk sistem SIMRS">
        <dl class="space-y-3 text-sm">
            <div>
                <dt class="font-medium text-slate-700">Endpoint</dt>
                <dd class="mt-1"><span class="break-all rounded-md bg-slate-100 px-1.5 font-mono text-xs font-semibold">POST {{ route('api.simrs.permintaan') }}</span></dd>
            </div>
            <div>
                <dt class="font-medium text-slate-700">Token (header <span class="font-mono text-xs">Authorization: Bearer …</span>)</dt>
                <dd class="mt-1">
                    @if ($token)
                        <span class="break-all rounded-md bg-slate-100 px-1.5 font-mono text-xs font-semibold">{{ $token }}</span>
                        <p class="mt-1 text-xs text-slate-500">Diatur lewat <span class="font-mono">SIMRS_TOKEN</span> di file <span class="font-mono">.env</span>.</p>
                    @else
                        <p class="text-red-700">Token belum diatur. Isi <span class="font-mono">SIMRS_TOKEN</span> di file <span class="font-mono">.env</span>; selama kosong semua permintaan ditolak.</p>
                    @endif
                </dd>
            </div>
            <div>
                <dt class="font-medium text-slate-700">Ringkasan</dt>
                <dd class="mt-1 flex flex-wrap gap-1.5">
                    @forelse ($ringkasan as $r)
                        <x-lencana :warna="$r->status === 'berhasil' ? 'hijau' : 'merah'">{{ ucfirst($r->arah) }} · {{ $r->status }}: {{ $r->n }}</x-lencana>
                    @empty
                        <span class="text-slate-500">Belum ada pertukaran data.</span>
                    @endforelse
                </dd>
            </div>
        </dl>
    </x-kartu>
    <x-kartu judul="Contoh isi permintaan" sub="JSON yang dikirim SIMRS">
        <pre tabindex="0" class="overflow-x-auto rounded-lg bg-slate-950 focus-visible:outline-2 focus-visible:outline-teal-700 p-3 font-mono text-xs leading-relaxed text-slate-100">{{ $contoh }}</pre>
        <p class="mt-2 text-xs text-slate-600">Penjamin: <span class="font-mono">Umum</span> atau <span class="font-mono">BPJS</span>. Gudang memakai nama gudang di SOBAT. Satu kode obat tidak dikenal membuat seluruh permintaan ditolak.</p>
    </x-kartu>
</div>

<section aria-labelledby="judul-log">
    <h2 id="judul-log" class="mb-3 font-semibold">Log integrasi</h2>
    <x-tabel>
        <x-slot:kepala><th>Waktu</th><th>Arah</th><th>Status</th><th>Permintaan</th><th>Pesan</th><th>Payload</th></x-slot:kepala>
        @forelse ($log as $l)
            <tr class="align-top">
                <td class="whitespace-nowrap text-slate-600 tabular-nums">{{ $l->waktu->format('d/m/Y H:i:s') }}</td>
                <td>{{ $l->arah === 'masuk' ? 'SIMRS → SOBAT' : 'SOBAT → SIMRS' }}</td>
                <td><x-lencana :warna="$l->status === 'berhasil' ? 'hijau' : 'merah'">{{ ucfirst($l->status) }}</x-lencana></td>
                <td>{{ $l->id_permintaan ? 'Resep #'.$l->id_permintaan : '–' }}</td>
                <td class="max-w-xs text-slate-700">{{ $l->pesan_error ?? '–' }}</td>
                <td class="min-w-56">
                    <details>
                        <summary class="cursor-pointer text-sm font-medium text-teal-700 hover:underline">Lihat</summary>
                        <pre tabindex="0" class="mt-2 max-w-md overflow-x-auto rounded-lg bg-slate-100 p-2 font-mono text-xs">{{ json_encode($l->payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
                    </details>
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="py-8 text-center text-slate-500">Belum ada log integrasi.</td></tr>
        @endforelse
    </x-tabel>
    <div class="mt-4">{{ $log->links() }}</div>
</section>
@endsection
