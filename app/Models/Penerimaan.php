<?php

namespace App\Models;

use App\Models\Concerns\Diaudit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Penerimaan extends Model
{
    use Diaudit;

    protected $table = 'penerimaan';

    protected $primaryKey = 'id_penerimaan';

    protected $fillable = ['id_supplier', 'id_pengguna', 'no_faktur', 'tgl_terima'];

    protected function casts(): array
    {
        return [
            'tgl_terima' => 'date',
        ];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'id_supplier');
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_pengguna');
    }

    public function batch(): HasMany
    {
        return $this->hasMany(Batch::class, 'id_penerimaan');
    }
}
