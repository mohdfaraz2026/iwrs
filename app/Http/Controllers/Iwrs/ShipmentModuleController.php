<?php

namespace App\Http\Controllers\Iwrs;

use App\Models\ResupplyRequest;
use App\Models\Shipment;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ShipmentModuleController extends AbstractModuleController
{
  public function index(): View
  {
    $formData = $this->shipmentFormData();
    $formData['overviewCards'] = [
      [
        'title' => 'Shipment Lifecycle',
        'description' => 'Create, receive, and acknowledge shipments in one operational lane.',
        'url' => route('iwrs.modules.shipments.lifecycle'),
        'icon' => 'mdi mdi-truck-delivery-outline',
      ],
      [
        'title' => 'Resupply Management',
        'description' => 'Create, approve, and fulfill resupply requests without mixing them into shipment receipt tasks.',
        'url' => route('iwrs.modules.shipments.resupply'),
        'icon' => 'mdi mdi-clipboard-list-outline',
      ],
      [
        'title' => 'Threshold Watch',
        'description' => 'Watch low-stock sites and generate threshold-based requests from a dedicated screen.',
        'url' => route('iwrs.modules.shipments.threshold-watch'),
        'icon' => 'mdi mdi-alert-outline',
      ],
    ];

    return $this->page('Shipments & Resupply', 'Shipment handling is now separated into focused submodules for lifecycle, resupply, and stock monitoring.', [], 'iwrs.modules.partials.shipments-overview', $formData, $this->shipmentSubnav('overview'));
  }

  public function lifecycle(): View
  {
    return $this->page('Shipment Lifecycle', 'Handle shipment creation, receiving, acknowledgment, and draft dispatch in a cleaner two-lane workflow.', [], 'iwrs.modules.partials.shipment-lifecycle-forms', $this->shipmentFormData(), $this->shipmentSubnav('lifecycle'));
  }

  public function resupply(): View
  {
    return $this->page('Resupply Management', 'Keep request submission, approval, and fulfillment together in a cleaner two-lane planning workflow.', [], 'iwrs.modules.partials.shipment-resupply-forms', $this->shipmentFormData(), $this->shipmentSubnav('resupply'));
  }

  public function thresholdWatch(): View
  {
    $user = Auth::user();

    return $this->page('Threshold Watch', 'Monitor low-stock sites and auto-generated replenishment triggers without the rest of the shipment forms on the same page.', [
      $this->section('Open Threshold Requests', $this->scopeIwrsQueryForUser($user, ResupplyRequest::query()->where('trigger_type', 'threshold')->whereIn('status', ['pending', 'submitted', 'approved']), 'study_id', 'site_id')->latest(), ['study_id', 'site_id', 'request_number', 'requested_quantity', 'approved_quantity', 'status']),
    ], 'iwrs.modules.partials.shipment-threshold-watch', $this->shipmentFormData(), $this->shipmentSubnav('threshold-watch'));
  }
}
