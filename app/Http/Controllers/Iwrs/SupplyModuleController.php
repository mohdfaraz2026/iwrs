<?php

namespace App\Http\Controllers\Iwrs;

use App\Http\Controllers\Controller;
use App\Services\Iwrs\PageData\SupplyPageDataService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class SupplyModuleController extends Controller
{
  public function drugSupply(SupplyPageDataService $pageData): View
  {
    return view('iwrs.supply.overview', $pageData->overview(Auth::user()));
  }

  public function kits(Request $request, SupplyPageDataService $pageData): View
  {
    return view('iwrs.supply.kits', $pageData->kits(Auth::user(), $request->integer('edit') ?: null));
  }

  public function inventory(SupplyPageDataService $pageData): View
  {
    return view('iwrs.supply.inventory', $pageData->inventory(Auth::user()));
  }

  public function dispensing(SupplyPageDataService $pageData): View
  {
    return view('iwrs.supply.dispensing', $pageData->dispensing(Auth::user()));
  }

  public function returnsReplacements(SupplyPageDataService $pageData): View
  {
    return view('iwrs.supply.returns-replacements', $pageData->returnsReplacements(Auth::user()));
  }

  public function reconciliation(SupplyPageDataService $pageData): View
  {
    return view('iwrs.supply.reconciliation', $pageData->reconciliation(Auth::user()));
  }
}
