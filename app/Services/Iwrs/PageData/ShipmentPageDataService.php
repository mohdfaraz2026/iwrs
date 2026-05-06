<?php

namespace App\Services\Iwrs\PageData;

use App\Models\ResupplyRequest;
use App\Models\User;

class ShipmentPageDataService extends BaseModulePageDataService
{
    public function overview(User $user): array
    {
        $data = $this->shipmentFormData($user);
        $data['overviewCards'] = [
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

        return [
            'title' => 'Shipments & Resupply',
            'description' => 'Shipment handling is now separated into focused submodules for lifecycle, resupply, and stock monitoring.',
            'subnav' => $this->shipmentSubnav('overview'),
            ...$data,
        ];
    }

    public function lifecycle(User $user): array
    {
        return [
            'title' => 'Shipment Lifecycle',
            'description' => 'Handle shipment creation, receiving, acknowledgment, and draft dispatch in a cleaner two-lane workflow.',
            'subnav' => $this->shipmentSubnav('lifecycle'),
            ...$this->shipmentFormData($user),
        ];
    }

    public function resupply(User $user): array
    {
        return [
            'title' => 'Resupply Management',
            'description' => 'Keep request submission, approval, and fulfillment together in a cleaner two-lane planning workflow.',
            'subnav' => $this->shipmentSubnav('resupply'),
            ...$this->shipmentFormData($user),
        ];
    }

    public function thresholdWatch(User $user): array
    {
        return [
            'title' => 'Threshold Watch',
            'description' => 'Monitor low-stock sites and auto-generated replenishment triggers without the rest of the shipment forms on the same page.',
            'subnav' => $this->shipmentSubnav('threshold-watch'),
            'sections' => [
                $this->section('Open Threshold Requests', $this->scopeIwrsQueryForUser($user, ResupplyRequest::query()->where('trigger_type', 'threshold')->whereIn('status', ['pending', 'submitted', 'approved']), 'study_id', 'site_id')->latest(), ['study_id', 'site_id', 'request_number', 'requested_quantity', 'approved_quantity', 'status']),
            ],
            ...$this->shipmentFormData($user),
        ];
    }
}
