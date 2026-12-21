<?php

use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingAdminController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HistoryController;
use App\Http\Controllers\JobOrderController;
use App\Http\Controllers\MotorcycleController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\QueueController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\ServiceImportController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

// 1. Login and Registration
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);

    // Forgot password: email a reset link, then set a new password.
    Route::get('/forgot-password', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'email'])->middleware('throttle:6,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->middleware('throttle:6,1')->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // 2-3. Admin / Customer / Mechanic dashboards
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // 7. Live Queue Board (all roles)
    Route::get('/queue', [QueueController::class, 'board'])->name('queue');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications');
    Route::post('/notifications/read', [NotificationController::class, 'readAll'])->name('notifications.read');

    // My Profile (all roles)
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'password'])->middleware('throttle:6,1')->name('profile.password');

    // 10. Maintenance History (rules checked in the controller per role)
    Route::get('/motorcycles/{motorcycle}/history', [HistoryController::class, 'show'])->name('history.show');

    // 8. Job order details (customer read-only, mechanic assigned, admin all)
    Route::get('/jobs/{job}', [JobOrderController::class, 'show'])->name('jobs.show');
    Route::get('/receipts/{payment}', [PaymentController::class, 'receipt'])->name('receipts.show');

    // 4-5. Motorcycles and booking (Customer + Admin)
    Route::middleware('role:Customer,Admin')->group(function () {
        Route::resource('motorcycles', MotorcycleController::class)->except('show');
        Route::get('/bookings/create', [BookingController::class, 'create'])->name('bookings.create');
        Route::post('/bookings', [BookingController::class, 'store'])->name('bookings.store');
        Route::get('/bookings/{booking}/reschedule', [BookingController::class, 'edit'])->name('bookings.edit');
        Route::put('/bookings/{booking}', [BookingController::class, 'update'])->name('bookings.update');
        Route::post('/bookings/{booking}/cancel', [BookingController::class, 'cancel'])->name('bookings.cancel');
    });

    Route::middleware('role:Customer')->group(function () {
        Route::get('/my-bookings', [BookingController::class, 'index'])->name('bookings.index');
    });

    // 8-9. Job orders: list + work updates (Mechanic + Admin)
    Route::middleware('role:Mechanic,Admin')->group(function () {
        Route::get('/jobs', [JobOrderController::class, 'index'])->name('jobs.index');
        Route::put('/jobs/{job}/work', [JobOrderController::class, 'updateWork'])->name('jobs.work');
    });

    Route::middleware('role:Admin')->prefix('admin')->group(function () {
        // 6. Booking and Queue Management
        Route::get('/bookings', [BookingAdminController::class, 'index'])->name('admin.bookings');
        Route::post('/bookings/walk-in', [BookingAdminController::class, 'walkIn'])->name('admin.bookings.walkin');
        Route::post('/bookings/{booking}/check-in', [BookingAdminController::class, 'checkIn'])->name('admin.bookings.checkin');
        Route::post('/bookings/{booking}/no-show', [BookingAdminController::class, 'noShow'])->name('admin.bookings.noshow');

        // 8. Job-order charges and assignment
        Route::put('/jobs/{job}/charges', [JobOrderController::class, 'updateCharges'])->name('jobs.charges');
        Route::post('/jobs/{job}/items', [JobOrderController::class, 'addItem'])->name('jobs.items.store');
        Route::delete('/jobs/{job}/items/{item}', [JobOrderController::class, 'removeItem'])->name('jobs.items.destroy');

        // 11. Billing and Payment
        Route::get('/billing', [PaymentController::class, 'index'])->name('billing.index');
        Route::get('/billing/{job}', [PaymentController::class, 'create'])->name('billing.create');
        Route::post('/billing/{job}', [PaymentController::class, 'store'])->name('billing.store');

        // 12-13. Services, PMS rules, CSV import
        Route::get('/services/import', [ServiceImportController::class, 'form'])->name('services.import');
        Route::get('/services/import/template', [ServiceImportController::class, 'template'])->name('services.import.template');
        Route::post('/services/import/preview', [ServiceImportController::class, 'preview'])->name('services.import.preview');
        Route::post('/services/import/confirm', [ServiceImportController::class, 'confirm'])->name('services.import.confirm');
        Route::resource('services', ServiceController::class)->except(['show', 'destroy']);

        // 14. User Management
        Route::resource('users', UserController::class)->except(['show', 'destroy']);

        // 15. Reports and Audit Log
        Route::get('/reports', [ReportController::class, 'index'])->name('reports');
        Route::get('/reports/export', [ReportController::class, 'export'])->name('reports.export');
        Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit');

        // PMS reminders: also run daily at 7:00 AM by the scheduler.
        Route::post('/pms-reminders', [DashboardController::class, 'sendPmsReminders'])->middleware('throttle:6,1')->name('admin.pms.remind');
    });
});
