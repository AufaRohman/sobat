<?php

namespace App\Models;

use App\Models\Concerns\Diaudit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetailMutasi extends Model
{
    use Diaudit;

    protected $table = 'detail_mutasi';

    protected $primaryKey = 'id_detail_mutasi';

    protected $fillable = ['id_mutasi', 'id_batch', 'jumlah_dikirim', 'jumlah_diterima'];

    protected function casts(): array
    {
        return [
            'jumlah_dikirim' => 'integer',
            'jumlah_diterima' => 'integer',
        ];
    }

    public function mutasi(): BelongsTo
    {
        return $this->belongsTo(Mutasi::class, 'id_mutasi');
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class, 'id_batch');
    }
}
