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
    Route::get('/dashboard/activity', [DashboardController::class, 'activity'])->middleware('iwrs.permission:dashboard.view')->name('iwrs.dashboard.activity');
    Route::get('/dashboard/supply', [DashboardController::class, 'supply'])->middleware('iwrs.permission:dashboard.view')->name('iwrs.dashboard.supply');
    Route::get('/dashboard/oversight', [DashboardController::class, 'oversight'])->middleware('iwrs.permission:dashboard.view')->name('iwrs.dashboard.oversight');
    Route::get('/profile', [ProfileController::class, 'show'])->middleware('iwrs.permission:profile.manage')->name('iwrs.profile');
    Route::post('/profile/update-details', [ProfileController::class, 'updateDetails'])->middleware('iwrs.permission:profile.manage')->name('iwrs.profile.update-details');
    Route::post('/profile/update-password', [ProfileController::class, 'updatePassword'])->middleware('iwrs.permission:profile.manage')->name('iwrs.profile.update-password');
    Route::post('/arms', [DashboardController::class, 'storeArm'])->middleware('iwrs.permission:study_setup.manage')->name('iwrs.arms.store');
    Route::post('/arms/deactivate', [DashboardController::class, 'deactivateArm'])->middleware('iwrs.permission:study_setup.manage')->name('iwrs.arms.deactivate');
    Route::post('/arms/delete', [DashboardController::class, 'deleteArm'])->middleware('iwrs.permission:study_setup.manage')->name('iwrs.arms.delete');
    Route::post('/schemes/deactivate', [DashboardController::class, 'deactivateScheme'])->middleware('iwrs.permission:study_setup.manage')->name('iwrs.schemes.deactivate');
    Route::post('/study-settings', [StudySetupModuleController::class, 'storeStudySetting'])->middleware('iwrs.permission:study_setup.manage')->name('iwrs.study-settings.store');
    Route::post('/schemes', [StudySetupModuleController::class, 'storeScheme'])->middleware('iwrs.permission:study_setup.manage')->name('iwrs.schemes.store');
    Route::post('/randomization/reset-candidate', [StudySetupModuleController::class, 'resetRandomizationCandidate'])->middleware('iwrs.permission:study_setup.manage')->name('iwrs.randomization.reset-candidate');
    Route::post('/strata', [StudySetupModuleController::class, 'storeStratum'])->middleware('iwrs.permission:study_setup.manage')->name('iwrs.strata.store');
    Route::post('/strata/deactivate', [StudySetupModuleController::class, 'deactivateStratum'])->middleware('iwrs.permission:study_setup.manage')->name('iwrs.strata.deactivate');
    Route::post('/blocks', [StudySetupModuleController::class, 'storeBlock'])->middleware('iwrs.permission:study_setup.manage')->name('iwrs.blocks.store');
    Route::post('/blocks/delete', [StudySetupModuleController::class, 'deleteBlock'])->middleware('iwrs.permission:study_setup.manage')->name('iwrs.blocks.delete');
    Route::post('/list-entries', [StudySetupModuleController::class, 'storeListEntry'])->middleware('iwrs.permission:study_setup.manage')->name('iwrs.list-entries.store');
    Route::post('/list-entries/delete', [StudySetupModuleController::class, 'deleteListEntry'])->middleware('iwrs.permission:study_setup.manage')->name('iwrs.list-entries.delete');
    Route::post('/kits', [DashboardController::class, 'storeKit'])->middleware('iwrs.permission:supply.manage')->name('iwrs.kits.store');
    Route::post('/kits/delete', [DashboardController::class, 'deleteKit'])->middleware('iwrs.permission:supply.manage')->name('iwrs.kits.delete');
    Route::post('/inventory/action', [DashboardController::class, 'updateInventory'])->middleware('iwrs.permission:supply.manage')->name('iwrs.inventory.update');
    Route::post('/randomize', [DashboardController::class, 'randomize'])->middleware('iwrs.permission:randomization.execute')->name('iwrs.randomize');
    Route::post('/dispense', [DashboardController::class, 'dispense'])->middleware('iwrs.permission:supply.dispense')->name('iwrs.dispense');
    Route::post('/shipments', [DashboardController::class, 'storeShipment'])->middleware('iwrs.permission:shipments.edit')->name('iwrs.shipments.store');
    Route::post('/shipments/dispatch', [DashboardController::class, 'dispatchDraftShipment'])->middleware('iwrs.permission:shipments.edit')->name('iwrs.shipments.dispatch');
    Route::post('/shipments/delete', [DashboardController::class, 'deleteShipment'])->middleware('iwrs.permission:shipments.edit')->name('iwrs.shipments.delete');
    Route::post('/shipments/receive', [DashboardController::class, 'receiveShipment'])->middleware('iwrs.permission:shipments.edit')->name('iwrs.shipments.receive');
    Route::post('/shipments/acknowledge', [DashboardController::class, 'acknowledgeShipment'])->middleware('iwrs.permission:shipments.edit')->name('iwrs.shipments.acknowledge');
    Route::post('/resupply-requests', [DashboardController::class, 'storeResupplyRequest'])->middleware('iwrs.permission:shipments.edit')->name('iwrs.resupply.store');
    Route::post('/resupply-requests/approve', [DashboardController::class, 'approveResupplyRequest'])->middleware('iwrs.permission:shipments.edit')->name('iwrs.resupply.approve');
    Route::post('/resupply-requests/delete', [DashboardController::class, 'deleteResupplyRequest'])->middleware('iwrs.permission:shipments.edit')->name('iwrs.resupply.delete');
    Route::post('/resupply-requests/fulfill', [DashboardController::class, 'fulfillResupplyRequest'])->middleware('iwrs.permission:shipments.edit')->name('iwrs.resupply.fulfill');
    Route::post('/resupply-requests/generate-threshold', [DashboardController::class, 'generateThresholdResupply'])->middleware('iwrs.permission:shipments.edit')->name('iwrs.resupply.generate-threshold');
    Route::post('/notifications/process', [DashboardController::class, 'processNotifications'])->middleware('iwrs.permission:notifications.view')->name('iwrs.notifications.process');
    Route::post('/notifications/retry', [DashboardController::class, 'retryNotification'])->middleware('iwrs.permission:notifications.view')->name('iwrs.notifications.retry');
    Route::post('/returns', [DashboardController::class, 'storeReturn'])->middleware('iwrs.permission:subject-services.edit')->name('iwrs.returns.store');
    Route::post('/replacements', [DashboardController::class, 'storeReplacement'])->middleware('iwrs.permission:subject-services.edit')->name('iwrs.replacements.store');
    Route::post('/replacements/cancel', [DashboardController::class, 'cancelReplacement'])->middleware('iwrs.permission:subject-services.edit')->name('iwrs.replacements.cancel');
    Route::post('/unblinding', [DashboardController::class, 'storeUnblinding'])->middleware('iwrs.permission:unblinding.view')->name('iwrs.unblinding.store');

    Route::get('/randomization', [StudySetupModuleController::class, 'randomization'])->middleware('iwrs.permission:randomization.view')->name('iwrs.modules.randomization');

    Route::get('/randomization-design', [StudySetupModuleController::class, 'randomizationDesign'])->middleware('iwrs.permission:randomization.view')->name('iwrs.modules.randomization-design');
    Route::get('/study-settings', [StudySetupModuleController::class, 'studySettings'])->middleware('iwrs.permission:study_setup.view')->name('iwrs.modules.study-settings');
    Route::get('/schemes', [StudySetupModuleController::class, 'schemes'])->middleware('iwrs.permission:study_setup.view')->name('iwrs.modules.schemes');

    Route::get('/strata-blocks', [StudySetupModuleController::class, 'strataBlocks'])->middleware('iwrs.permission:study_setup.view')->name('iwrs.modules.strata-blocks');
    Route::get('/treatment-arms', [StudySetupModuleController::class, 'treatmentArms'])->middleware('iwrs.permission:study_setup.view')->name('iwrs.modules.treatment-arms');
    Route::get('/drug-supply', [SupplyModuleController::class, 'drugSupply'])->middleware('iwrs.permission:supply.view')->name('iwrs.modules.drug-supply');
    Route::get('/drug-supply/kits-inventory', [SupplyModuleController::class, 'kitsInventory'])->middleware('iwrs.permission:supply.view')->name('iwrs.modules.drug-supply.kits-inventory');
    Route::get('/drug-supply/dispensing', [SupplyModuleController::class, 'dispensing'])->middleware('iwrs.permission:supply.view')->name('iwrs.modules.drug-supply.dispensing');
    Route::get('/drug-supply/returns-replacements', [SupplyModuleController::class, 'returnsReplacements'])->middleware('iwrs.permission:supply.view')->name('iwrs.modules.drug-supply.returns');
    Route::get('/drug-supply/reconciliation', [SupplyModuleController::class, 'reconciliation'])->middleware('iwrs.permission:supply.view')->name('iwrs.modules.drug-supply.reconciliation');
    Route::get('/shipments', [ShipmentModuleController::class, 'index'])->middleware('iwrs.permission:shipments.view')->name('iwrs.modules.shipments');
    Route::get('/shipments/lifecycle', [ShipmentModuleController::class, 'lifecycle'])->middleware('iwrs.permission:shipments.view')->name('iwrs.modules.shipments.lifecycle');
    Route::get('/shipments/resupply', [ShipmentModuleController::class, 'resupply'])->middleware('iwrs.permission:shipments.view')->name('iwrs.modules.shipments.resupply');
    Route::get('/shipments/threshold-watch', [ShipmentModuleController::class, 'thresholdWatch'])->middleware('iwrs.permission:shipments.view')->name('iwrs.modules.shipments.threshold-watch');
    Route::get('/unblinding', [OversightModuleController::class, 'unblinding'])->middleware('iwrs.permission:unblinding.view')->name('iwrs.modules.unblinding');
    Route::get('/audit-trail', [OversightModuleController::class, 'audit'])->middleware('iwrs.permission:audit.view')->name('iwrs.modules.audit');
    Route::get('/notifications', [OversightModuleController::class, 'notifications'])->middleware('iwrs.permission:notifications.view')->name('iwrs.modules.notifications');
    Route::get('/notifications/outbox', [OversightModuleController::class, 'notificationOutbox'])->middleware('iwrs.permission:notifications.view')->name('iwrs.modules.notifications.outbox');
    Route::get('/notifications/alerts', [OversightModuleController::class, 'notificationAlerts'])->middleware('iwrs.permission:notifications.view')->name('iwrs.modules.notifications.alerts');
    Route::get('/api-logs', [OversightModuleController::class, 'apiLogs'])->middleware('iwrs.permission:api_logs.view')->name('iwrs.modules.api-logs');
    Route::get('/developer-tools', [DeveloperToolsController::class, 'index'])->middleware('role:super-admin')->name('iwrs.developer-tools');
    Route::post('/developer-tools/sample-data', [DeveloperToolsController::class, 'createSampleData'])->middleware('role:super-admin')->name('iwrs.sample-data');

    Route::get('/access/users', [AccessControlController::class, 'users'])->middleware('iwrs.permission:access_control.manage')->name('iwrs.access.users');
    Route::get('/access/users/{user}/edit', [AccessControlController::class, 'editUser'])->middleware('iwrs.permission:access_control.manage')->name('iwrs.access.users.edit');
    Route::post('/access/users/{user}', [AccessControlController::class, 'updateUser'])->middleware('iwrs.permission:access_control.manage')->name('iwrs.access.users.update');
    Route::post('/access/users/{user}/reset', [AccessControlController::class, 'resetUser'])->middleware('iwrs.permission:access_control.manage')->name('iwrs.access.users.reset');
    Route::get('/access/roles', [AccessControlController::class, 'roles'])->middleware('iwrs.permission:access_control.manage')->name('iwrs.access.roles');
    Route::get('/access/roles/{role}', [AccessControlController::class, 'editRole'])->middleware('iwrs.permission:access_control.manage')->name('iwrs.access.roles.edit');
    Route::post('/access/roles/{role}', [AccessControlController::class, 'updateRole'])->middleware('iwrs.permission:access_control.manage')->name('iwrs.access.roles.update');
    Route::post('/access/roles/{role}/reset', [AccessControlController::class, 'resetRole'])->middleware('iwrs.permission:access_control.manage')->name('iwrs.access.roles.reset');
    Route::get('/settings/sponsor-portal', [SponsorPortalSettingsController::class, 'edit'])->middleware('role:super-admin')->name('iwrs.settings.sponsor-portal');
    Route::post('/settings/sponsor-portal', [SponsorPortalSettingsController::class, 'update'])->middleware('role:super-admin')->name('iwrs.settings.sponsor-portal.update');
  });
});

