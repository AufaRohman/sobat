<?php

namespace App\Models;

use App\Models\Concerns\Diaudit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HargaObat extends Model
{
    use Diaudit;

    protected $table = 'harga_obat';

    protected $primaryKey = 'id_harga';

    protected $fillable = ['id_obat', 'id_penjamin', 'harga_jual', 'berlaku_mulai'];

    protected function casts(): array
    {
        return [
            'harga_jual' => 'decimal:2',
            'berlaku_mulai' => 'date',
        ];
    }

    public function obat(): BelongsTo
    {
        return $this->belongsTo(Obat::class, 'id_obat');
    }

    public function penjamin(): BelongsTo
    {
        return $this->belongsTo(Penjamin::class, 'id_penjamin');
    }
}
