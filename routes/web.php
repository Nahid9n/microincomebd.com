<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\VerificationController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CommissionController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Client\JobController;
use App\Http\Controllers\PanelController;
use App\Http\Controllers\Worker\BrowseController;
use Illuminate\Support\Facades\Route;

// The public website replaces this in Phase 4.
Route::redirect('/', '/login');

Route::middleware('guest')->group(function () {
    Route::get('register', [RegisterController::class, 'create'])->name('register');
    Route::post('register', [RegisterController::class, 'store'])->middleware('throttle:sensitive');
    Route::get('login', [LoginController::class, 'create'])->name('login');
    Route::post('login', [LoginController::class, 'store'])->middleware('throttle:login');
    Route::get('forgot-password', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('forgot-password', [PasswordResetController::class, 'email'])->middleware('throttle:sensitive')->name('password.email');
    Route::get('reset-password/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('reset-password', [PasswordResetController::class, 'update'])->middleware('throttle:sensitive')->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::post('logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('email/verify', [VerificationController::class, 'notice'])->name('verification.notice');
    Route::get('email/verify/{id}/{hash}', [VerificationController::class, 'verify'])
        ->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
    Route::post('email/verification-notification', [VerificationController::class, 'send'])
        ->middleware('throttle:sensitive')->name('verification.send');


    Route::middleware('verified')->prefix('panel')->group(function () {
        Route::get('/', [PanelController::class, 'index'])->name('home');
        Route::post('role', [PanelController::class, 'addRole'])->name('account.role');

        Route::middleware('permission:jobs.claim')->group(function () {
            Route::get('browse', [BrowseController::class, 'index'])->name('jobs.browse');
            Route::get('browse/{job}', [BrowseController::class, 'show'])->name('jobs.show');
        });

        Route::middleware('permission:jobs.create')->name('client.')->group(function () {
            Route::resource('jobs', JobController::class)->except('show')->parameters(['jobs' => 'job']);
        });

        Route::name('admin.')->group(function () {
            Route::get('users', [UserController::class, 'index'])->middleware('permission:users.view')->name('users');
            Route::patch('users/{user}/status', [UserController::class, 'status'])->middleware('permission:users.manage')->name('users.status');

            Route::middleware('permission:categories.manage')->group(function () {
                Route::get('categories', [CategoryController::class, 'index'])->name('categories');
                Route::post('categories', [CategoryController::class, 'store'])->name('categories.store');
                Route::put('categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
            });

            Route::middleware('permission:roles.manage')->group(function () {
                Route::get('roles', [RoleController::class, 'index'])->name('roles');
                Route::put('roles/{role}', [RoleController::class, 'update'])->name('roles.update');
            });

            Route::middleware('permission:commission.manage')->group(function () {
                Route::get('commission', [CommissionController::class, 'edit'])->name('commission');
                Route::put('commission', [CommissionController::class, 'update'])->name('commission.update');
            });
        });
    });
});
