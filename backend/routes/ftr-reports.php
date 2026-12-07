<?php
use Illuminate\Support\Facades\Route;
use App\Http\Middleware\JwtAuthenticate;
use App\Http\Controllers\ReportController;
Route::middleware([JwtAuthenticate::class,'throttle:60,1'])->group(function(){
 Route::post('/ftr/reports',[ReportController::class,'create']);
 Route::get('/ftr/reports/{jobId}',[ReportController::class,'show']);
 Route::post('/ftr/reports/{jobId}/retry',[ReportController::class,'retry']);
});
