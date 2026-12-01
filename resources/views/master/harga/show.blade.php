@extends('layouts.app')

@section('judul', 'Harga '.$obat->nama_obat)

@section('isi')
<x-judul-halaman :judul="'Harga: '.$obat->nama_obat">
    <x-tombol jenis="sekunder" :href="route('master.harga.index')">← Kembali</x-tombol>
</x-judul-halaman>

<div class="grid gap-6 lg:grid-cols-5">
    <x-kartu judul="Tetapkan harga baru" sub="Harga lama tidak dihapus" class="lg:col-span-2">
        <form method="POST" action="{{ route('master.harga.store', $obat) }}" class="space-y-4">
            @csrf
            <x-select label="Penjamin" name="id_penjamin" :options="$penjamin->pluck('nama_penjamin', 'id_penjamin')" required />
            <x-input label="Harga jual (Rp)" name="harga_jual" type="number" min="0" step="1" required />
            <x-input label="Berlaku mulai" name="berlaku_mulai" type="date" :value="today()->toDateString()" required />
            <x-tombol>Simpan harga</x-tombol>
        </form>
    </x-kartu>

    <div class="lg:col-span-3">
        <h2 class="mb-2 font-semibold">Riwayat harga</h2>
        <x-tabel>
            <x-slot:kepala><th>Berlaku mulai</th><th>Penjamin</th><th class="text-right">Harga jual</th><th></th></x-slot:kepala>
            @forelse ($riwayat as $h)
                @php $aktif = $obat->hargaBerlaku($h->id_penjamin)?->id_harga === $h->id_harga; @endphp
                <tr>
                    <td class="tabular-nums">{{ $h->berlaku_mulai->format('d/m/Y') }}</td>
                    <td>{{ $h->penjamin->nama_penjamin }}</td>
                    <td class="text-right tabular-nums">Rp {{ number_format($h->harga_jual, 0, ',', '.') }}</td>
                    <td>
                        @if ($aktif)<x-lencana warna="hijau">Berlaku</x-lencana>
                        @elseif ($h->berlaku_mulai->isFuture())<x-lencana warna="biru">Terjadwal</x-lencana>
                        @else<x-lencana>Lama</x-lencana>@endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="py-6 text-center text-slate-500">Belum ada harga.</td></tr>
            @endforelse
        </x-tabel>
    </div>
</div>
@endsection
