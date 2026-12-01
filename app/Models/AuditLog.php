<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Audit trail append-only (3.3 & 3.4).
 * Lapisan aplikasi menolak update/delete. Di MySQL produksi, akun aplikasi juga
 * sebaiknya hanya diberi hak INSERT + SELECT ke tabel ini (lihat docs/DISKUSI-ERD.md).
 */
class AuditLog extends Model
{
    protected $table = 'audit_log';

    protected $primaryKey = 'id_log';

    protected $fillable = ['id_pengguna', 'waktu', 'aksi', 'tabel', 'data_lama', 'data_baru', 'ip_address'];

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'waktu' => 'datetime',
            'data_lama' => 'array',
            'data_baru' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Audit_Log bersifat append-only: tidak boleh diubah.'));
        static::deleting(fn () => throw new LogicException('Audit_Log bersifat append-only: tidak boleh dihapus.'));
    }

    /** Catat satu aktivitas. Dipanggil dari controller/service. */
    public static function catat(string $aksi, ?string $tabel = null, ?array $dataLama = null, ?array $dataBaru = null): self
    {
        return static::create([
            'id_pengguna' => auth()->id(),
            'waktu' => now(),
            'aksi' => $aksi,
            'tabel' => $tabel,
            'data_lama' => $dataLama,
            'data_baru' => $dataBaru,
            'ip_address' => request()?->ip(),
        ]);
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_pengguna');
    }
}
