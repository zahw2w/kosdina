<?php

use Illuminate\Support\Facades\Route;
use Modules\UserManagement\Http\Controllers\UserController;

Route::prefix('api/v1')->group(function () {
    Route::get('/users', [UserController::class, 'index']);
    Route::post('/users', [UserController::class, 'store']);
    Route::get('/users/{user}', [UserController::class, 'show']);
    Route::put('/users/{user}', [UserController::class, 'update']);
    Route::delete('/users/{user}', [UserController::class, 'destroy']);

    // Locations: provinces and cities
    Route::prefix('locations')->group(function () {
        Route::get('/provinces', [\App\Http\Controllers\LocationController::class, 'getProvinces']);
        Route::get('/provinces/{province}/cities', [\App\Http\Controllers\LocationController::class, 'getCitiesByProvince']);
    });
});
