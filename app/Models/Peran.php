<?php

namespace App\Models;

use App\Models\Concerns\Diaudit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Peran extends Model
{
    use Diaudit;

    protected $table = 'peran';

    protected $primaryKey = 'id_peran';

    protected $fillable = ['nama_peran'];

    public function pengguna(): HasMany
    {
        return $this->hasMany(Pengguna::class, 'id_peran');
    }
}
