<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BillController;
use App\Http\Controllers\HouseController;
use App\Http\Controllers\InviteController;
use App\Http\Controllers\TenantController;
use App\Http\Controllers\SpaceController;

Route::get('/ping', function () {
    return ['message' => 'KongsiBil API is running'];
});

// 不需要登录
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// 需要登录：请求必须带 "Authorization: Bearer <token>"
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::post('/houses', [HouseController::class, 'store']);
    Route::get('/houses/{house}', [HouseController::class, 'show']);
    Route::put('/houses/{house}', [HouseController::class, 'update']);

    Route::post('/houses/{house}/spaces', [SpaceController::class, 'store']);
    Route::put('/spaces/{space}', [SpaceController::class, 'update']);
    Route::delete('/spaces/{space}', [SpaceController::class, 'destroy']);

    Route::post('/houses/{house}/invites', [InviteController::class, 'store']);
    Route::get('/invites/{code}', [InviteController::class, 'show']);
    Route::post('/invites/join', [InviteController::class, 'join']);

    Route::get('/houses/{house}/tenants', [TenantController::class, 'index']);
    Route::delete('/tenancies/{tenancy}', [TenantController::class, 'destroy']);

    Route::post('/houses/{house}/bills/preview', [BillController::class, 'preview']);
    Route::post('/houses/{house}/bills', [BillController::class, 'store']);
    Route::get('/houses/{house}/bills', [BillController::class, 'index']);
    Route::get('/me/bills', [BillController::class, 'mine']);
    Route::put('/bills/{bill}/status', [BillController::class, 'updateStatus']);
});