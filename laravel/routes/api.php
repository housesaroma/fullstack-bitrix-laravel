<?php

use App\Http\Controllers\Api\OrderWebhookController;
use App\Http\Controllers\Api\ProductController;
use Illuminate\Support\Facades\Route;

Route::get('/products', [ProductController::class, 'index']);
Route::post('/orders/webhook', [OrderWebhookController::class, 'store']);
