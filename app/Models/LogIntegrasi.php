<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** K6: catatan pertukaran data dengan SIMRS. */
class LogIntegrasi extends Model
{
    protected $table = 'log_integrasi';

    protected $primaryKey = 'id_log_integrasi';

    public $timestamps = false;

    protected $fillable = ['waktu', 'arah', 'payload', 'status', 'pesan_error', 'id_permintaan'];

    protected function casts(): array
    {
        return ['waktu' => 'datetime', 'payload' => 'array'];
    }
}
