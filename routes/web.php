<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\VerificationController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CommissionController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Client\JobController;
use App\Http\Controllers\Admin\FinanceController;
use App\Http\Controllers\Admin\ModerationController;
use App\Http\Controllers\Client\DepositController;
use App\Http\Controllers\Client\PublishController;
use App\Http\Controllers\Client\ReviewController;
use App\Http\Controllers\FileController;
use App\Http\Controllers\WalletController;
use App\Http\Controllers\Worker\WithdrawalController;
use App\Http\Controllers\Worker\WorkController;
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
        Route::get('account', [AccountController::class, 'edit'])->name('account.edit');
        Route::put('account', [AccountController::class, 'update'])->name('account.update');
        Route::put('account/password', [AccountController::class, 'password'])->middleware('throttle:sensitive')->name('account.password');

        Route::post('role', [PanelController::class, 'addRole'])->name('account.role');

        Route::get('wallet', WalletController::class)->name('wallet');
        Route::get('files/proof/{file}', [FileController::class, 'proof'])->name('files.proof');
        Route::get('files/slip/{deposit}', [FileController::class, 'slip'])->name('files.slip');

        Route::middleware('permission:submissions.create')->group(function () {
            Route::post('browse/{job}/claim', [WorkController::class, 'claim'])->middleware('throttle:30,1')->name('jobs.claim');
            Route::get('work', [WorkController::class, 'index'])->name('work.index');
            Route::get('work/{submission}', [WorkController::class, 'show'])->name('work.show');
            Route::post('work/{submission}', [WorkController::class, 'submit'])->middleware('throttle:20,1')->name('work.submit');
            Route::post('work/{submission}/dispute', [WorkController::class, 'dispute'])->name('work.dispute');
        });

        Route::middleware('permission:withdrawals.request')->group(function () {
            Route::get('withdrawals', [WithdrawalController::class, 'index'])->name('withdrawals.index');
            Route::post('withdrawals', [WithdrawalController::class, 'store'])->middleware('throttle:10,1')->name('withdrawals.store');
            Route::post('payout-accounts', [WithdrawalController::class, 'storeMethod'])->middleware('throttle:10,1')->name('withdrawals.method');
        });

        Route::name('client.')->group(function () {
            Route::post('jobs/{job}/{action}', PublishController::class)->whereIn('action', ['publish', 'pause', 'resume', 'cancel'])
                ->middleware('permission:jobs.create')->name('jobs.action');

            Route::middleware('permission:deposits.create')->group(function () {
                Route::get('deposits', [DepositController::class, 'index'])->name('deposits.index');
                Route::post('deposits', [DepositController::class, 'store'])->middleware('throttle:10,1')->name('deposits.store');
            });

            Route::middleware('permission:submissions.review')->group(function () {
                Route::get('review', [ReviewController::class, 'index'])->name('review.index');
                Route::get('review/{submission}', [ReviewController::class, 'show'])->name('review.show');
                Route::post('review/{submission}', [ReviewController::class, 'decide'])->name('review.decide');
            });
        });

        Route::middleware('permission:jobs.claim')->group(function () {
            Route::get('browse', [BrowseController::class, 'index'])->name('jobs.browse');
            Route::get('browse/{job}', [BrowseController::class, 'show'])->name('jobs.show');
        });

        Route::middleware('permission:jobs.create')->name('client.')->group(function () {
            Route::resource('jobs', JobController::class)->except('show')->parameters(['jobs' => 'job']);
        });

        Route::name('admin.')->group(function () {
            Route::middleware('permission:jobs.moderate')->group(function () {
                Route::get('moderation', [ModerationController::class, 'jobs'])->name('moderation');
                Route::post('moderation/{job}', [ModerationController::class, 'moderate'])->name('moderation.decide');
            });
            Route::middleware('permission:disputes.resolve')->group(function () {
                Route::get('disputes', [ModerationController::class, 'disputes'])->name('disputes');
                Route::post('disputes/{dispute}', [ModerationController::class, 'resolve'])->name('disputes.resolve');
            });
            Route::middleware('permission:deposits.approve')->group(function () {
                Route::get('admin-deposits', [FinanceController::class, 'deposits'])->name('deposits');
                Route::post('admin-deposits/{deposit}', [FinanceController::class, 'reviewDeposit'])->name('deposits.review');
            });
            Route::middleware('permission:withdrawals.approve')->group(function () {
                Route::get('admin-withdrawals', [FinanceController::class, 'withdrawals'])->name('withdrawals');
                Route::post('admin-withdrawals/{withdrawal}', [FinanceController::class, 'reviewWithdrawal'])->name('withdrawals.review');
            });
            Route::middleware('permission:gateways.manage')->group(function () {
                Route::get('gateways', [FinanceController::class, 'gateways'])->name('gateways');
                Route::put('gateways/{gateway}', [FinanceController::class, 'updateGateway'])->name('gateways.update');
            });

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
