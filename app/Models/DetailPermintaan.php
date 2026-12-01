<?php

namespace App\Models;

use App\Models\Concerns\Diaudit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DetailPermintaan extends Model
{
    use Diaudit;

    protected $table = 'detail_permintaan';

    protected $primaryKey = 'id_detail';

    protected $fillable = ['id_permintaan', 'id_obat', 'jumlah_diminta'];

    protected function casts(): array
    {
        return [
            'jumlah_diminta' => 'integer',
        ];
    }

    public function permintaan(): BelongsTo
    {
        return $this->belongsTo(Permintaan::class, 'id_permintaan');
    }

    public function obat(): BelongsTo
    {
        return $this->belongsTo(Obat::class, 'id_obat');
    }

    public function pengambilan(): HasMany
    {
        return $this->hasMany(Pengambilan::class, 'id_detail');
    }
}
