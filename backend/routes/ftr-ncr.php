<?php
use Illuminate\Support\Facades\Route;
use App\Http\Middleware\JwtAuthenticate;
use App\Http\Controllers\NcrController;
Route::middleware([JwtAuthenticate::class,'throttle:20,1'])->group(function(){
    Route::post('/ftr/inspections/{id}/triage',[NcrController::class,'triage']);
    Route::post('/ftr/inspections/{id}/ncr',[NcrController::class,'accept']);
});
