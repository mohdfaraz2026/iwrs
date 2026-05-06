<?php

namespace App\Services\Iwrs\Workflow;

use App\Models\DrugKit;
use App\Models\Edc\EdcSite;
use App\Models\KitInventory;
use App\Models\ResupplyRequest;
use App\Models\Shipment;
use App\Models\ShipmentItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ShipmentWorkflowService extends BaseWorkflowService
{
    public function storeShipment(User $user, array $data, string $ipAddress, ?string $userAgent): void
    {
        $this->accessibleStudiesQuery($user)->findOrFail($data['study_id']);
        $site = $this->accessibleSitesQuery($user)
            ->where('study_id', $data['study_id'])
            ->findOrFail($data['site_id']);

        $kits = $this->scopedDrugKitsForUser($user)
            ->with('inventory')
            ->where('study_id', $data['study_id'])
            ->whereIn('id', $data['drug_kit_ids'])
            ->get();

        $this->ensure(
            $kits->count() === count($data['drug_kit_ids']),
            'drug_kit_ids',
            'One or more selected kits are not accessible.'
        );

        foreach ($kits as $kit) {
            $this->ensure(
                $kit->status === 'available',
                'drug_kit_ids',
                "Kit {$kit->kit_number} is not available for shipment."
            );
        }

        DB::transaction(function () use ($data, $site, $kits, $user, $ipAddress, $userAgent): void {
            $shipNow = $data['shipment_mode'] === 'ship_now';
            $shipment = Shipment::query()->create([
                'study_id' => $data['study_id'],
                'site_id' => $site->id,
                'shipment_number' => $this->nextShipmentNumber($data['study_id'], $site->site_code),
                'from_location' => 'Central Depot',
                'to_location' => $site->site_code,
                'carrier' => $data['carrier'] ?: 'Manual Dispatch',
                'tracking_number' => $data['tracking_number'] ?: null,
                'status' => $shipNow ? 'shipped' : 'draft',
                'shipped_at' => $shipNow ? now() : null,
                'created_by_user_id' => $user->id,
            ]);

            foreach ($kits as $kit) {
                ShipmentItem::query()->create([
                    'shipment_id' => $shipment->id,
                    'drug_kit_id' => $kit->id,
                ]);

                if ($shipNow) {
                    $this->moveKitToTransit($kit, $data['study_id'], $site->id, $site->site_code);
                }
            }

            $this->createAuditTrail(
                $shipNow ? 'shipment_created' : 'shipment_draft_created',
                Shipment::class,
                $shipment->id,
                $shipment->study_id,
                $shipment->site_id,
                null,
                $user,
                $ipAddress,
                $userAgent,
                [
                    'new_values' => [
                        'shipment_number' => $shipment->shipment_number,
                        'status' => $shipment->status,
                        'carrier' => $shipment->carrier,
                        'tracking_number' => $shipment->tracking_number,
                        'kit_count' => $kits->count(),
                    ],
                ]
            );
        });
    }

    public function dispatchDraftShipment(User $user, int $shipmentId, string $ipAddress, ?string $userAgent): void
    {
        $shipment = $this->scopeIwrsQueryForUser($user, Shipment::query(), 'study_id', 'site_id')
            ->with(['items.drugKit'])
            ->findOrFail($shipmentId);

        $this->ensure($shipment->status === 'draft', 'shipment_id', 'Only draft shipments can be dispatched.');

        foreach ($shipment->items as $item) {
            $kit = $item->drugKit;

            $this->ensure((bool) $kit, 'shipment_id', 'One or more draft shipment kits are missing.');
            $this->ensure(
                $kit->status === 'available',
                'shipment_id',
                "Kit {$kit->kit_number} is no longer available for dispatch."
            );
        }

        DB::transaction(function () use ($shipment, $user, $ipAddress, $userAgent): void {
            $oldValues = [
                'status' => $shipment->status,
                'shipped_at' => optional($shipment->shipped_at)?->toDateTimeString(),
            ];

            $shipment->update([
                'status' => 'shipped',
                'shipped_at' => now(),
            ]);

            foreach ($shipment->items as $item) {
                if ($item->drugKit) {
                    $this->moveKitToTransit($item->drugKit, $shipment->study_id, $shipment->site_id, $shipment->to_location);
                }
            }

            $this->createAuditTrail(
                'shipment_dispatched_from_draft',
                Shipment::class,
                $shipment->id,
                $shipment->study_id,
                $shipment->site_id,
                null,
                $user,
                $ipAddress,
                $userAgent,
                [
                    'old_values' => $oldValues,
                    'new_values' => [
                        'status' => $shipment->status,
                        'shipped_at' => optional($shipment->shipped_at)?->toDateTimeString(),
                        'kit_count' => $shipment->items->count(),
                    ],
                    'reason' => 'Draft shipment dispatched.',
                ]
            );
        });
    }

    public function receiveShipment(User $user, int $shipmentId, string $ipAddress, ?string $userAgent): void
    {
        $shipment = $this->scopeIwrsQueryForUser($user, Shipment::query(), 'study_id', 'site_id')
            ->with('items')
            ->findOrFail($shipmentId);

        $this->ensure(
            in_array($shipment->status, ['shipped', 'in_transit'], true),
            'shipment_id',
            'This shipment cannot be received in its current state.'
        );

        DB::transaction(function () use ($shipment, $user, $ipAddress, $userAgent): void {
            $oldValues = [
                'status' => $shipment->status,
                'received_at' => optional($shipment->received_at)?->toDateTimeString(),
                'received_by_user_id' => $shipment->received_by_user_id,
            ];

            $shipment->update([
                'status' => 'received',
                'received_at' => now(),
                'received_by_user_id' => $user->id,
            ]);

            foreach ($shipment->items as $item) {
                $item->drugKit?->update(['status' => 'available']);

                KitInventory::query()->updateOrCreate(
                    ['drug_kit_id' => $item->drug_kit_id],
                    [
                        'study_id' => $shipment->study_id,
                        'site_id' => $shipment->site_id,
                        'location_type' => 'site',
                        'location_name' => $shipment->to_location,
                        'status' => 'available',
                        'received_at' => now(),
                    ],
                );
            }

            $this->createAuditTrail(
                'shipment_received',
                Shipment::class,
                $shipment->id,
                $shipment->study_id,
                $shipment->site_id,
                null,
                $user,
                $ipAddress,
                $userAgent,
                [
                    'old_values' => $oldValues,
                    'new_values' => [
                        'status' => $shipment->status,
                        'received_at' => optional($shipment->received_at)?->toDateTimeString(),
                        'received_by_user_id' => $shipment->received_by_user_id,
                    ],
                ]
            );

            $this->queueOperationalNotifications(
                'shipment_received',
                $shipment->study_id,
                $shipment->site_id,
                null,
                'IWRS Shipment Received',
                [
                    'shipment_number' => $shipment->shipment_number,
                    'status' => $shipment->status,
                    'received_at' => optional($shipment->received_at)?->toDateTimeString(),
                ],
                $user
            );
        });
    }

    public function acknowledgeShipment(User $user, int $shipmentId, ?string $notes, string $ipAddress, ?string $userAgent): void
    {
        $shipment = $this->scopeIwrsQueryForUser($user, Shipment::query(), 'study_id', 'site_id')
            ->with('items')
            ->findOrFail($shipmentId);

        $this->ensure($shipment->status === 'received', 'shipment_id', 'Only received shipments can be acknowledged.');

        DB::transaction(function () use ($shipment, $notes, $user, $ipAddress, $userAgent): void {
            $oldValues = [
                'status' => $shipment->status,
                'acknowledged_at' => optional($shipment->acknowledged_at)?->toDateTimeString(),
                'acknowledged_by_user_id' => $shipment->acknowledged_by_user_id,
                'acknowledgment_notes' => $shipment->acknowledgment_notes,
            ];

            $shipment->update([
                'status' => 'acknowledged',
                'acknowledged_at' => now(),
                'acknowledged_by_user_id' => $user->id,
                'acknowledgment_notes' => $notes ?: null,
            ]);

            $this->createAuditTrail(
                'shipment_acknowledged',
                Shipment::class,
                $shipment->id,
                $shipment->study_id,
                $shipment->site_id,
                null,
                $user,
                $ipAddress,
                $userAgent,
                [
                    'old_values' => $oldValues,
                    'new_values' => [
                        'status' => $shipment->status,
                        'acknowledged_at' => optional($shipment->acknowledged_at)?->toDateTimeString(),
                        'acknowledged_by_user_id' => $shipment->acknowledged_by_user_id,
                        'acknowledgment_notes' => $shipment->acknowledgment_notes,
                    ],
                    'reason' => $shipment->acknowledgment_notes,
                ]
            );

            $this->queueOperationalNotifications(
                'shipment_acknowledged',
                $shipment->study_id,
                $shipment->site_id,
                null,
                'IWRS Shipment Acknowledged',
                [
                    'shipment_number' => $shipment->shipment_number,
                    'status' => $shipment->status,
                    'acknowledged_at' => optional($shipment->acknowledged_at)?->toDateTimeString(),
                    'acknowledgment_notes' => $shipment->acknowledgment_notes,
                ],
                $user
            );
        });
    }

    public function deleteShipment(User $user, int $shipmentId, string $ipAddress, ?string $userAgent): void
    {
        $shipment = $this->scopeIwrsQueryForUser($user, Shipment::query(), 'study_id', 'site_id')
            ->with('items')
            ->findOrFail($shipmentId);

        $this->ensure($shipment->status === 'draft', 'shipment_id', 'Only draft shipments can be deleted.');

        DB::transaction(function () use ($shipment, $user, $ipAddress, $userAgent): void {
            $oldValues = [
                'shipment_number' => $shipment->shipment_number,
                'status' => $shipment->status,
                'site_id' => $shipment->site_id,
                'item_count' => $shipment->items->count(),
            ];

            ShipmentItem::query()->where('shipment_id', $shipment->id)->delete();
            $shipmentId = $shipment->id;
            $studyId = $shipment->study_id;
            $siteId = $shipment->site_id;
            $shipment->delete();

            $this->createAuditTrail(
                'shipment_deleted',
                Shipment::class,
                $shipmentId,
                $studyId,
                $siteId,
                null,
                $user,
                $ipAddress,
                $userAgent,
                [
                    'old_values' => $oldValues,
                    'reason' => 'Draft shipment deleted before operational execution.',
                ]
            );
        });
    }

    public function storeResupplyRequest(User $user, array $data, string $ipAddress, ?string $userAgent): void
    {
        $this->accessibleStudiesQuery($user)->findOrFail($data['study_id']);
        $site = $this->accessibleSitesQuery($user)
            ->where('study_id', $data['study_id'])
            ->findOrFail($data['site_id']);

        $resupply = ResupplyRequest::query()->create([
            'study_id' => $data['study_id'],
            'site_id' => $site->id,
            'request_number' => $this->nextResupplyRequestNumber($data['study_id'], $site->site_code),
            'trigger_type' => $data['trigger_type'],
            'requested_quantity' => $data['requested_quantity'],
            'status' => 'pending',
            'reason' => $data['reason'] ?: 'Manual resupply request',
            'requested_by_user_id' => $user->id,
        ]);

        $this->createAuditTrail(
            'resupply_request_created',
            ResupplyRequest::class,
            $resupply->id,
            $resupply->study_id,
            $resupply->site_id,
            null,
            $user,
            $ipAddress,
            $userAgent,
            [
                'new_values' => [
                    'request_number' => $resupply->request_number,
                    'requested_quantity' => $resupply->requested_quantity,
                    'trigger_type' => $resupply->trigger_type,
                    'status' => $resupply->status,
                ],
                'reason' => $resupply->reason,
            ]
        );

        $this->queueOperationalNotifications(
            'resupply_request_created',
            $resupply->study_id,
            $resupply->site_id,
            null,
            'IWRS Resupply Request Created',
            [
                'request_number' => $resupply->request_number,
                'requested_quantity' => $resupply->requested_quantity,
                'trigger_type' => $resupply->trigger_type,
                'status' => $resupply->status,
            ],
            $user
        );
    }

    public function approveResupplyRequest(User $user, int $requestId, int $approvedQuantity, string $ipAddress, ?string $userAgent): void
    {
        $resupply = $this->scopeIwrsQueryForUser($user, ResupplyRequest::query(), 'study_id', 'site_id')
            ->findOrFail($requestId);

        $this->ensure(
            in_array($resupply->status, ['pending', 'submitted'], true),
            'resupply_request_id',
            'Only pending requests can be approved.'
        );

        $oldValues = [
            'status' => $resupply->status,
            'approved_quantity' => $resupply->approved_quantity,
            'approved_by_user_id' => $resupply->approved_by_user_id,
            'approved_at' => optional($resupply->approved_at)?->toDateTimeString(),
        ];

        $resupply->update([
            'approved_quantity' => $approvedQuantity,
            'status' => 'approved',
            'approved_by_user_id' => $user->id,
            'approved_at' => now(),
        ]);

        $this->createAuditTrail(
            'resupply_request_approved',
            ResupplyRequest::class,
            $resupply->id,
            $resupply->study_id,
            $resupply->site_id,
            null,
            $user,
            $ipAddress,
            $userAgent,
            [
                'old_values' => $oldValues,
                'new_values' => [
                    'status' => $resupply->status,
                    'approved_quantity' => $resupply->approved_quantity,
                    'approved_by_user_id' => $resupply->approved_by_user_id,
                    'approved_at' => optional($resupply->approved_at)?->toDateTimeString(),
                ],
                'reason' => $resupply->reason,
            ]
        );

        $this->queueOperationalNotifications(
            'resupply_request_approved',
            $resupply->study_id,
            $resupply->site_id,
            null,
            'IWRS Resupply Request Approved',
            [
                'request_number' => $resupply->request_number,
                'approved_quantity' => $resupply->approved_quantity,
                'status' => $resupply->status,
            ],
            $user
        );
    }

    public function deleteResupplyRequest(User $user, int $requestId, string $ipAddress, ?string $userAgent): void
    {
        $resupply = $this->scopeIwrsQueryForUser($user, ResupplyRequest::query(), 'study_id', 'site_id')
            ->findOrFail($requestId);

        $this->ensure(
            in_array($resupply->status, ['pending', 'submitted'], true),
            'resupply_request_id',
            'Only pending or submitted resupply requests can be deleted.'
        );

        $oldValues = [
            'request_number' => $resupply->request_number,
            'status' => $resupply->status,
            'trigger_type' => $resupply->trigger_type,
            'requested_quantity' => $resupply->requested_quantity,
        ];

        $resupplyId = $resupply->id;
        $studyId = $resupply->study_id;
        $siteId = $resupply->site_id;
        $resupply->delete();

        $this->createAuditTrail(
            'resupply_request_deleted',
            ResupplyRequest::class,
            $resupplyId,
            $studyId,
            $siteId,
            null,
            $user,
            $ipAddress,
            $userAgent,
            [
                'old_values' => $oldValues,
                'reason' => 'Pending resupply request deleted before approval.',
            ]
        );
    }

    public function fulfillResupplyRequest(User $user, array $data, string $ipAddress, ?string $userAgent): void
    {
        $resupply = $this->scopeIwrsQueryForUser($user, ResupplyRequest::query(), 'study_id', 'site_id')
            ->findOrFail($data['resupply_request_id']);

        $this->ensure($resupply->status === 'approved', 'resupply_request_id', 'Only approved requests can be fulfilled.');
        $this->ensure(
            ! $resupply->fulfillment_shipment_id && ! $resupply->fulfilled_at,
            'resupply_request_id',
            'This request has already been fulfilled.'
        );

        $site = $this->accessibleSitesQuery($user)
            ->where('study_id', $resupply->study_id)
            ->findOrFail($resupply->site_id);

        $kits = $this->scopedDrugKitsForUser($user)
            ->with('inventory')
            ->where('study_id', $resupply->study_id)
            ->whereIn('id', $data['drug_kit_ids'])
            ->get();

        $this->ensure(
            $kits->count() === count($data['drug_kit_ids']),
            'drug_kit_ids',
            'One or more selected kits are not accessible for fulfillment.'
        );

        $approvedQuantity = (int) ($resupply->approved_quantity ?: 0);
        $this->ensure($approvedQuantity >= 1, 'resupply_request_id', 'Approved request does not have an approved quantity.');
        $this->ensure(
            $kits->count() <= $approvedQuantity,
            'drug_kit_ids',
            'Selected kits exceed the approved quantity for this request.'
        );

        foreach ($kits as $kit) {
            $this->ensure(
                $kit->status === 'available',
                'drug_kit_ids',
                "Kit {$kit->kit_number} is not available for fulfillment."
            );

            $inventory = $kit->inventory;
            $this->ensure(
                ! ($inventory && $inventory->site_id && (int) $inventory->site_id !== (int) $resupply->site_id && ! in_array($inventory->location_type, ['depot', 'warehouse'], true)),
                'drug_kit_ids',
                "Kit {$kit->kit_number} is already located at another site."
            );
        }

        DB::transaction(function () use ($resupply, $site, $kits, $data, $user, $ipAddress, $userAgent): void {
            $shipment = Shipment::query()->create([
                'study_id' => $resupply->study_id,
                'site_id' => $resupply->site_id,
                'shipment_number' => $this->nextShipmentNumber($resupply->study_id, $site->site_code),
                'from_location' => 'Central Depot',
                'to_location' => $site->site_code,
                'carrier' => $data['carrier'] ?: 'Resupply Dispatch',
                'tracking_number' => $data['tracking_number'] ?: null,
                'status' => 'shipped',
                'shipped_at' => now(),
                'created_by_user_id' => $user->id,
            ]);

            foreach ($kits as $kit) {
                ShipmentItem::query()->create([
                    'shipment_id' => $shipment->id,
                    'drug_kit_id' => $kit->id,
                ]);

                $kit->update(['status' => 'in_transit']);

                KitInventory::query()->updateOrCreate(
                    ['drug_kit_id' => $kit->id],
                    [
                        'study_id' => $resupply->study_id,
                        'site_id' => $resupply->site_id,
                        'location_type' => 'transit',
                        'location_name' => $site->site_code,
                        'status' => 'in_transit',
                    ],
                );
            }

            $oldValues = [
                'status' => $resupply->status,
                'fulfillment_shipment_id' => $resupply->fulfillment_shipment_id,
                'fulfilled_by_user_id' => $resupply->fulfilled_by_user_id,
                'fulfilled_at' => optional($resupply->fulfilled_at)?->toDateTimeString(),
            ];

            $resupply->update([
                'status' => 'fulfilled',
                'fulfillment_shipment_id' => $shipment->id,
                'fulfilled_by_user_id' => $user->id,
                'fulfilled_at' => now(),
            ]);

            $this->createAuditTrail(
                'resupply_request_fulfilled',
                ResupplyRequest::class,
                $resupply->id,
                $resupply->study_id,
                $resupply->site_id,
                null,
                $user,
                $ipAddress,
                $userAgent,
                [
                    'old_values' => $oldValues,
                    'new_values' => [
                        'status' => $resupply->status,
                        'fulfillment_shipment_id' => $resupply->fulfillment_shipment_id,
                        'fulfilled_by_user_id' => $resupply->fulfilled_by_user_id,
                        'fulfilled_at' => optional($resupply->fulfilled_at)?->toDateTimeString(),
                        'shipment_number' => $shipment->shipment_number,
                        'kit_count' => $kits->count(),
                    ],
                    'reason' => $resupply->reason,
                ]
            );

            $this->createAuditTrail(
                'shipment_created_from_resupply',
                Shipment::class,
                $shipment->id,
                $shipment->study_id,
                $shipment->site_id,
                null,
                $user,
                $ipAddress,
                $userAgent,
                [
                    'new_values' => [
                        'shipment_number' => $shipment->shipment_number,
                        'status' => $shipment->status,
                        'resupply_request_id' => $resupply->id,
                        'kit_count' => $kits->count(),
                    ],
                    'reason' => 'Created from approved resupply request '.$resupply->request_number,
                ]
            );

            $this->queueOperationalNotifications(
                'resupply_request_fulfilled',
                $resupply->study_id,
                $resupply->site_id,
                null,
                'IWRS Resupply Request Fulfilled',
                [
                    'request_number' => $resupply->request_number,
                    'shipment_number' => $shipment->shipment_number,
                    'kit_count' => $kits->count(),
                    'status' => $resupply->status,
                ],
                $user
            );
        });
    }

    public function generateThresholdResupply(User $user, string $ipAddress, ?string $userAgent): int
    {
        $lowStockSites = $this->scopeIwrsQueryForUser($user, KitInventory::query(), 'study_id', 'site_id')
            ->selectRaw('study_id, site_id, count(*) as available_kits')
            ->where('status', 'available')
            ->whereNotNull('site_id')
            ->groupBy('study_id', 'site_id')
            ->havingRaw('count(*) <= 2')
            ->get();

        $created = 0;

        DB::transaction(function () use ($lowStockSites, $user, $ipAddress, $userAgent, &$created): void {
            foreach ($lowStockSites as $row) {
                $hasOpenRequest = ResupplyRequest::query()
                    ->where('study_id', $row->study_id)
                    ->where('site_id', $row->site_id)
                    ->where('trigger_type', 'threshold')
                    ->whereIn('status', ['pending', 'submitted', 'approved'])
                    ->exists();

                if ($hasOpenRequest) {
                    continue;
                }

                $site = EdcSite::query()->find($row->site_id);
                $requestedQuantity = max(2, 6 - (int) $row->available_kits);

                $resupply = ResupplyRequest::query()->create([
                    'study_id' => $row->study_id,
                    'site_id' => $row->site_id,
                    'request_number' => $this->nextResupplyRequestNumber((int) $row->study_id, $site?->site_code),
                    'trigger_type' => 'threshold',
                    'requested_quantity' => $requestedQuantity,
                    'status' => 'pending',
                    'reason' => 'Auto-generated from low-stock threshold rule.',
                    'requested_by_user_id' => $user->id,
                ]);

                $this->createAuditTrail(
                    'resupply_request_threshold_generated',
                    ResupplyRequest::class,
                    $resupply->id,
                    $resupply->study_id,
                    $resupply->site_id,
                    null,
                    $user,
                    $ipAddress,
                    $userAgent,
                    [
                        'new_values' => [
                            'request_number' => $resupply->request_number,
                            'requested_quantity' => $resupply->requested_quantity,
                            'trigger_type' => $resupply->trigger_type,
                            'status' => $resupply->status,
                            'available_kits_at_trigger' => (int) $row->available_kits,
                        ],
                        'reason' => $resupply->reason,
                    ]
                );

                $created++;
            }
        });

        return $created;
    }
}
