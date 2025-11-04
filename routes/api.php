<?php

use GuzzleHttp\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UserController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ImageController;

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
        
        //endpoint obtener usuario por id
        Route::get('/v1/user/{id}', [UserController::class, 'getUserById'])->middleware('jwt.auth');
    });

    //
    Route::prefix('v1/products')->middleware('jwt.auth')->group(function () {
        Route::post('/', [ProductController::class, 'store'])->middleware('manager');
        Route::post('/uploud-image', [ImageController::class, 'upload']);
    });


});
