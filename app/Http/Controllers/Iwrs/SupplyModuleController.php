<?php

namespace App\Http\Controllers\Iwrs;

use App\Models\DrugKit;
use App\Models\KitAssignment;
use App\Models\KitInventory;
use App\Models\KitReturn;
use App\Models\Randomization;
use App\Models\ReplacementKitRequest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class SupplyModuleController extends AbstractModuleController
{
  public function drugSupply(): View
  {
    $formData = $this->supplyFormData();
    $formData['overviewCards'] = [
      [
        'title' => 'Kits & Inventory',
        'description' => 'Register kits, place them at the right site or depot, and update inventory status changes.',
        'url' => route('iwrs.modules.drug-supply.kits-inventory'),
        'icon' => 'mdi mdi-pill',
      ],
      [
        'title' => 'Dispensing',
        'description' => 'Dispense available kits against randomizations and review active assignments.',
        'url' => route('iwrs.modules.drug-supply.dispensing'),
        'icon' => 'mdi mdi-package-variant-closed',
      ],
      [
        'title' => 'Returns & Replacements',
        'description' => 'Record kit returns and manage replacement requests from one focused page.',
        'url' => route('iwrs.modules.drug-supply.returns'),
        'icon' => 'mdi mdi-refresh-circle',
      ],
      [
        'title' => 'Reconciliation',
        'description' => 'Review accountability mismatches across kit, inventory, assignment, shipment, and return records.',
        'url' => route('iwrs.modules.drug-supply.reconciliation'),
        'icon' => 'mdi mdi-clipboard-check-multiple-outline',
      ],
    ];

    return view('iwrs.supply.overview', [
      'title' => 'Drug Supply',
      'description' => 'Supply workflow is now split into smaller submodules so teams can work on kits, dispensing, returns, and reconciliation separately.',
      'subnav' => $this->supplySubnav('overview'),
      ...$formData,
    ]);
  }

  public function kitsInventory(): View
  {
    $user = Auth::user();

    $sections = [
      $this->section('Drug Kits', $this->scopeIwrsQueryForUser($user, DrugKit::query(), 'study_id', null)->latest(), ['study_id', 'kit_number', 'kit_type', 'blinded_label', 'status', 'expires_at']),
      $this->section('Inventory', $this->scopeIwrsQueryForUser($user, KitInventory::query(), 'study_id', 'site_id')->latest(), ['study_id', 'site_id', 'drug_kit_id', 'location_type', 'location_name', 'status']),
    ];

    return view('iwrs.supply.kits-inventory', [
      'title' => 'Kits & Inventory',
      'description' => 'Maintain drug kit master data and handle inventory state changes without mixing in dispensing or return steps.',
      'subnav' => $this->supplySubnav('kits-inventory'),
      'sections' => $sections,
      ...$this->supplyFormData(),
    ]);
  }

  public function dispensing(): View
  {
    $user = Auth::user();

    $sections = [
      $this->section('Assignments', $this->scopeIwrsQueryForUser($user, KitAssignment::query(), 'study_id', 'site_id')->latest(), ['study_id', 'site_id', 'subject_id', 'visit_id', 'assignment_number', 'status', 'assigned_at']),
      $this->section('Randomizations Pending Kit', $this->scopeIwrsQueryForUser($user, Randomization::query()->whereNull('kit_id'), 'edc_study_id', 'edc_site_id')->latest(), ['edc_study_id', 'edc_site_id', 'edc_subject_id', 'randomization_number', 'randomization_arm_id', 'randomized_at']),
    ];

    return view('iwrs.supply.dispensing', [
      'title' => 'Dispensing',
      'description' => 'Use this page for subject-facing kit dispensation and active assignment review.',
      'subnav' => $this->supplySubnav('dispensing'),
      'sections' => $sections,
      ...$this->supplyFormData(),
    ]);
  }

  public function returnsReplacements(): View
  {
    $user = Auth::user();

    $sections = [
      $this->section('Returns', KitReturn::query()->whereHas('assignment', fn(Builder $query) => $this->scopeIwrsQueryForUser($user, $query, 'study_id', 'site_id'))->latest(), ['kit_assignment_id', 'drug_kit_id', 'return_number', 'condition', 'returned_at']),
      $this->section('Replacement Requests', ReplacementKitRequest::query()->whereHas('assignment', fn(Builder $query) => $this->scopeIwrsQueryForUser($user, $query, 'study_id', 'site_id'))->latest(), ['kit_assignment_id', 'replacement_drug_kit_id', 'status', 'reason']),
    ];

    return view('iwrs.supply.returns-replacements', [
      'title' => 'Returns & Replacements',
      'description' => 'Keep return recording and replacement requests together so accountability follow-up is easier to read.',
      'subnav' => $this->supplySubnav('returns'),
      'sections' => $sections,
      ...$this->supplyFormData(),
    ]);
  }

  public function reconciliation(): View
  {
    return view('iwrs.supply.reconciliation', [
      'title' => 'Reconciliation',
      'description' => 'Review cross-table accountability checks without the operational forms crowding the same screen.',
      'subnav' => $this->supplySubnav('reconciliation'),
      ...$this->supplyFormData(),
    ]);
  }
}
