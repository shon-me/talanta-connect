<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ResendVerificationController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VerificationController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

//Public routes(Can be accessed when logged out)
Route::post('/register-user', [AuthController::class, 'register']);
Route::post('/login-user', [AuthController::class, 'login']);

Route::get('/email/verify/{id}/{hash}', [VerificationController::class, 'verify'])
    ->name('verification.verify')
    ->middleware(['signed', 'throttle:6,1']);

Route::post('/email/resend', [ResendVerificationController::class, 'resend'])
    ->middleware('throttle:6,1');

//protected routes.(can be accessed only when logged in);
Route::middleware(['auth:sanctum', 'active'])->group(function () {
    Route::get('/me', [AuthController::class, 'userInfo']);
    Route::post('/logout-user', [AuthController::class, 'logout']);

    //Added security for only admin to be able to perform these tasks.
    Route::middleware('role:admin')->group(function () {});

    //Added security for only admin(Staff) to be able to perform these tasks.
    Route::middleware('role:staff')->group(function () {});

    //Added security for only brands to be able to perform these tasks.
    Route::middleware('role:brand')->group(function () {});

    //Added security for only creators to be able to perform these tasks.
    Route::middleware('role:creator')->group(function () {});

    Route::apiResource('roles', RoleController::class);

    Route::apiResource('users', UserController::class);
    Route::patch('users/{user}/deactivate', [UserController::class, 'deactivate']);
});
