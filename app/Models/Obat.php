<?php

namespace App\Models;

use App\Models\Concerns\Diaudit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Obat extends Model
{
    use Diaudit;

    protected $table = 'obat';

    protected $primaryKey = 'id_obat';

    protected $fillable = [
        'kode_barcode', 'kode_simrs', 'nama_obat', 'bentuk_sediaan', 'golongan',
        'kondisi_simpan', 'is_lasa', 'is_fornas', 'stok_minimum',
    ];

    protected function casts(): array
    {
        return ['is_lasa' => 'boolean', 'is_fornas' => 'boolean', 'stok_minimum' => 'integer'];
    }

    public function batch(): HasMany
    {
        return $this->hasMany(Batch::class, 'id_obat');
    }

    public function stokLokasi(): HasManyThrough
    {
        return $this->hasManyThrough(StokLokasi::class, Batch::class, 'id_obat', 'id_batch', 'id_obat', 'id_batch');
    }

    public function getRouteKeyName(): string
    {
        return 'id_obat';
    }

    public function harga(): HasMany
    {
        return $this->hasMany(HargaObat::class, 'id_obat');
    }

    /** Harga jual yang berlaku pada tanggal tertentu untuk satu penjamin. */
    public function hargaBerlaku(int $idPenjamin, $tanggal = null): ?HargaObat
    {
        return $this->harga()
            ->where('id_penjamin', $idPenjamin)
            ->whereDate('berlaku_mulai', '<=', $tanggal ?? today())
            ->orderByDesc('berlaku_mulai')
            ->first();
    }
}
