<?php

namespace App\Http\Controllers\Iwrs;

use App\Http\Controllers\Controller;
use App\Services\Iwrs\PageData\OversightPageDataService;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class OversightModuleController extends Controller
{
  public function unblinding(OversightPageDataService $pageData): View
  {
    return view('iwrs.oversight.unblinding', $pageData->unblinding(Auth::user()));
  }

  public function audit(OversightPageDataService $pageData): View
  {
    return view('iwrs.oversight.audit', $pageData->audit(Auth::user()));
  }

  public function notifications(OversightPageDataService $pageData): View
  {
    return view('iwrs.oversight.notifications-overview', $pageData->notificationsOverview(Auth::user()));
  }

  public function notificationOutbox(OversightPageDataService $pageData): View
  {
    return view('iwrs.oversight.notification-outbox', $pageData->notificationOutbox(Auth::user()));
  }

  public function notificationAlerts(OversightPageDataService $pageData): View
  {
    return view('iwrs.oversight.notification-alerts', $pageData->notificationAlerts(Auth::user()));
  }

  public function apiLogs(OversightPageDataService $pageData): View
  {
    return view('iwrs.oversight.api-logs', $pageData->apiLogs(Auth::user()));
  }
}
