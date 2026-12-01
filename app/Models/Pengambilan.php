<?php

namespace App\Models;

use App\Models\Concerns\Diaudit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pengambilan extends Model
{
    use Diaudit;

    protected $table = 'pengambilan';

    protected $primaryKey = 'id_pengambilan';

    protected $fillable = ['id_detail', 'id_batch', 'jumlah', 'harga_satuan', 'hasil_scan', 'id_penyetuju', 'alasan_override'];

    protected function casts(): array
    {
        return [
            'jumlah' => 'integer',
            'harga_satuan' => 'decimal:2',
        ];
    }

    public function detail(): BelongsTo
    {
        return $this->belongsTo(DetailPermintaan::class, 'id_detail');
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class, 'id_batch');
    }

    public function penyetuju(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_penyetuju');
    }
}
