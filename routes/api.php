<?php

use App\Http\Controllers\StatsController;
use App\Http\Controllers\TicketClassificationController;
use App\Http\Controllers\TicketController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// Ticket routes
Route::apiResource('tickets', TicketController::class);

// Ticket classification
Route::post('tickets/{ticket}/classify', [TicketClassificationController::class, 'classify']);

// Statistics
Route::get('stats', [StatsController::class, 'index']);
