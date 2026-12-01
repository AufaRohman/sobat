<?php

namespace App\Providers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Saat pengembangan: error kalau ada kolom yang diisi tapi tidak terdaftar di $fillable,
        // supaya kesalahan form ketahuan, bukan diam-diam terbuang.
        Model::preventSilentlyDiscardingAttributes(! $this->app->isProduction());
    }
}
