<?php

namespace App\Models;

use App\Models\Concerns\Diaudit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LokasiRak extends Model
{
    use Diaudit;

    protected $table = 'lokasi_rak';

    protected $primaryKey = 'id_lokasi';

    protected $fillable = ['id_gudang', 'kode_rak', 'kode_slot', 'kode_barcode_rak', 'kondisi_simpan'];

    /** Label lokasi untuk ditampilkan, mis. "A1-03". */
    public function label(): string
    {
        return $this->kode_rak.'-'.$this->kode_slot;
    }

    public function gudang(): BelongsTo
    {
        return $this->belongsTo(Gudang::class, 'id_gudang');
    }

    public function stok(): HasMany
    {
        return $this->hasMany(StokLokasi::class, 'id_lokasi');
    }
}
