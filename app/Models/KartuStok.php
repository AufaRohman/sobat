<?php

namespace App\Models;

use App\Models\Concerns\Diaudit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KartuStok extends Model
{
    use Diaudit;

    protected $table = 'kartu_stok';

    protected $primaryKey = 'id_kartu';

    protected $fillable = ['id_batch', 'id_lokasi', 'jenis_transaksi', 'jumlah', 'saldo_akhir', 'id_pengguna', 'keterangan'];

    protected function casts(): array
    {
        return [
            'jumlah' => 'integer',
            'saldo_akhir' => 'integer',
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

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_pengguna');
    }
}
