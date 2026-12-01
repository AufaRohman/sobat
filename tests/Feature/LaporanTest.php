<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\Permintaan;
use App\Models\StokLokasi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Laporan (3.2.4): nilai persediaan, kedaluwarsa, pemakaian per penjamin, kepatuhan FEFO, CSV. */
class LaporanTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private function batch(string $awalan): Batch
    {
        return Batch::where('no_batch', 'like', "$awalan%")->first();
    }

    /** Resep RM-100045 (Umum) di Gudang Utama: 1 scan gagal (batch hijau Amoxicillin) + 1 ACC (Paracetamol 20). */
    private function transaksiContoh(): void
    {
        $this->masukSebagai('gudang');
        $p = Permintaan::where('no_rm', 'RM-100045')->first();
        $this->post(route('obat-keluar.scan', $p), ['kode' => $this->batch('B0201')->kodeLabel()]);
        $this->post(route('obat-keluar.scan', $p), ['kode' => $this->batch('B0103')->kodeLabel()]);
    }

    public function test_nilai_persediaan_sama_dengan_jumlah_kali_harga_beli(): void
    {
        $this->masukSebagai('manajemen');
        $harapan = StokLokasi::with('batch')->where('jumlah', '>', 0)->get()->sum(fn ($s) => $s->jumlah * (float) $s->batch->harga_beli);

        $this->get(route('laporan.index'))->assertOk()
            ->assertViewHas('nilai', fn ($n) => abs($n['total'] - $harapan) < 0.01 && $n['per_gudang']->pluck('nama')->contains('Depo Rawat Jalan'))
            ->assertSee('Rp '.number_format($harapan, 0, ',', '.'));
    }

    public function test_daftar_kedaluwarsa_memuat_terkunci_dan_merah_tanpa_hijau(): void
    {
        $this->masukSebagai('kepalaif');

        $this->get(route('laporan.index'))->assertOk()
            ->assertSee($this->batch('BEXP')->no_batch)   // terkunci
            ->assertSee($this->batch('B0203')->no_batch)  // merah
            ->assertSee($this->batch('B0202')->no_batch)  // kuning
            ->assertDontSee($this->batch('B0201')->no_batch); // hijau
    }

    public function test_pemakaian_per_penjamin_dan_kepatuhan_fefo(): void
    {
        $this->transaksiContoh();
        $this->masukSebagai('kepalaif');

        $this->get(route('laporan.index'))->assertOk()
            ->assertViewHas('fefo', fn ($f) => $f['gagal'] === 1 && $f['acc'] === 1 && $f['persen_gagal'] == 50.0)
            ->assertViewHas('pemakaian', function ($p) {
                $umum = $p['penjamin']->search('Umum');
                $pct = $p['baris']->firstWhere('obat', $this->batch('B0103')->obat->nama_obat);

                return $pct['per'][$umum]['jumlah'] === 20 && $pct['per'][$umum]['nilai'] == 20000.0;
            });

        // Rentang di luar tanggal transaksi: kosong.
        $kemarin = today()->subDay()->toDateString();
        $this->get(route('laporan.index', ['dari' => $kemarin, 'sampai' => $kemarin]))
            ->assertViewHas('fefo', fn ($f) => $f['total'] === 0)->assertSee('Belum ada obat keluar');
    }

    public function test_ekspor_csv_nilai_dan_pemakaian(): void
    {
        $this->transaksiContoh();
        $this->masukSebagai('kepalaif');

        $nilai = $this->get(route('laporan.csv', ['jenis' => 'nilai']));
        $nilai->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('Kelompok;Nama;"Jumlah unit";"Nilai (Rp)"', $nilai->streamedContent());
        $this->assertStringContainsString('Gudang;"Gudang Utama"', $nilai->streamedContent());

        $pakai = $this->get(route('laporan.csv', ['jenis' => 'pemakaian']))->assertOk()->streamedContent();
        $this->assertStringContainsString('"Jumlah Umum"', $pakai);
        $this->assertMatchesRegularExpression('/Paracetamol[^\n]*;20;20000/', $pakai);
    }

    public function test_hanya_kepala_if_dan_manajemen(): void
    {
        foreach (['admin', 'gudang', 'depo.rajal'] as $u) {
            $this->masukSebagai($u);
            $this->get(route('laporan.index'))->assertForbidden();
            $this->get(route('laporan.csv', ['jenis' => 'nilai']))->assertForbidden();
        }
    }
}
