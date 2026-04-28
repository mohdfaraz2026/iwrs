<?php

use App\Http\Controllers\AdminLogin;
use App\Http\Controllers\Iwrs\AccessControlController;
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
        Route::get('/', [DashboardController::class, 'index'])->middleware('iwrs.permission:dashboard.view')->name('iwrs.dashboard.root');
        Route::get('/dashboard', [DashboardController::class, 'index'])->middleware('iwrs.permission:dashboard.view')->name('iwrs.dashboard');
        Route::get('/profile', [ProfileController::class, 'show'])->middleware('iwrs.permission:profile.manage')->name('iwrs.profile');
        Route::post('/profile/update-details', [ProfileController::class, 'updateDetails'])->middleware('iwrs.permission:profile.manage')->name('iwrs.profile.update-details');
        Route::post('/profile/update-password', [ProfileController::class, 'updatePassword'])->middleware('iwrs.permission:profile.manage')->name('iwrs.profile.update-password');
        Route::post('/arms', [DashboardController::class, 'storeArm'])->middleware('iwrs.permission:study_setup.manage')->name('iwrs.arms.store');
        Route::post('/kits', [DashboardController::class, 'storeKit'])->middleware('iwrs.permission:supply.manage')->name('iwrs.kits.store');
        Route::post('/randomize', [DashboardController::class, 'randomize'])->middleware('iwrs.permission:randomization.execute')->name('iwrs.randomize');
        Route::post('/dispense', [DashboardController::class, 'dispense'])->middleware('iwrs.permission:supply.dispense')->name('iwrs.dispense');

        Route::get('/randomization', [ModuleBrowserController::class, 'randomization'])->middleware('iwrs.permission:randomization.view')->name('iwrs.modules.randomization');
        Route::get('/randomization-design', [ModuleBrowserController::class, 'randomizationDesign'])->middleware('iwrs.permission:randomization.view')->name('iwrs.modules.randomization-design');
        Route::get('/strata-blocks', [ModuleBrowserController::class, 'strataBlocks'])->middleware('iwrs.permission:study_setup.view')->name('iwrs.modules.strata-blocks');
        Route::get('/treatment-arms', [ModuleBrowserController::class, 'treatmentArms'])->middleware('iwrs.permission:study_setup.view')->name('iwrs.modules.treatment-arms');
        Route::get('/drug-supply', [ModuleBrowserController::class, 'drugSupply'])->middleware('iwrs.permission:supply.view')->name('iwrs.modules.drug-supply');
        Route::get('/shipments', [ModuleBrowserController::class, 'shipments'])->middleware('iwrs.permission:shipments.view')->name('iwrs.modules.shipments');
        Route::get('/unblinding', [ModuleBrowserController::class, 'unblinding'])->middleware('iwrs.permission:unblinding.view')->name('iwrs.modules.unblinding');
        Route::get('/audit-trail', [ModuleBrowserController::class, 'audit'])->middleware('iwrs.permission:audit.view')->name('iwrs.modules.audit');
        Route::get('/notifications', [ModuleBrowserController::class, 'notifications'])->middleware('iwrs.permission:notifications.view')->name('iwrs.modules.notifications');
        Route::get('/api-logs', [ModuleBrowserController::class, 'apiLogs'])->middleware('iwrs.permission:api_logs.view')->name('iwrs.modules.api-logs');
        Route::post('/sample-data', [ModuleBrowserController::class, 'createSampleData'])->middleware('iwrs.permission:study_setup.manage')->name('iwrs.sample-data');

        Route::get('/access/users', [AccessControlController::class, 'users'])->middleware('iwrs.permission:access_control.manage')->name('iwrs.access.users');
        Route::get('/access/users/{user}/edit', [AccessControlController::class, 'editUser'])->middleware('iwrs.permission:access_control.manage')->name('iwrs.access.users.edit');
        Route::post('/access/users/{user}', [AccessControlController::class, 'updateUser'])->middleware('iwrs.permission:access_control.manage')->name('iwrs.access.users.update');
        Route::post('/access/users/{user}/reset', [AccessControlController::class, 'resetUser'])->middleware('iwrs.permission:access_control.manage')->name('iwrs.access.users.reset');
        Route::get('/access/roles', [AccessControlController::class, 'roles'])->middleware('iwrs.permission:access_control.manage')->name('iwrs.access.roles');
        Route::post('/access/roles/{role}', [AccessControlController::class, 'updateRole'])->middleware('iwrs.permission:access_control.manage')->name('iwrs.access.roles.update');
        Route::post('/access/roles/{role}/reset', [AccessControlController::class, 'resetRole'])->middleware('iwrs.permission:access_control.manage')->name('iwrs.access.roles.reset');
    });
});
