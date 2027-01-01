<?php

use App\Http\Controllers\AttendanceLogController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\EmailLogController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\FuzzySimulatorController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PayrollController;
use App\Http\Controllers\PolicyDocumentController;
use App\Http\Controllers\ShiftController;
use App\Http\Controllers\StaffRequestController;
use App\Http\Controllers\StatutoryRateController;
use App\Http\Controllers\TelegramController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('chat.index')
        : redirect()->route('login');
});

// Called by Telegram: no session or CSRF token, checked by the secret header instead
Route::post('/telegram/webhook', [TelegramController::class, 'webhook'])->withoutMiddleware('web')->name('telegram.webhook');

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

    // Interactive Mamdani Fuzzy Simulator (HR Admin only)
    Route::middleware('role:hr_admin')->group(function (): void {
        Route::get('/fuzzy-simulator', [FuzzySimulatorController::class, 'index'])->name('fuzzy.index');
        Route::post('/fuzzy-simulator/evaluate', [FuzzySimulatorController::class, 'evaluate'])->name('fuzzy.evaluate');
    });

    // Dashboard & HITL Queue
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Governance: queue, approval, rollback, audit trail and payroll export (HR Admin only)
    Route::middleware('role:hr_admin')->group(function (): void {
        Route::get('/action-requests/{actionRequest}', [DashboardController::class, 'showAction'])->name('actions.show');
        Route::post('/action-requests/{actionRequest}/approve', [DashboardController::class, 'approve'])->name('actions.approve');
        Route::post('/action-requests/{actionRequest}/reject', [DashboardController::class, 'reject'])->name('actions.reject');
        Route::post('/action-requests/{actionRequest}/rollback', [DashboardController::class, 'rollback'])->name('actions.rollback');
        Route::delete('/action-requests/{actionRequest}', [DashboardController::class, 'destroyAction'])->name('actions.destroy');
        Route::get('/payroll', [PayrollController::class, 'index'])->name('payroll.index');
        Route::post('/payroll/draft', [PayrollController::class, 'draft'])->name('payroll.draft');
        Route::get('/payroll/{actionRequest}/export', [PayrollController::class, 'export'])->name('payroll.export');
        Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit.index');
    });

    // In-App Notification Bell & Pop-Up Toast Actions (All authenticated roles)
    Route::get('/notifications/{notification}/open', [NotificationController::class, 'open'])->name('notifications.open');
    Route::post('/notifications/mark-all-read', [NotificationController::class, 'markAllRead'])->name('notifications.mark-all-read');

    Route::get('/notifications/poll', [NotificationController::class, 'poll'])->name('notifications.poll');

    // Telegram Alerts (each user connects their own chat)
    Route::get('/telegram', [TelegramController::class, 'index'])->name('telegram.index');
    Route::post('/telegram/connect', [TelegramController::class, 'connect'])->name('telegram.connect');
    Route::post('/telegram/test', [TelegramController::class, 'test'])->name('telegram.test');
    Route::delete('/telegram', [TelegramController::class, 'disconnect'])->name('telegram.disconnect');

    // Staff Requests: leave, shift swap and overtime. Who may view or decide is checked per request.
    Route::get('/requests', [StaffRequestController::class, 'index'])->name('requests.index');
    Route::get('/requests/create', [StaffRequestController::class, 'create'])->name('requests.create');
    Route::post('/requests', [StaffRequestController::class, 'store'])->name('requests.store');
    Route::get('/requests/{staffRequest}', [StaffRequestController::class, 'show'])->name('requests.show');
    Route::get('/requests/{staffRequest}/edit', [StaffRequestController::class, 'edit'])->name('requests.edit');
    Route::put('/requests/{staffRequest}', [StaffRequestController::class, 'update'])->name('requests.update');
    Route::post('/requests/{staffRequest}/cancel', [StaffRequestController::class, 'cancel'])->name('requests.cancel');
    Route::middleware('role:manager,hr_admin')->group(function (): void {
        Route::post('/requests/{staffRequest}/approve', [StaffRequestController::class, 'approve'])->name('requests.approve');
        Route::post('/requests/{staffRequest}/reject', [StaffRequestController::class, 'reject'])->name('requests.reject');
    });

    // Older notifications and emails still link to the previous leave-only pages
    Route::redirect('/leave-requests/{any?}', '/requests')->where('any', '.*');

    // Formal Workflow Email Outbox (Manager: own team's requests; HR Admin: all. HR Admin can resend via Gmail SMTP)
    Route::middleware('role:manager,hr_admin')->group(function (): void {
        Route::get('/emails', [EmailLogController::class, 'index'])->name('emails.index');
        Route::get('/emails/{emailLog}', [EmailLogController::class, 'show'])->name('emails.show');
    });
    Route::post('/emails/{emailLog}/resend', [EmailLogController::class, 'resend'])
        ->middleware('role:hr_admin')
        ->name('emails.resend');

    // =========================================================================
    // HR Records CRUD Modules (RBAC-Protected RESTful Controllers)
    // NOTE: Static `/create` routes are registered BEFORE `/{model}` show routes!
    // =========================================================================

    // 1. Policy Documents (RBAC-RAG Knowledge Base): All roles view scoped; HR Admin full CRUD
    Route::get('/policies', [PolicyDocumentController::class, 'index'])->name('policies.index');
    Route::middleware('role:hr_admin')->group(function (): void {
        Route::get('/policies/create', [PolicyDocumentController::class, 'create'])->name('policies.create');
        Route::post('/policies', [PolicyDocumentController::class, 'store'])->name('policies.store');
        Route::get('/policies/{policy}/edit', [PolicyDocumentController::class, 'edit'])->name('policies.edit');
        Route::put('/policies/{policy}', [PolicyDocumentController::class, 'update'])->name('policies.update');
        Route::delete('/policies/{policy}', [PolicyDocumentController::class, 'destroy'])->name('policies.destroy');
    });
    Route::get('/policies/{policy}', [PolicyDocumentController::class, 'show'])->name('policies.show');

    // 2. Shifts Roster: Staff view their own, Manager the assigned team; HR Admin full CRUD
    Route::get('/shifts', [ShiftController::class, 'index'])->name('shifts.index');
    Route::middleware('role:hr_admin')->group(function (): void {
        Route::get('/shifts/draft', [ShiftController::class, 'draft'])->name('shifts.draft');
        Route::post('/shifts/draft', [ShiftController::class, 'storeDraft'])->name('shifts.draft.store');
        Route::get('/shifts/create', [ShiftController::class, 'create'])->name('shifts.create');
        Route::post('/shifts', [ShiftController::class, 'store'])->name('shifts.store');
        Route::get('/shifts/{shift}/edit', [ShiftController::class, 'edit'])->name('shifts.edit');
        Route::put('/shifts/{shift}', [ShiftController::class, 'update'])->name('shifts.update');
        Route::delete('/shifts/{shift}', [ShiftController::class, 'destroy'])->name('shifts.destroy');
    });
    Route::get('/shifts/{shift}', [ShiftController::class, 'show'])->name('shifts.show');

    // 3. Employees Directory: Manager views the assigned team (no salary); HR Admin full CRUD
    Route::middleware('role:manager,hr_admin')->group(function (): void {
        Route::get('/employees', [EmployeeController::class, 'index'])->name('employees.index');
    });
    Route::middleware('role:hr_admin')->group(function (): void {
        Route::get('/employees/create', [EmployeeController::class, 'create'])->name('employees.create');
        Route::post('/employees', [EmployeeController::class, 'store'])->name('employees.store');
        Route::get('/employees/{employee}/edit', [EmployeeController::class, 'edit'])->name('employees.edit');
        Route::put('/employees/{employee}', [EmployeeController::class, 'update'])->name('employees.update');
        Route::delete('/employees/{employee}', [EmployeeController::class, 'destroy'])->name('employees.destroy');
        Route::post('/employees/{employee}/restore', [EmployeeController::class, 'restore'])->withTrashed()->name('employees.restore');
    });
    Route::get('/employees/{employee}', [EmployeeController::class, 'show'])
        ->middleware('role:manager,hr_admin')
        ->name('employees.show');

    // 4. Attendance Logs: Manager views the assigned team; HR Admin full CRUD
    Route::get('/attendance', [AttendanceLogController::class, 'index'])
        ->middleware('role:manager,hr_admin')
        ->name('attendance.index');
    Route::middleware('role:hr_admin')->group(function (): void {
        Route::post('/attendance/anomaly-check', [AttendanceLogController::class, 'check'])->name('attendance.check');
        Route::post('/attendance/sync', [AttendanceLogController::class, 'sync'])->name('attendance.sync');
        Route::get('/attendance/create', [AttendanceLogController::class, 'create'])->name('attendance.create');
        Route::post('/attendance', [AttendanceLogController::class, 'store'])->name('attendance.store');
        Route::get('/attendance/{attendance}/edit', [AttendanceLogController::class, 'edit'])->name('attendance.edit');
        Route::put('/attendance/{attendance}', [AttendanceLogController::class, 'update'])->name('attendance.update');
        Route::delete('/attendance/{attendance}', [AttendanceLogController::class, 'destroy'])->name('attendance.destroy');
    });
    Route::get('/attendance/{attendance}', [AttendanceLogController::class, 'show'])
        ->middleware('role:manager,hr_admin')
        ->name('attendance.show');

    // Statutory rates used by payroll: HR Admin full CRUD
    Route::resource('statutory-rates', StatutoryRateController::class)->except('show')->middleware('role:hr_admin');

    // 5. Departments: Manager views the assigned team; HR Admin full CRUD
    Route::get('/departments', [DepartmentController::class, 'index'])
        ->middleware('role:manager,hr_admin')
        ->name('departments.index');
    Route::middleware('role:hr_admin')->group(function (): void {
        Route::get('/departments/create', [DepartmentController::class, 'create'])->name('departments.create');
        Route::post('/departments', [DepartmentController::class, 'store'])->name('departments.store');
        Route::get('/departments/{department}/edit', [DepartmentController::class, 'edit'])->name('departments.edit');
        Route::put('/departments/{department}', [DepartmentController::class, 'update'])->name('departments.update');
        Route::delete('/departments/{department}', [DepartmentController::class, 'destroy'])->name('departments.destroy');
    });
    Route::get('/departments/{department}', [DepartmentController::class, 'show'])
        ->middleware('role:manager,hr_admin')
        ->name('departments.show');
});
