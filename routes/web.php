<?php

use App\Http\Controllers\AdminLogin;
use App\Http\Controllers\Iwrs\DashboardController;
use App\Http\Controllers\Iwrs\ModuleBrowserController;
use App\Http\Controllers\Iwrs\ProfileController;
use App\Http\Middleware\AdminLoggedIn;
use App\Http\Middleware\AdminLoggedOut;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

$adminPrefix = admin_prefix();

Route::redirect('/', '/'.$adminPrefix.'/dashboard');

Route::middleware([AdminLoggedOut::class])->prefix($adminPrefix)->group(function () {
    Route::get('/login', [AdminLogin::class, 'index'])->name('login');
    Route::post('/login', [AdminLogin::class, 'login'])->name('login.post');
    Route::get('/account/password/reset', [AdminLogin::class, 'viewForgetPassword']);
    Route::post('/forget-password', fn () => back()->with('emsg', 'Password reset is managed from the EDC application.'));
    Route::get('/forget-password/email-sent', [AdminLogin::class, 'emailSent']);
    Route::get('/password/reset', [AdminLogin::class, 'viewResetPassword']);
    Route::post('/reset-password', fn () => back()->with('emsg', 'Password reset is managed from the EDC application.'));
    Route::get('/account/invalid_link', [AdminLogin::class, 'invalidLink']);
});

Route::middleware([AdminLoggedIn::class])->group(function () use ($adminPrefix) {
    Route::get('/logout', function () {
        Auth::logout();
        session()->invalidate();
        session()->regenerateToken();
        session()->forget('adminLoggedIn');

        return redirect(admin_route_path('login'));
    });

    Route::prefix($adminPrefix)->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('iwrs.dashboard.root');
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('iwrs.dashboard');
        Route::get('/profile', [ProfileController::class, 'show'])->name('iwrs.profile');
        Route::post('/profile/update-details', [ProfileController::class, 'updateDetails'])->name('iwrs.profile.update-details');
        Route::post('/profile/update-password', [ProfileController::class, 'updatePassword'])->name('iwrs.profile.update-password');
        Route::post('/arms', [DashboardController::class, 'storeArm'])->name('iwrs.arms.store');
        Route::post('/kits', [DashboardController::class, 'storeKit'])->name('iwrs.kits.store');
        Route::post('/randomize', [DashboardController::class, 'randomize'])->name('iwrs.randomize');
        Route::post('/dispense', [DashboardController::class, 'dispense'])->name('iwrs.dispense');

        Route::get('/randomization', [ModuleBrowserController::class, 'randomization'])->name('iwrs.modules.randomization');
        Route::get('/drug-supply', [ModuleBrowserController::class, 'drugSupply'])->name('iwrs.modules.drug-supply');
        Route::get('/shipments', [ModuleBrowserController::class, 'shipments'])->name('iwrs.modules.shipments');
        Route::get('/unblinding', [ModuleBrowserController::class, 'unblinding'])->name('iwrs.modules.unblinding');
        Route::get('/audit-trail', [ModuleBrowserController::class, 'audit'])->name('iwrs.modules.audit');
        Route::get('/notifications', [ModuleBrowserController::class, 'notifications'])->name('iwrs.modules.notifications');
        Route::get('/api-logs', [ModuleBrowserController::class, 'apiLogs'])->name('iwrs.modules.api-logs');
        Route::post('/sample-data', [ModuleBrowserController::class, 'createSampleData'])->name('iwrs.sample-data');
    });
});