Route::middleware([AdminLoggedIn::class, 'role:super-admin,sponsor'])->prefix('sponsor')->group(function () {
  Route::get('/', [SponsorDashboardController::class, 'index']);
  Route::get('/dashboard', [SponsorDashboardController::class, 'studies'])->name('sponsor.dashboard');
  Route::get('/studies/{study}', [SponsorDashboardController::class, 'dashboard'])->name('sponsor.studies.show');
  Route::get('/studies/{study}/activity', [SponsorDashboardController::class, 'dashboardActivity'])->name('sponsor.studies.activity');
  Route::get('/studies/{study}/supply', [SponsorDashboardController::class, 'dashboardSupply'])->name('sponsor.studies.supply');
  Route::get('/studies/{study}/oversight', [SponsorDashboardController::class, 'dashboardOversight'])->name('sponsor.studies.oversight');
  Route::get('/studies/{study}/reports', [SponsorDashboardController::class, 'reportsIndex'])->name('sponsor.reports');
  Route::get('/studies/{study}/visit-schedule', [SponsorDashboardController::class, 'visitSchedule'])->name('sponsor.visit-schedule');
  Route::get('/studies/{study}/audit-trail', [SponsorDashboardController::class, 'audit'])->name('sponsor.audit');
  Route::get('/studies/{study}/dcf', [SponsorDashboardController::class, 'dcf'])->name('sponsor.dcf');
  Route::get('/studies/{study}/help', [SponsorDashboardController::class, 'help'])->name('sponsor.help');
  Route::post('/studies/{study}/reports/{report}/favorite', [SponsorDashboardController::class, 'toggleFavoriteReport'])->name('sponsor.report.favorite');
  Route::get('/studies/{study}/reports/{report}/download', [SponsorDashboardController::class, 'downloadReport'])->name('sponsor.report.download');
  Route::get('/studies/{study}/reports/{report}', [SponsorDashboardController::class, 'report'])->name('sponsor.report');
  Route::get('/profile', [SponsorDashboardController::class, 'profile'])->name('sponsor.profile');
  Route::post('/profile/update-details', [SponsorDashboardController::class, 'updateProfileDetails'])->name('sponsor.profile.update-details');
  Route::post('/profile/update-password', [SponsorDashboardController::class, 'updatePassword'])->name('sponsor.profile.update-password');
});
