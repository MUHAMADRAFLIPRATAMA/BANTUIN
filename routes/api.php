<?php

declare(strict_types=1);

use App\Http\Controllers\Api\HealthController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API KampusJasa
|--------------------------------------------------------------------------
| Semua endpoint di bawah prefix /api. Autentikasi memakai token Sanctum.
| Setiap route wajib memiliki middleware peran + policy (NFR-08).
*/

Route::get('/health', HealthController::class)->name('api.health');
