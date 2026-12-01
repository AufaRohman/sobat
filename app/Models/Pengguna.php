<?php

namespace App\Models;

use App\Models\Concerns\Diaudit;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;

class Pengguna extends Authenticatable
{
    use Diaudit;

    protected $table = 'pengguna';

    protected $primaryKey = 'id_pengguna';

    protected $fillable = ['id_peran', 'id_gudang', 'username', 'nama_lengkap', 'password_hash', 'is_aktif'];

    protected $hidden = ['password_hash'];

    // Kolom ERD bernama password_hash, bukan "password" seperti default Laravel.
    public function getAuthPasswordName(): string
    {
        return 'password_hash';
    }

    // ERD tidak punya kolom remember_token; fitur "ingat saya" dimatikan.
    public function getRememberTokenName(): string
    {
        return '';
    }

    protected function casts(): array
    {
        return ['password_hash' => 'hashed', 'is_aktif' => 'boolean'];
    }

    public function peran(): BelongsTo
    {
        return $this->belongsTo(Peran::class, 'id_peran');
    }

    public function gudang(): BelongsTo
    {
        return $this->belongsTo(Gudang::class, 'id_gudang');
    }

    /** Kode peran, mis. "admin", "kepala_if" (lihat config/sobat.php). */
    public function kodePeran(): string
    {
        return config('sobat.kode_peran')[$this->peran->nama_peran] ?? '';
    }

    /** Menu samping yang boleh dilihat pengguna ini (config sobat.menu). */
    public function menu(): array
    {
        return collect(config('sobat.menu'))
            ->map(fn ($items) => array_values(array_filter($items, fn ($item) => collect($item['fitur'])->contains(fn ($f) => $this->bolehAkses($f)))))
            ->filter()
            ->all();
    }

    /** Apakah peran pengguna boleh memakai fitur tertentu (Tabel 3.5). */
    public function bolehAkses(string $fitur): bool
    {
        return in_array($this->kodePeran(), config("sobat.hak_akses.$fitur", []), true);
    }
}
