<?php

use App\Http\Controllers\Api\OrderController;
use Illuminate\Support\Facades\Route;

Route::get('/orders', [OrderController::class, 'index']);
Route::get('/orders/{orderId}', [OrderController::class, 'show']);
Route::post('/orders/{orderId}/retry', [OrderController::class, 'retry']);
Route::post('/orders/{orderId}/ship', [OrderController::class, 'ship']);
