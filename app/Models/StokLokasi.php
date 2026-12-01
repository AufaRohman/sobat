<?php

namespace App\Models;

use App\Models\Concerns\Diaudit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StokLokasi extends Model
{
    use Diaudit;

    protected $table = 'stok_lokasi';

    protected $primaryKey = 'id_stok';

    protected $fillable = ['id_batch', 'id_lokasi', 'jumlah'];

    protected function casts(): array
    {
        return [
            'jumlah' => 'integer',
        ];
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class, 'id_batch');
    }

    public function lokasi(): BelongsTo
    {
        return $this->belongsTo(LokasiRak::class, 'id_lokasi');
    }
}
