<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ApprovalController;
use App\Http\Controllers\AuthController;

Route::post('/login', [AuthController::class, 'login']);
Route::post('/register', [AuthController::class, 'register']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/approvals', [ApprovalController::class, 'index']);
    Route::post('/approvals', [ApprovalController::class, 'store']);
    Route::get('/approvals/{approval}', [ApprovalController::class, 'show']);
});

// Public routes (Rate limited to prevent brute force)
Route::middleware('throttle:10,1')->group(function () {
    Route::post('/approvers/{token}/decide', [ApprovalController::class, 'decide']);
    Route::get('/approve/{token}', [ApprovalController::class, 'approvePage']);
});
