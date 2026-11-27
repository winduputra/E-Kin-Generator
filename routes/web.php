<?php

use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ImpersonationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\UserRhkController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
})->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/dashboard/quick-generate', [DashboardController::class, 'quickGenerate'])->name('dashboard.quick-generate');
    Route::post('/daily-logs', [DashboardController::class, 'storeDailyLog'])->name('daily-logs.store');
    Route::post('/switch-model', [DashboardController::class, 'switchModel'])->name('switch-model');

    Route::resource('user-rhks', UserRhkController::class)
        ->except(['show'])
        ->parameters(['user-rhks' => 'userRhk']);
    Route::post('/user-rhks/{userRhk}/regenerate', [UserRhkController::class, 'regenerate'])
        ->name('user-rhks.regenerate');

    Route::middleware('admin')->group(function () {
        Route::post('/admin/impersonate/{user}', [ImpersonationController::class, 'start'])
            ->name('admin.impersonate');
        Route::post('/admin/impersonate/{user}/rhks', [ImpersonationController::class, 'manageRhks'])
            ->name('admin.impersonate.rhks');
        Route::post('/admin/impersonate-stop', [ImpersonationController::class, 'stop'])
            ->name('admin.impersonate.stop');

        Route::get('/admin/users', [UserManagementController::class, 'index'])->name('admin.users.index');
        Route::post('/admin/users', [UserManagementController::class, 'store'])->name('admin.users.store');
        Route::put('/admin/users/{user}', [UserManagementController::class, 'update'])->name('admin.users.update');
        Route::put('/admin/users/{user}/profile', [UserManagementController::class, 'updateProfile'])
            ->name('admin.users.profile.update');
        Route::put('/admin/users/{user}/password', [UserManagementController::class, 'updatePassword'])
            ->name('admin.users.password');
        Route::delete('/admin/users/{user}', [UserManagementController::class, 'destroy'])->name('admin.users.destroy');
    });
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
