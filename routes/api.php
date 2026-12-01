<?php

use App\Http\Controllers\SimrsController;
use Illuminate\Support\Facades\Route;

// Simulasi integrasi SIMRS (proposal 3.5). Autentikasi: header "Authorization: Bearer <SIMRS_TOKEN>".
Route::post('simrs/permintaan', [SimrsController::class, 'terima'])->middleware('throttle:60,1')->name('api.simrs.permintaan');
