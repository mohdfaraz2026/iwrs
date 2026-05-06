<?php

namespace App\Http\Controllers\Iwrs;

use App\Http\Controllers\Controller;
use App\Services\Iwrs\PageData\ShipmentPageDataService;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ShipmentModuleController extends Controller
{
  public function index(ShipmentPageDataService $pageData): View
  {
    return view('iwrs.shipments.overview', $pageData->overview(Auth::user()));
  }

  public function lifecycle(ShipmentPageDataService $pageData): View
  {
    return view('iwrs.shipments.lifecycle', $pageData->lifecycle(Auth::user()));
  }

  public function resupply(ShipmentPageDataService $pageData): View
  {
    return view('iwrs.shipments.resupply', $pageData->resupply(Auth::user()));
  }

  public function thresholdWatch(ShipmentPageDataService $pageData): View
  {
    return view('iwrs.shipments.threshold-watch', $pageData->thresholdWatch(Auth::user()));
  }
}
