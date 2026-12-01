<?php

namespace App\Models;

use App\Models\Concerns\Diaudit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Mutasi extends Model
{
    use Diaudit;

    protected $table = 'mutasi';

    protected $primaryKey = 'id_mutasi';

    protected $fillable = ['gudang_asal', 'gudang_tujuan', 'status', 'id_pengaju', 'id_penyetuju', 'id_pengirim', 'id_penerima', 'tgl_disetujui', 'tgl_dikirim', 'tgl_diterima'];

    protected function casts(): array
    {
        return [
            'tgl_disetujui' => 'datetime',
            'tgl_dikirim' => 'datetime',
            'tgl_diterima' => 'datetime',
        ];
    }

    public function asal(): BelongsTo
    {
        return $this->belongsTo(Gudang::class, 'gudang_asal');
    }

    public function tujuan(): BelongsTo
    {
        return $this->belongsTo(Gudang::class, 'gudang_tujuan');
    }

    public function pengaju(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_pengaju');
    }

    public function penyetuju(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_penyetuju');
    }

    public function pengirim(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_pengirim');
    }

    public function penerima(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_penerima');
    }

    public function detail(): HasMany
    {
        return $this->hasMany(DetailMutasi::class, 'id_mutasi');
    }
}
