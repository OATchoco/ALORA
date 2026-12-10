<?php

use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FuzzySimulatorController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('chat.index')
        : redirect()->route('login');
});

// Guest Authentication Routes
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
    Route::post('/demo-login', [AuthController::class, 'demoLogin'])->name('demo.login');
});

// Authenticated ALORA Workspace Routes
Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Quick Role Switcher for Demo Convenience
    Route::post('/switch-role', [AuthController::class, 'demoLogin'])->name('role.switch');

    // Pre-Retrieval RBAC-RAG Chat Interface (All 3 roles)
    Route::get('/chat', [ChatController::class, 'index'])->name('chat.index');
    Route::post('/chat/send', [ChatController::class, 'send'])->name('chat.send');
    Route::post('/chat/clear', [ChatController::class, 'clear'])->name('chat.clear');

    // Interactive Mamdani Fuzzy Simulator (All 3 roles)
    Route::get('/fuzzy-simulator', [FuzzySimulatorController::class, 'index'])->name('fuzzy.index');
    Route::post('/fuzzy-simulator/evaluate', [FuzzySimulatorController::class, 'evaluate'])->name('fuzzy.evaluate');

    // Dashboard & HITL Queue
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/action-requests/{actionRequest}/approve', [DashboardController::class, 'approve'])
        ->middleware('role:manager,hr_admin')
        ->name('actions.approve');
    Route::post('/action-requests/{actionRequest}/reject', [DashboardController::class, 'reject'])
        ->middleware('role:manager,hr_admin')
        ->name('actions.reject');

    // Audit Logs (Manager & HR Admin only — enforced via RoleMiddleware)
    Route::get('/audit-logs', [AuditLogController::class, 'index'])
        ->middleware('role:manager,hr_admin')
        ->name('audit.index');
});
