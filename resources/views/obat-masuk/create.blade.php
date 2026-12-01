@extends('layouts.app')

@section('judul', 'Penerimaan Baru')

@section('isi')
<x-judul-halaman judul="Penerimaan Baru" sub="Pindai kemasan obat satu per satu, simpan di rak yang ditunjuk, lalu simpan penerimaan.">
    <x-tombol jenis="sekunder" :href="route('obat-masuk.index')">Batal</x-tombol>
</x-judul-halaman>

<div id="obat-masuk" class="grid gap-6 lg:grid-cols-5"
     data-url-scan="{{ route('obat-masuk.scan') }}" data-url-rak="{{ route('obat-masuk.rak') }}"
     data-url-simpan="{{ route('obat-masuk.store') }}" data-min-hari="{{ $minHari }}">

    <div class="space-y-6 lg:col-span-3">
        {{-- 1. Data faktur --}}
        <x-kartu judul="1. Data faktur">
            <div class="grid gap-4 sm:grid-cols-3">
                <x-select label="Supplier" name="id_supplier" :options="$supplier" kosong="Pilih…" required />
                <x-input label="No. faktur" name="no_faktur" required placeholder="FKT/2026/…" />
                <x-input label="Tanggal terima" name="tgl_terima" type="date" :value="today()->toDateString()" :max="today()->toDateString()" required />
            </div>
        </x-kartu>

        {{-- 2. Pindai kemasan --}}
        <x-kartu judul="2. Pindai kemasan obat" sub="Scanner USB, kamera, atau ketik isi barcode lalu tekan Enter">
            <label for="kode-kemasan" class="sr-only">Barcode kemasan</label>
            <input id="kode-kemasan" data-scan placeholder="Arahkan scanner ke barcode kemasan…" autofocus
                   class="w-full rounded-md border border-slate-300 px-3 py-2.5 font-mono text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-600/30">
            <p data-pesan-scan class="mt-2 hidden rounded-md px-3 py-2 text-sm" role="alert"></p>
            <p class="mt-2 text-xs text-slate-500">Belum punya kemasan? Minta Admin/Kepala IF mencetak <em>Barcode uji kemasan</em> dari menu Master Obat.</p>
        </x-kartu>

        {{-- 3. Lengkapi & tempatkan (muncul setelah scan) --}}
        <section data-draf hidden class="rounded-xl border-2 border-teal-200 bg-white">
            <header class="flex flex-wrap items-start justify-between gap-2 border-b border-slate-100 px-5 py-3.5">
                <div>
                    <h2 class="font-semibold">3. <span data-f="nama_obat"></span></h2>
                    <p class="mt-0.5 flex flex-wrap gap-1 text-xs text-slate-500">
                        <span data-f="golongan"></span> · <span data-f="kondisi_simpan"></span>
                        <span data-tanda-lasa hidden><x-lencana warna="ungu">LASA</x-lencana></span>
                        <span data-tanda-khusus hidden><x-lencana warna="merah">Lemari khusus</x-lencana></span>
                    </p>
                </div>
                <button type="button" data-batal-draf class="rounded-md px-2.5 py-1.5 text-sm text-slate-600 hover:bg-slate-100 hover:text-slate-900">Batalkan</button>
            </header>
            <div class="space-y-5 p-5">
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-input label="No. batch" name="d_no_batch" required />
                    <x-input label="Tanggal kedaluwarsa" name="d_tgl_kedaluwarsa" type="date" required hint="Minimal {{ $minHari }} hari dari hari ini." />
                    <x-input label="Jumlah diterima" name="d_jumlah" type="number" min="1" required />
                    <x-input label="Harga beli per unit (Rp)" name="d_harga_beli" type="number" min="0" step="1" required />
                </div>
                <p class="text-xs text-slate-500">Harga jual dari data master: <span data-f="harga_jual"></span></p>

                <div class="rounded-lg bg-slate-50 p-4">
                    <p class="text-sm font-medium">Simpan di lokasi</p>
                    <p class="mt-1 font-mono text-2xl font-bold text-teal-800" data-f="lokasi_rek">–</p>
                    <p class="text-xs text-slate-500" data-f="alasan"></p>
                    <div class="mt-3">
                        <label for="kode-rak" class="mb-1 block text-sm font-medium text-slate-700">Pindai barcode rak sebagai konfirmasi</label>
                        <input id="kode-rak" data-scan data-scan-rak placeholder="RAK-…" class="w-full rounded-md border border-slate-300 px-3 py-2 font-mono text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-600/30">
                        <p data-pesan-rak class="mt-2 hidden rounded-md px-3 py-2 text-sm" role="alert"></p>
                    </div>
                </div>

                <x-tombol type="button" data-tambah disabled>Tambahkan ke daftar</x-tombol>
            </div>
        </section>
    </div>

    {{-- 4. Daftar & simpan --}}
    <div class="lg:col-span-2">
        <div class="sticky top-6 space-y-4">
            <x-kartu judul="4. Daftar penerimaan">
                <p data-kosong class="py-6 text-center text-sm text-slate-500">Belum ada obat.</p>
                <ul data-daftar class="divide-y divide-slate-100"></ul>
                <div data-ringkasan hidden class="mt-3 border-t border-slate-200 pt-3 text-sm">
                    <div class="flex justify-between"><span class="text-slate-600">Total nilai</span><span data-total class="font-semibold tabular-nums"></span></div>
                </div>
            </x-kartu>
            <div data-galat-simpan hidden tabindex="-1" class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert" aria-labelledby="judul-galat-simpan">
                <p id="judul-galat-simpan" class="font-semibold">Penerimaan belum bisa disimpan:</p>
                <ul data-daftar-galat class="mt-1 list-disc space-y-0.5 pl-5"></ul>
            </div>
            <x-tombol type="button" data-simpan class="w-full !py-2.5" disabled>Simpan penerimaan &amp; tambah stok</x-tombol>
        </div>
    </div>
</div>
@endsection
