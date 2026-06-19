<?php

use App\Http\Controllers\ApiController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::post('/incoming', [ApiController::class, 'incoming']);
Route::post('/opt_out', [ApiController::class, 'opt_out']);
Route::post('/ussd', [ApiController::class, 'ussdDirect']);
Route::post('/stkResponse', [ApiController::class, 'stkResponse']);
Route::post('/b2cResponse', [ApiController::class, 'b2cResponse']);

