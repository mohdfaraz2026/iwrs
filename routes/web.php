<?php

use App\Http\Controllers\AdminLogin;
use App\Http\Controllers\Iwrs\AccessControlController;
use App\Http\Controllers\Iwrs\DashboardController;
use App\Http\Controllers\Iwrs\DeveloperToolsController;
use App\Http\Controllers\Iwrs\OversightModuleController;
use App\Http\Controllers\Iwrs\ProfileController;
use App\Http\Controllers\Iwrs\ShipmentModuleController;
use App\Http\Controllers\Iwrs\SponsorPortalSettingsController;
use App\Http\Controllers\Iwrs\StudySetupModuleController;
use App\Http\Controllers\Iwrs\SupplyModuleController;
use App\Http\Controllers\Sponsor\DashboardController as SponsorDashboardController;
use App\Http\Middleware\AdminLoggedIn;
use App\Http\Middleware\AdminLoggedOut;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

$adminPrefix = admin_prefix();

Route::redirect('/', '/' . $adminPrefix . '/dashboard');

/* ADMIN ROUTES BEFORE LOGIN */
Route::middleware([AdminLoggedOut::class])->prefix($adminPrefix)->group(function () {
  Route::get('/login', [AdminLogin::class, 'index'])->name('login');
  Route::post('/login', [AdminLogin::class, 'login'])->name('login.post');
  Route::get('/account/password/reset', [AdminLogin::class, 'viewForgetPassword']);
  Route::post('/forget-password', fn() => back()->with('emsg', 'Password reset is managed from the EDC application.'));
  Route::get('/forget-password/email-sent', [AdminLogin::class, 'emailSent']);
  Route::get('/password/reset', [AdminLogin::class, 'viewResetPassword']);
  Route::post('/reset-password', fn() => back()->with('emsg', 'Password reset is managed from the EDC application.'));
  Route::get('/account/invalid_link', [AdminLogin::class, 'invalidLink']);
});

