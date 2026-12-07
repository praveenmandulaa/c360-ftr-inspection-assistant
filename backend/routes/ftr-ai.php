<?php
use Illuminate\Support\Facades\Route;
use App\Http\Middleware\JwtAuthenticate;
use App\Http\Controllers\AiDraftController;
Route::middleware([JwtAuthenticate::class,'throttle:6,1'])->post('/ftr/inspections/{id}/draft',[AiDraftController::class,'draft']);
