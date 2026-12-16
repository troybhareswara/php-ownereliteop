<?php

use App\Http\Controllers\Admin\BookingController as AdminBookingController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\PropertyController as AdminPropertyController;
use App\Http\Controllers\Admin\SalesReportController as AdminSalesReportController;
use App\Http\Controllers\Admin\SettingController as AdminSettingController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Api\BookingApiController;
use App\Http\Controllers\Api\NotificationApiController;
use App\Http\Controllers\Api\PropertyApiController;
use App\Http\Controllers\Api\SalesReportApiController;
use App\Http\Controllers\Api\UploadApiController;
use App\Http\Controllers\Api\UserApiController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Client\DashboardController as ClientDashboardController;
use Illuminate\Support\Facades\Route;

// Root redirect based on auth & role
Route::get('/', [LoginController::class, 'home'])->name('home');

// Auth
Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [LoginController::class, 'login'])->name('login.attempt');
Route::post('/logout', [LoginController::class, 'logout'])->middleware('auth')->name('logout');

// Admin Web Routes
Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'role:ADMIN'])
    ->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

        Route::resource('properties', AdminPropertyController::class)->except(['show']);
        Route::resource('bookings', AdminBookingController::class)->except(['show']);
        Route::resource('users', AdminUserController::class)->except(['show']);

        Route::get('/reports/sales', [AdminSalesReportController::class, 'index'])->name('reports.sales');
        Route::get('/reports/sales/csv', [AdminSalesReportController::class, 'exportCsv'])->name('reports.sales.csv');
        Route::get('/reports/sales/print', [AdminSalesReportController::class, 'print'])->name('reports.sales.print');

        Route::get('/settings', [AdminSettingController::class, 'index'])->name('settings.index');
        Route::put('/settings', [AdminSettingController::class, 'update'])->name('settings.update');
    });

// Client Web Routes
Route::prefix('client')
    ->name('client.')
    ->middleware(['auth', 'role:CLIENT'])
    ->group(function () {
        Route::get('/dashboard', [ClientDashboardController::class, 'index'])->name('dashboard');
    });

// JSON API Routes (Session-authenticated + Policy/Role protected)
Route::prefix('api')
    ->name('api.')
    ->middleware(['auth', 'throttle:60,1'])
    ->group(function () {
        // Properties
        Route::get('/properties', [PropertyApiController::class, 'index'])->name('properties.index');
        Route::get('/properties/{property}', [PropertyApiController::class, 'show'])->name('properties.show');
        Route::middleware('role:ADMIN')->group(function () {
            Route::post('/properties', [PropertyApiController::class, 'store'])->name('properties.store');
            Route::put('/properties/{property}', [PropertyApiController::class, 'update'])->name('properties.update');
            Route::delete('/properties/{property}', [PropertyApiController::class, 'destroy'])->name('properties.destroy');
        });

        // Bookings
        Route::get('/bookings', [BookingApiController::class, 'index'])->name('bookings.index');
        Route::get('/bookings/property/{property}/calendar', [BookingApiController::class, 'calendar'])->name('bookings.calendar');
        Route::get('/bookings/{booking}', [BookingApiController::class, 'show'])->name('bookings.show');
        Route::middleware('role:ADMIN')->group(function () {
            Route::post('/bookings', [BookingApiController::class, 'store'])->name('bookings.store');
            Route::put('/bookings/{booking}', [BookingApiController::class, 'update'])->name('bookings.update');
            Route::delete('/bookings/{booking}', [BookingApiController::class, 'destroy'])->name('bookings.destroy');
        });

        // Users (Admin only)
        Route::middleware('role:ADMIN')->group(function () {
            Route::get('/users', [UserApiController::class, 'index'])->name('users.index');
            Route::get('/users/{user}', [UserApiController::class, 'show'])->name('users.show');
            Route::post('/users', [UserApiController::class, 'store'])->name('users.store');
            Route::put('/users/{user}', [UserApiController::class, 'update'])->name('users.update');
            Route::delete('/users/{user}', [UserApiController::class, 'destroy'])->name('users.destroy');

            Route::get('/reports/sales', [SalesReportApiController::class, 'index'])
                ->middleware('throttle:15,1')
                ->name('reports.sales');
            Route::post('/upload', [UploadApiController::class, 'store'])
                ->middleware('throttle:15,1')
                ->name('upload');
        });

        // Notifications
        Route::get('/notifications/payouts', [NotificationApiController::class, 'payouts'])->name('notifications.payouts');
    });
