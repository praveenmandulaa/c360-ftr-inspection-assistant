<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Middleware\JwtAuthenticate;
Route::post('/auth/login',[AuthController::class,'login'])->middleware('throttle:5,1');
Route::get('/auth/me',[AuthController::class,'me'])->middleware(JwtAuthenticate::class);

require __DIR__.'/ftr-inspections.php';

require __DIR__ . '/ftr-ai.php';

require __DIR__ . '/ftr-ncr.php';

require __DIR__ . '/ftr-reports.php';

require __DIR__ . '/ftr-phase9.php';
