<?php

use App\Http\Controllers\API\Auth\AuthController;
use App\Http\Controllers\API\Auth\PasswordController;
use App\Http\Controllers\API\Auth\VerificationController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\API\UserController;

// Route::prefix('v1')->group(function () {
//     Route::get('/user-list', [UserController::class, 'index']);
//     Route::post('/create-user', [UserController::class, 'store']);
//     Route::get('/user-details/{id}', [UserController::class, 'show']);
//     Route::put('/update-user/{id}', [UserController::class, 'update']);
//     Route::delete('/delete-user/{id}', [UserController::class, 'destroy']);
// });

Route::get('test', function () {
    return response()->json(['status' => 'ok']);
});

Route::apiResource('users', UserController::class);

Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);

    Route::post('forgot-password', [PasswordController::class, 'forgot']);
    Route::post('reset-password', [PasswordController::class, 'reset']);

    Route::get('verify-email/{id}/{hash}', [VerificationController::class, 'verify'])
        ->middleware(['signed'])
        ->name('verification.verify');

    Route::middleware(['auth:sanctum'])->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('check-token', [AuthController::class, 'checkToken']);
    });
});
