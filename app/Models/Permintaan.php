<?php

namespace App\Models;

use App\Models\Concerns\Diaudit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Permintaan extends Model
{
    use Diaudit;

    protected $table = 'permintaan';

    protected $primaryKey = 'id_permintaan';

    protected $fillable = ['sumber', 'no_rm', 'id_penjamin', 'id_gudang', 'status'];

    public function penjamin(): BelongsTo
    {
        return $this->belongsTo(Penjamin::class, 'id_penjamin');
    }

    public function gudang(): BelongsTo
    {
        return $this->belongsTo(Gudang::class, 'id_gudang');
    }

    public function detail(): HasMany
    {
        return $this->hasMany(DetailPermintaan::class, 'id_permintaan');
    }
}
