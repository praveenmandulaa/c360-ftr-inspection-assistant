<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\InspectionController;
use App\Http\Middleware\JwtAuthenticate;
Route::middleware(JwtAuthenticate::class)->prefix('ftr')->group(function(){
    Route::get('/inspections',[InspectionController::class,'index']);
    Route::get('/inspections/{id}',[InspectionController::class,'show']);
});
