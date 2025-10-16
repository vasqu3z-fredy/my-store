<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UserController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

/*
Route::get('/public', function (Request $request) {
    return response()->json(['message' => 'This is a public API endpoint.']);
})->middleware('api.key');*/

Route::middleware('api.key')->group(function () {
    
    
    Route::prefix('v1/user')->group(function () {
        //endpoint para registrar usuarios
        Route::post('/signin', [UserController::class, 'register']);
    
        Route::post('/login', [UserController::class, 'login']);
        });


});
