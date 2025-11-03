<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\SipController;

Route::prefix('auth')->group(function () {
  Route::post('register', [AuthController::class, 'register']);
  Route::post('login',    [AuthController::class, 'login']);
  Route::post('logout',   [AuthController::class, 'logout'])->middleware('auth:sanctum');
});


Route::middleware(['auth:sanctum','throttle:60,1'])->group(function () {
  Route::post('/sip/calculate', [SipController::class,'calculate']);
  Route::get('/sip/history', [SipController::class,'history']);
  Route::get('/sip/history/{plan}/export.csv', [SipController::class,'exportCsv'])->can('view','plan');
});
