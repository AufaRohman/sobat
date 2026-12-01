<?php

namespace App\Models;

use App\Models\Concerns\Diaudit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Supplier extends Model
{
    use Diaudit;

    protected $table = 'supplier';

    protected $primaryKey = 'id_supplier';

    protected $fillable = ['nama_supplier'];

    public function penerimaan(): HasMany
    {
        return $this->hasMany(Penerimaan::class, 'id_supplier');
    }
}
