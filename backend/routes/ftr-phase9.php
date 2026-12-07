<?php
use Illuminate\Support\Facades\Route;
use App\Http\Middleware\JwtAuthenticate;
use App\Http\Controllers\{ReportController,AiUsageController};
Route::middleware([JwtAuthenticate::class,'throttle:60,1'])->group(function(){
 Route::get('/ftr/reports',[ReportController::class,'index']);
 Route::get('/ftr/ai-usage',[AiUsageController::class,'index']);
});
