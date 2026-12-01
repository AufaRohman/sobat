<?php

namespace App\Models;

use App\Models\Concerns\Diaudit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Batch extends Model
{
    use Diaudit;

    protected $table = 'batch';

    protected $primaryKey = 'id_batch';

    protected $fillable = ['id_obat', 'id_penerimaan', 'no_batch', 'tgl_kedaluwarsa', 'tgl_masuk', 'harga_beli', 'status'];

    /** Isi barcode internal yang dicetak di label batch (3.2.1 langkah 6). */
    public function kodeLabel(): string
    {
        return 'SBT-B'.str_pad((string) $this->id_batch, 6, '0', STR_PAD_LEFT);
    }

    protected function casts(): array
    {
        return [
            'tgl_kedaluwarsa' => 'date',
            'tgl_masuk' => 'datetime',
            'harga_beli' => 'decimal:2',
        ];
    }

    public function obat(): BelongsTo
    {
        return $this->belongsTo(Obat::class, 'id_obat');
    }

    public function penerimaan(): BelongsTo
    {
        return $this->belongsTo(Penerimaan::class, 'id_penerimaan');
    }

    public function stokLokasi(): HasMany
    {
        return $this->hasMany(StokLokasi::class, 'id_batch');
    }

    public function sisaHari(): int
    {
        return (int) today()->diffInDays($this->tgl_kedaluwarsa, false);
    }

    /**
     * Indikator kedaluwarsa Tabel 3.3: hijau | kuning | merah | terkunci.
     * Batas hari diatur di config/sobat.php agar bisa diubah Admin.
     */
    public function statusKedaluwarsa(): string
    {
        $sisa = $this->sisaHari();

        return match (true) {
            $sisa <= 0 => 'terkunci',
            $sisa <= config('sobat.kedaluwarsa.merah') => 'merah',
            $sisa <= config('sobat.kedaluwarsa.kuning') => 'kuning',
            default => 'hijau',
        };
    }
}
