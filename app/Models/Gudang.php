<?php

namespace App\Models;

use App\Models\Concerns\Diaudit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Gudang extends Model
{
    use Diaudit;

    protected $table = 'gudang';

    protected $primaryKey = 'id_gudang';

    protected $fillable = ['nama_gudang', 'jenis'];

    public function lokasi(): HasMany
    {
        return $this->hasMany(LokasiRak::class, 'id_gudang');
    }
}
