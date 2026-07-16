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
    Route::post('/approvers/{approverId}/decide', [ApprovalController::class, 'decide']);
});

// Public routes
Route::get('/approve/{approvalId}/{approverId}', [ApprovalController::class, 'approvePage']);