/* ADMIN ROUTES AFTER LOGIN */
Route::middleware([AdminLoggedIn::class])->group(function () use ($adminPrefix) {
  Route::get('/logout', function () {
    Auth::logout();
    session()->invalidate();
    session()->regenerateToken();
    session()->forget('adminLoggedIn');

    return redirect(admin_route_path('login'));
  });

    Route::prefix($adminPrefix)->middleware('part11.signature')->group(function () {
    Route::middleware('iwrs.permission:dashboard.view')->group(function () {
      Route::get('/', [DashboardController::class, 'index'])->name('iwrs.dashboard.root');

      Route::prefix('/dashboard')->group(function () {
        Route::get('', [DashboardController::class, 'index'])->name('iwrs.dashboard');
        Route::get('/activity', [DashboardController::class, 'activity'])->name('iwrs.dashboard.activity');
        Route::get('/supply', [DashboardController::class, 'supply'])->name('iwrs.dashboard.supply');
        Route::get('/oversight', [DashboardController::class, 'oversight'])->name('iwrs.dashboard.oversight');
      });
    });

    Route::prefix('/profile')->middleware('iwrs.permission:profile.manage')->group(function () {
      Route::get('', [ProfileController::class, 'show'])->name('iwrs.profile');
      Route::post('/update-details', [ProfileController::class, 'updateDetails'])->name('iwrs.profile.update-details');
      Route::post('/update-password', [ProfileController::class, 'updatePassword'])->name('iwrs.profile.update-password');
    });

    Route::middleware('iwrs.permission:study_setup.manage')->group(function () {
      Route::prefix('/arms')->group(function () {
        Route::post('', [DashboardController::class, 'storeArm'])->name('iwrs.arms.store');
        Route::post('/deactivate', [DashboardController::class, 'deactivateArm'])->name('iwrs.arms.deactivate');
        Route::post('/delete', [DashboardController::class, 'deleteArm'])->name('iwrs.arms.delete');
      });

      Route::prefix('/schemes')->group(function () {
        Route::post('', [StudySetupModuleController::class, 'storeScheme'])->name('iwrs.schemes.store');
        Route::post('/deactivate', [DashboardController::class, 'deactivateScheme'])->name('iwrs.schemes.deactivate');
      });

      Route::post('/study-settings', [StudySetupModuleController::class, 'storeStudySetting'])->name('iwrs.study-settings.store');
      Route::post('/randomization/reset-candidate', [StudySetupModuleController::class, 'resetRandomizationCandidate'])->name('iwrs.randomization.reset-candidate');

      Route::prefix('/strata')->group(function () {
        Route::post('', [StudySetupModuleController::class, 'storeStratum'])->name('iwrs.strata.store');
        Route::post('/deactivate', [StudySetupModuleController::class, 'deactivateStratum'])->name('iwrs.strata.deactivate');
      });

      Route::prefix('/blocks')->group(function () {
        Route::post('', [StudySetupModuleController::class, 'storeBlock'])->name('iwrs.blocks.store');
        Route::post('/delete', [StudySetupModuleController::class, 'deleteBlock'])->name('iwrs.blocks.delete');
      });

      Route::prefix('/list-entries')->group(function () {
        Route::post('', [StudySetupModuleController::class, 'storeListEntry'])->name('iwrs.list-entries.store');
        Route::post('/delete', [StudySetupModuleController::class, 'deleteListEntry'])->name('iwrs.list-entries.delete');
      });
    });

    Route::middleware('iwrs.permission:supply.manage')->group(function () {
      Route::prefix('/kits')->group(function () {
        Route::post('', [DashboardController::class, 'storeKit'])->name('iwrs.kits.store');
        Route::post('/delete', [DashboardController::class, 'deleteKit'])->name('iwrs.kits.delete');
      });

      Route::post('/inventory/action', [DashboardController::class, 'updateInventory'])->name('iwrs.inventory.update');
    });

    Route::post('/randomize', [DashboardController::class, 'randomize'])
      ->middleware('iwrs.permission:randomization.execute')
      ->name('iwrs.randomize');

    Route::post('/dispense', [DashboardController::class, 'dispense'])
      ->middleware('iwrs.permission:supply.dispense')
      ->name('iwrs.dispense');

    Route::middleware('iwrs.permission:shipments.edit')->group(function () {
      Route::prefix('/shipments')->group(function () {
        Route::post('', [DashboardController::class, 'storeShipment'])->name('iwrs.shipments.store');
        Route::post('/dispatch', [DashboardController::class, 'dispatchDraftShipment'])->name('iwrs.shipments.dispatch');
        Route::post('/delete', [DashboardController::class, 'deleteShipment'])->name('iwrs.shipments.delete');
        Route::post('/receive', [DashboardController::class, 'receiveShipment'])->name('iwrs.shipments.receive');
        Route::post('/acknowledge', [DashboardController::class, 'acknowledgeShipment'])->name('iwrs.shipments.acknowledge');
      });

      Route::prefix('/resupply-requests')->group(function () {
        Route::post('', [DashboardController::class, 'storeResupplyRequest'])->name('iwrs.resupply.store');
        Route::post('/approve', [DashboardController::class, 'approveResupplyRequest'])->name('iwrs.resupply.approve');
        Route::post('/delete', [DashboardController::class, 'deleteResupplyRequest'])->name('iwrs.resupply.delete');
        Route::post('/fulfill', [DashboardController::class, 'fulfillResupplyRequest'])->name('iwrs.resupply.fulfill');
        Route::post('/generate-threshold', [DashboardController::class, 'generateThresholdResupply'])->name('iwrs.resupply.generate-threshold');
      });
    });

    Route::middleware('iwrs.permission:notifications.view')->group(function () {
      Route::prefix('/notifications')->group(function () {
        Route::post('/process', [DashboardController::class, 'processNotifications'])->name('iwrs.notifications.process');
        Route::post('/retry', [DashboardController::class, 'retryNotification'])->name('iwrs.notifications.retry');
      });
    });

    Route::middleware('iwrs.permission:subject-services.edit')->group(function () {
      Route::post('/returns', [DashboardController::class, 'storeReturn'])->name('iwrs.returns.store');
      Route::post('/replacements', [DashboardController::class, 'storeReplacement'])->name('iwrs.replacements.store');
      Route::post('/replacements/cancel', [DashboardController::class, 'cancelReplacement'])->name('iwrs.replacements.cancel');
    });

    Route::post('/unblinding', [DashboardController::class, 'storeUnblinding'])
      ->middleware('iwrs.permission:unblinding.view')
      ->name('iwrs.unblinding.store');

    /* IWRS MODULE ROUTES */
    Route::middleware('iwrs.permission:randomization.view')->group(function () {
      Route::get('/randomization', [StudySetupModuleController::class, 'randomization'])->name('iwrs.modules.randomization');
      Route::get('/randomization-design', [StudySetupModuleController::class, 'randomizationDesign'])->name('iwrs.modules.randomization-design');
    });

    Route::middleware('iwrs.permission:study_setup.view')->group(function () {
      Route::get('/study-settings', [StudySetupModuleController::class, 'studySettings'])->name('iwrs.modules.study-settings');
      Route::get('/schemes', [StudySetupModuleController::class, 'schemes'])->name('iwrs.modules.schemes');
      Route::get('/strata-blocks', [StudySetupModuleController::class, 'strataBlocks'])->name('iwrs.modules.strata-blocks');
      Route::get('/treatment-arms', [StudySetupModuleController::class, 'treatmentArms'])->name('iwrs.modules.treatment-arms');
    });

    Route::prefix('/drug-supply')->middleware('iwrs.permission:supply.view')->group(function () {
      Route::get('', [SupplyModuleController::class, 'drugSupply'])->name('iwrs.modules.drug-supply');
      Route::redirect('/kits-inventory', '/' . admin_prefix() . '/drug-supply/kits')->name('iwrs.modules.drug-supply.kits-inventory');
      Route::get('/kits', [SupplyModuleController::class, 'kits'])->name('iwrs.modules.drug-supply.kits');
      Route::get('/inventory', [SupplyModuleController::class, 'inventory'])->name('iwrs.modules.drug-supply.inventory');
      Route::get('/dispensing', [SupplyModuleController::class, 'dispensing'])->name('iwrs.modules.drug-supply.dispensing');
      Route::get('/returns-replacements', [SupplyModuleController::class, 'returnsReplacements'])->name('iwrs.modules.drug-supply.returns');
      Route::get('/reconciliation', [SupplyModuleController::class, 'reconciliation'])->name('iwrs.modules.drug-supply.reconciliation');
    });

    Route::prefix('/shipments')->middleware('iwrs.permission:shipments.view')->group(function () {
      Route::get('', [ShipmentModuleController::class, 'index'])->name('iwrs.modules.shipments');
      Route::get('/lifecycle', [ShipmentModuleController::class, 'lifecycle'])->name('iwrs.modules.shipments.lifecycle');
      Route::get('/resupply', [ShipmentModuleController::class, 'resupply'])->name('iwrs.modules.shipments.resupply');
      Route::get('/threshold-watch', [ShipmentModuleController::class, 'thresholdWatch'])->name('iwrs.modules.shipments.threshold-watch');
    });

    Route::get('/unblinding', [OversightModuleController::class, 'unblinding'])
      ->middleware('iwrs.permission:unblinding.view')
      ->name('iwrs.modules.unblinding');

    Route::get('/audit-trail', [OversightModuleController::class, 'audit'])
      ->middleware('iwrs.permission:audit.view')
      ->name('iwrs.modules.audit');

    Route::prefix('/notifications')->middleware('iwrs.permission:notifications.view')->group(function () {
      Route::get('', [OversightModuleController::class, 'notifications'])->name('iwrs.modules.notifications');
      Route::get('/outbox', [OversightModuleController::class, 'notificationOutbox'])->name('iwrs.modules.notifications.outbox');
      Route::get('/alerts', [OversightModuleController::class, 'notificationAlerts'])->name('iwrs.modules.notifications.alerts');
    });

    Route::get('/api-logs', [OversightModuleController::class, 'apiLogs'])
      ->middleware('iwrs.permission:api_logs.view')
      ->name('iwrs.modules.api-logs');

    Route::middleware('role:super-admin')->group(function () {
      Route::prefix('/developer-tools')->group(function () {
        Route::get('', [DeveloperToolsController::class, 'index'])->name('iwrs.developer-tools');
        Route::post('/sample-data', [DeveloperToolsController::class, 'createSampleData'])->name('iwrs.sample-data');
      });

      Route::prefix('/settings/sponsor-portal')->group(function () {
        Route::get('', [SponsorPortalSettingsController::class, 'edit'])->name('iwrs.settings.sponsor-portal');
        Route::post('', [SponsorPortalSettingsController::class, 'update'])->name('iwrs.settings.sponsor-portal.update');
      });
    });

    Route::prefix('/access')->middleware('iwrs.permission:access_control.manage')->group(function () {
      Route::prefix('/users')->group(function () {
        Route::get('', [AccessControlController::class, 'users'])->name('iwrs.access.users');
        Route::get('/{user}/edit', [AccessControlController::class, 'editUser'])->name('iwrs.access.users.edit');
        Route::post('/{user}', [AccessControlController::class, 'updateUser'])->name('iwrs.access.users.update');
        Route::post('/{user}/reset', [AccessControlController::class, 'resetUser'])->name('iwrs.access.users.reset');
      });

      Route::prefix('/roles')->group(function () {
        Route::get('', [AccessControlController::class, 'roles'])->name('iwrs.access.roles');
        Route::get('/{role}', [AccessControlController::class, 'editRole'])->name('iwrs.access.roles.edit');
        Route::post('/{role}', [AccessControlController::class, 'updateRole'])->name('iwrs.access.roles.update');
        Route::post('/{role}/reset', [AccessControlController::class, 'resetRole'])->name('iwrs.access.roles.reset');
      });
    });
  });
});

