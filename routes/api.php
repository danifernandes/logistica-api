<?php

use App\Http\Controllers\OrderController;
use App\Http\Controllers\OrderImportController;
use Illuminate\Support\Facades\Route;

Route::post('/orders/import', [OrderImportController::class, 'store']);

Route::get('/orders', [OrderController::class, 'index']);