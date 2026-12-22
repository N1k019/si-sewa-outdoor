<?php

use App\Http\Controllers\Api\OutdoorController;
use Illuminate\Support\Facades\Route;

Route::get('/equipment', [OutdoorController::class, 'equipment']);
Route::get('/rentals', [OutdoorController::class, 'rentals']);
Route::post('/rentals', [OutdoorController::class, 'storeRental']);
Route::post('/returns/{id}', [OutdoorController::class, 'returnRental']);
