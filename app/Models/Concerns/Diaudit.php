<?php

namespace App\Models\Concerns;

use App\Models\AuditLog;

/**
 * Audit trail otomatis (proposal 3.4): setiap tambah/ubah/hapus data pada model
 * yang memakai trait ini dicatat ke audit_log beserta nilai sebelum & sesudah.
 */
trait Diaudit
{
    /** Kolom yang nilainya tidak boleh ikut tercatat di audit log. */
    protected static array $kolomRahasia = ['password_hash', 'remember_token'];

    public static function bootDiaudit(): void
    {
        static::created(function ($model) {
            AuditLog::catat('tambah', $model->getTable(), null, static::bersihkan($model->getAttributes()));
        });

        static::updated(function ($model) {
            $berubah = array_diff_key($model->getChanges(), array_flip(['updated_at']));
            if ($berubah === []) {
                return;
            }
            $lama = array_intersect_key($model->getOriginal(), $berubah);
            AuditLog::catat('ubah', $model->getTable(), static::bersihkan($lama) + [$model->getKeyName() => $model->getKey()], static::bersihkan($berubah));
        });

        static::deleted(function ($model) {
            AuditLog::catat('hapus', $model->getTable(), static::bersihkan($model->getOriginal()), null);
        });
    }

    protected static function bersihkan(array $data): array
    {
        foreach (static::$kolomRahasia as $kolom) {
            if (array_key_exists($kolom, $data)) {
                $data[$kolom] = '***';
            }
        }

        return $data;
    }
}