/* SPONSOR ROUTES */
Route::middleware([AdminLoggedIn::class, 'part11.signature', 'role:super-admin,sponsor'])->prefix('sponsor')->group(function () {
  Route::get('/', [SponsorDashboardController::class, 'index']);
  Route::get('/dashboard', [SponsorDashboardController::class, 'studies'])->name('sponsor.dashboard');

  Route::prefix('/studies/{study}')->group(function () {
    Route::get('', [SponsorDashboardController::class, 'dashboard'])->name('sponsor.studies.show');
    Route::get('/activity', [SponsorDashboardController::class, 'dashboardActivity'])->name('sponsor.studies.activity');
    Route::get('/supply', [SponsorDashboardController::class, 'dashboardSupply'])->name('sponsor.studies.supply');
    Route::get('/oversight', [SponsorDashboardController::class, 'dashboardOversight'])->name('sponsor.studies.oversight');
    Route::get('/visit-schedule', [SponsorDashboardController::class, 'visitSchedule'])->name('sponsor.visit-schedule');
    Route::get('/audit-trail', [SponsorDashboardController::class, 'audit'])->name('sponsor.audit');
    Route::get('/dcf', [SponsorDashboardController::class, 'dcf'])->name('sponsor.dcf');
    Route::get('/help', [SponsorDashboardController::class, 'help'])->name('sponsor.help');

    Route::prefix('/reports')->group(function () {
      Route::get('', [SponsorDashboardController::class, 'reportsIndex'])->name('sponsor.reports');
      Route::post('/{report}/favorite', [SponsorDashboardController::class, 'toggleFavoriteReport'])->name('sponsor.report.favorite');
      Route::get('/{report}/download', [SponsorDashboardController::class, 'downloadReport'])->name('sponsor.report.download');
      Route::get('/{report}', [SponsorDashboardController::class, 'report'])->name('sponsor.report');
    });
  });

  Route::prefix('/profile')->group(function () {
    Route::get('', [SponsorDashboardController::class, 'profile'])->name('sponsor.profile');
    Route::post('/update-details', [SponsorDashboardController::class, 'updateProfileDetails'])->name('sponsor.profile.update-details');
    Route::post('/update-password', [SponsorDashboardController::class, 'updatePassword'])->name('sponsor.profile.update-password');
  });
});
