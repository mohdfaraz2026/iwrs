<?php

namespace App\Services\Iwrs\PageData;

use App\Http\Controllers\Concerns\ResolvesIwrsAccess;
use App\Models\DrugKit;
use App\Models\Edc\EdcSite;
use App\Models\Edc\EdcSubject;
use App\Models\Edc\EdcVisit;
use App\Models\IwrsAuditTrail;
use App\Models\IwrsNotificationOutbox;
use App\Models\Kit;
use App\Models\KitAssignment;
use App\Models\KitInventory;
use App\Models\Randomization;
use App\Models\RandomizationArm;
use App\Models\ReplacementKitRequest;
use App\Models\ResupplyRequest;
use App\Models\Shipment;
use App\Models\ShipmentItem;
use App\Models\UnblindingEvent;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

abstract class BaseModulePageDataService
{
    use ResolvesIwrsAccess;

    protected array $recoverableRandomizationStatuses = ['screened', 'enrolled'];

    protected function section(string $title, Builder $query, array $columns): array
    {
        $records = $query->limit(25)->get();

        return [
            'title' => $title,
            'columns' => $columns,
            'count' => (clone $query)->toBase()->getCountForPagination(),
            'records' => $records->map(fn ($record) => $this->serializeRecord($record, $columns)),
        ];
    }

    protected function serializeRecord(object $record, array $columns): Collection
    {
        return collect($columns)->mapWithKeys(function (string $column) use ($record) {
            $value = data_get($record, $column);

            if (is_array($value)) {
                $value = json_encode($value, JSON_UNESCAPED_SLASHES);
            }

            return [$column => $value];
        });
    }

    protected function randomizationFormData(User $user): array
    {
        $studies = $this->accessibleStudiesQuery($user)->get();
        $accessibleSubjectsQuery = $this->accessibleSubjectsQuery($user)
            ->with(['study', 'site']);

        $randomizedSubjectIds = Randomization::query()
            ->pluck('edc_subject_id')
            ->filter()
            ->all();

        $candidateSubjects = (clone $accessibleSubjectsQuery)
            ->whereNotIn('id', $randomizedSubjectIds)
            ->where(function ($query): void {
                $query->whereNull('randomization_number')
                    ->orWhere('randomization_number', '');
            })
            ->limit(100)
            ->get();

        $subjects = $candidateSubjects
            ->filter(fn (EdcSubject $subject) => $this->randomizationEligibilityError($subject) === null)
            ->values();

        $screeningBlockedSubjects = $candidateSubjects
            ->filter(fn (EdcSubject $subject) => $this->randomizationEligibilityError($subject) === 'screening_incomplete')
            ->values();

        $blockedByEdcNumber = (clone $accessibleSubjectsQuery)
            ->whereNotIn('id', $randomizedSubjectIds)
            ->whereNotNull('randomization_number')
            ->where('randomization_number', '!=', '')
            ->limit(100)
            ->get();

        $recoveryCandidates = $blockedByEdcNumber
            ->filter(fn (EdcSubject $subject) => in_array(strtolower(trim((string) $subject->status)), $this->recoverableRandomizationStatuses, true))
            ->values();

        $nonRecoverableBlocked = $blockedByEdcNumber
            ->reject(fn (EdcSubject $subject) => in_array(strtolower(trim((string) $subject->status)), $this->recoverableRandomizationStatuses, true))
            ->values();

        $emptyState = [
            'accessible_subjects' => (clone $accessibleSubjectsQuery)->count(),
            'iwrs_randomized_subjects' => count($randomizedSubjectIds),
            'blocked_by_edc_number' => $blockedByEdcNumber->count(),
            'eligible_subjects' => $subjects->count(),
            'blocked_by_screening' => $screeningBlockedSubjects->count(),
            'recovery_candidates' => $recoveryCandidates->count(),
            'non_recoverable_blocked' => $nonRecoverableBlocked->count(),
        ];

        return compact('studies', 'subjects', 'blockedByEdcNumber', 'recoveryCandidates', 'nonRecoverableBlocked', 'emptyState');
    }

    protected function randomizationEligibilityError(EdcSubject $subject): ?string
    {
        $status = strtolower(trim((string) $subject->status));

        if ($status === 'randomized') {
            return 'already_randomized';
        }

        if (in_array($status, ['screen-fail', 'screen_fail', 'screen fail'], true)) {
            return 'screen_failed';
        }

        if (in_array($status, ['withdrawn', 'completed'], true)) {
            return 'terminal_status';
        }

        if (! $subject->enrolled_at) {
            return 'not_enrolled';
        }

        if (filled($subject->randomization_number)) {
            return 'edc_randomization_number';
        }

        $screeningVisit = EdcVisit::query()
            ->where('study_id', $subject->study_id)
            ->where('site_id', $subject->site_id)
            ->where('subject_id', $subject->id)
            ->whereRaw('LOWER(visit_name) like ?', ['%screening%'])
            ->orderByDesc('visit_date')
            ->first();

        if ($screeningVisit && strtolower((string) $screeningVisit->status) !== 'completed') {
            return 'screening_incomplete';
        }

        return null;
    }

    protected function supplyFormData(User $user): array
    {
        $studies = $this->accessibleStudiesQuery($user)->get();
        $sites = $this->accessibleSitesQuery($user)->with('study')->get();
        $subjects = $this->accessibleSubjectsQuery($user)->with(['study', 'site'])->limit(100)->get();
        $visits = EdcVisit::query()
            ->whereIn('subject_id', $subjects->pluck('id'))
            ->orderByDesc('visit_date')
            ->orderByDesc('id')
            ->limit(200)
            ->get();
        $arms = $this->scopeIwrsQueryForUser($user, RandomizationArm::query(), 'edc_study_id', null)->orderBy('edc_study_id')->orderBy('name')->get();
        $availableKits = $this->scopeIwrsQueryForUser($user, Kit::query(), 'edc_study_id', 'edc_site_id')->with('arm')->where('status', 'available')->orderBy('kit_number')->get();
        $recentRandomizations = $this->scopeIwrsQueryForUser($user, Randomization::query(), 'edc_study_id', 'edc_site_id')->with(['arm', 'kit'])->latest('randomized_at')->limit(30)->get();
        $activeAssignments = $this->scopeIwrsQueryForUser($user, KitAssignment::query(), 'study_id', 'site_id')
            ->with('drugKit')
            ->whereIn('status', ['assigned', 'dispensed'])
            ->latest('assigned_at')
            ->limit(50)
            ->get();
        $kits = $this->scopeIwrsQueryForUser($user, Kit::query(), 'edc_study_id', 'edc_site_id')
            ->with('arm')
            ->latest('id')
            ->limit(100)
            ->get();
        $inventoryItems = $this->scopeIwrsQueryForUser($user, KitInventory::query(), 'study_id', 'site_id')
            ->with('drugKit')
            ->latest('updated_at')
            ->limit(100)
            ->get();
        $replacementKits = $this->scopeIwrsQueryForUser($user, DrugKit::query(), 'study_id', null)
            ->where('status', 'available')
            ->orderBy('kit_number')
            ->get();
        $inventorySummary = $this->scopeIwrsQueryForUser($user, KitInventory::query(), 'study_id', 'site_id')
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');
        $studyNames = $studies->pluck('protocol_number', 'id');
        $siteNames = $sites->mapWithKeys(fn (EdcSite $site) => [
            $site->id => trim($site->site_code.' - '.$site->name),
        ]);
        $subjectNames = $subjects->mapWithKeys(fn (EdcSubject $subject) => [
            $subject->id => trim($subject->subject_code.' - '.$subject->initials),
        ]);
        $visitNames = $visits->mapWithKeys(fn (EdcVisit $visit) => [
            $visit->id => trim(($subjectNames[$visit->subject_id] ?? ('Subject '.$visit->subject_id)).' / '.($visit->visit_name ?? 'Visit').' / '.optional($visit->visit_date)->format('d M Y')),
        ]);
        $reconciliation = $this->reconciliationData($user, $studyNames, $siteNames, $subjectNames);
        $cancellableReplacementRequests = ReplacementKitRequest::query()
            ->whereHas('assignment', fn (Builder $query) => $this->scopeIwrsQueryForUser($user, $query, 'study_id', 'site_id'))
            ->where('status', 'pending')
            ->latest('id')
            ->limit(50)
            ->get();

        return compact('studies', 'sites', 'arms', 'availableKits', 'recentRandomizations', 'studyNames', 'siteNames', 'subjectNames', 'visitNames', 'activeAssignments', 'kits', 'replacementKits', 'inventoryItems', 'inventorySummary', 'reconciliation', 'cancellableReplacementRequests');
    }

    protected function shipmentFormData(User $user): array
    {
        $studies = $this->accessibleStudiesQuery($user)->get();
        $sites = $this->accessibleSitesQuery($user)->with('study')->get();
        $inventoryKits = $this->scopeIwrsQueryForUser($user, KitInventory::query(), 'study_id', 'site_id')
            ->with('drugKit')
            ->where('status', 'available')
            ->orderBy('study_id')
            ->orderBy('site_id')
            ->limit(150)
            ->get();
        $openShipments = $this->scopeIwrsQueryForUser($user, Shipment::query(), 'study_id', 'site_id')
            ->whereIn('status', ['shipped', 'in_transit'])
            ->latest('shipped_at')
            ->limit(50)
            ->get();
        $receivedShipments = $this->scopeIwrsQueryForUser($user, Shipment::query(), 'study_id', 'site_id')
            ->where('status', 'received')
            ->latest('received_at')
            ->limit(50)
            ->get();
        $pendingResupplyRequests = $this->scopeIwrsQueryForUser($user, ResupplyRequest::query(), 'study_id', 'site_id')
            ->whereIn('status', ['pending', 'submitted'])
            ->latest('created_at')
            ->limit(50)
            ->get();
        $approvedResupplyRequests = $this->scopeIwrsQueryForUser($user, ResupplyRequest::query(), 'study_id', 'site_id')
            ->where('status', 'approved')
            ->latest('approved_at')
            ->limit(50)
            ->get();
        $lowStockSites = $this->scopeIwrsQueryForUser($user, KitInventory::query(), 'study_id', 'site_id')
            ->selectRaw('study_id, site_id, count(*) as available_kits')
            ->where('status', 'available')
            ->whereNotNull('site_id')
            ->groupBy('study_id', 'site_id')
            ->havingRaw('count(*) <= 2')
            ->get();
        $fulfillableKits = $this->scopeIwrsQueryForUser($user, KitInventory::query(), 'study_id', 'site_id')
            ->with('drugKit')
            ->where('status', 'available')
            ->where(function ($query): void {
                $query->whereNull('site_id')
                    ->orWhere('location_type', 'depot')
                    ->orWhere('location_type', 'warehouse');
            })
            ->orderBy('study_id')
            ->limit(200)
            ->get();
        $studyNames = $studies->pluck('protocol_number', 'id');
        $siteNames = $sites->mapWithKeys(fn (EdcSite $site) => [
            $site->id => trim($site->site_code.' - '.$site->name),
        ]);
        $draftShipments = $this->scopeIwrsQueryForUser($user, Shipment::query(), 'study_id', 'site_id')
            ->where('status', 'draft')
            ->latest('id')
            ->get();
        $allShipments = $this->scopeIwrsQueryForUser($user, Shipment::query(), 'study_id', 'site_id')
            ->withCount('items')
            ->latest('id')
            ->limit(60)
            ->get();
        $deletableResupplyRequests = $this->scopeIwrsQueryForUser($user, ResupplyRequest::query(), 'study_id', 'site_id')
            ->whereIn('status', ['pending', 'submitted'])
            ->latest('id')
            ->limit(50)
            ->get();
        $allResupplyRequests = $this->scopeIwrsQueryForUser($user, ResupplyRequest::query(), 'study_id', 'site_id')
            ->latest('id')
            ->limit(80)
            ->get();
        $resupplySummary = [
            'pending' => $this->scopeIwrsQueryForUser($user, ResupplyRequest::query(), 'study_id', 'site_id')->whereIn('status', ['pending', 'submitted'])->count(),
            'approved' => $this->scopeIwrsQueryForUser($user, ResupplyRequest::query(), 'study_id', 'site_id')->where('status', 'approved')->count(),
            'fulfilled' => $this->scopeIwrsQueryForUser($user, ResupplyRequest::query(), 'study_id', 'site_id')->where('status', 'fulfilled')->count(),
            'threshold' => $this->scopeIwrsQueryForUser($user, ResupplyRequest::query(), 'study_id', 'site_id')->where('trigger_type', 'threshold')->whereIn('status', ['pending', 'submitted', 'approved'])->count(),
        ];
        $recentResupplyEvents = $this->scopeIwrsQueryForUser($user, IwrsAuditTrail::query(), 'study_id', 'site_id')
            ->whereIn('event_type', [
                'resupply_request_created',
                'resupply_request_approved',
                'resupply_request_deleted',
                'resupply_request_threshold_generated',
                'resupply_request_fulfilled',
            ])
            ->latest('occurred_at')
            ->limit(20)
            ->get();
        $lifecycleSummary = [
            'draft' => $this->scopeIwrsQueryForUser($user, Shipment::query(), 'study_id', 'site_id')->where('status', 'draft')->count(),
            'shipped' => $this->scopeIwrsQueryForUser($user, Shipment::query(), 'study_id', 'site_id')->whereIn('status', ['shipped', 'in_transit'])->count(),
            'received' => $this->scopeIwrsQueryForUser($user, Shipment::query(), 'study_id', 'site_id')->where('status', 'received')->count(),
            'acknowledged' => $this->scopeIwrsQueryForUser($user, Shipment::query(), 'study_id', 'site_id')->where('status', 'acknowledged')->count(),
        ];
        $recentShipmentEvents = $this->scopeIwrsQueryForUser($user, IwrsAuditTrail::query(), 'study_id', 'site_id')
            ->whereIn('event_type', [
                'shipment_draft_created',
                'shipment_created',
                'shipment_dispatched_from_draft',
                'shipment_received',
                'shipment_acknowledged',
                'shipment_deleted',
                'shipment_created_from_resupply',
            ])
            ->latest('occurred_at')
            ->limit(20)
            ->get();

        return compact('studies', 'sites', 'inventoryKits', 'openShipments', 'receivedShipments', 'pendingResupplyRequests', 'approvedResupplyRequests', 'fulfillableKits', 'lowStockSites', 'studyNames', 'siteNames', 'draftShipments', 'allShipments', 'deletableResupplyRequests', 'allResupplyRequests', 'lifecycleSummary', 'recentShipmentEvents', 'resupplySummary', 'recentResupplyEvents');
    }

    protected function unblindingFormData(User $user): array
    {
        $recentRandomizations = $this->scopeIwrsQueryForUser($user, Randomization::query(), 'edc_study_id', 'edc_site_id')
            ->with('arm')
            ->latest('randomized_at')
            ->limit(100)
            ->get();
        $existingUnblinds = UnblindingEvent::query()
            ->whereIn('randomization_id', $recentRandomizations->pluck('id'))
            ->pluck('randomization_id')
            ->all();

        return compact('recentRandomizations', 'existingUnblinds');
    }

    protected function notificationFormData(User $user): array
    {
        $notifications = $this->scopeIwrsQueryForUser($user, IwrsNotificationOutbox::query(), 'study_id', 'site_id')->latest()->limit(200)->get();
        $failedNotifications = $notifications->where('status', 'failed')->take(25)->values();

        $lowStockSites = $this->scopeIwrsQueryForUser($user, KitInventory::query(), 'study_id', 'site_id')
            ->selectRaw('study_id, site_id, count(*) as available_kits')
            ->where('status', 'available')
            ->whereNotNull('site_id')
            ->groupBy('study_id', 'site_id')
            ->havingRaw('count(*) <= 2')
            ->get();

        $openThresholdRequests = $this->scopeIwrsQueryForUser($user, ResupplyRequest::query(), 'study_id', 'site_id')
            ->where('trigger_type', 'threshold')
            ->whereIn('status', ['pending', 'submitted', 'approved'])
            ->count();

        $studyNames = $this->accessibleStudiesQuery($user)->pluck('protocol_number', 'id');
        $siteNames = $this->accessibleSitesQuery($user)->get()->mapWithKeys(fn (EdcSite $site) => [
            $site->id => trim($site->site_code.' - '.$site->name),
        ]);

        $exceptionAlerts = collect();

        foreach ($lowStockSites as $row) {
            $exceptionAlerts->push([
                'level' => 'warning',
                'title' => 'Low stock site',
                'message' => ($studyNames[$row->study_id] ?? ('Study '.$row->study_id)).' / '.($siteNames[$row->site_id] ?? ('Site '.$row->site_id)).' has only '.$row->available_kits.' available kits.',
            ]);
        }

        $reconciliation = $this->reconciliationData($user, $studyNames, $siteNames, collect());
        foreach (collect($reconciliation['rows'])->where('is_exception', true)->take(10) as $row) {
            $exceptionAlerts->push([
                'level' => 'critical',
                'title' => 'Accountability exception',
                'message' => $row['kit_number'].' / '.$row['issues'],
            ]);
        }

        if ($openThresholdRequests > 0) {
            $exceptionAlerts->push([
                'level' => 'info',
                'title' => 'Open threshold requests',
                'message' => $openThresholdRequests.' threshold-based resupply request(s) are still open.',
            ]);
        }

        $summary = [
            'pending' => $notifications->where('status', 'pending')->count(),
            'sent' => $notifications->where('status', 'sent')->count(),
            'failed' => $notifications->where('status', 'failed')->count(),
            'alerts' => $exceptionAlerts->count(),
        ];

        return compact('summary', 'failedNotifications', 'exceptionAlerts');
    }

    protected function studySetupSubnav(string $active): array
    {
        $items = [];

        if (iwrs_can('study_setup.view')) {
            $items[] = ['label' => 'Study Settings', 'url' => route('iwrs.modules.study-settings'), 'active' => $active === 'study-settings'];
            $items[] = ['label' => 'Schemes', 'url' => route('iwrs.modules.schemes'), 'active' => $active === 'schemes'];
        }

        if (iwrs_can('randomization.view')) {
            $items[] = ['label' => 'Randomization Design', 'url' => route('iwrs.modules.randomization-design'), 'active' => $active === 'randomization-design'];
        }

        if (iwrs_can('study_setup.view')) {
            $items[] = ['label' => 'Strata & Blocks', 'url' => route('iwrs.modules.strata-blocks'), 'active' => $active === 'strata-blocks'];
            $items[] = ['label' => 'Treatment Arms', 'url' => route('iwrs.modules.treatment-arms'), 'active' => $active === 'treatment-arms'];
        }

        return $items;
    }

    protected function supplySubnav(string $active): array
    {
        return [
            ['label' => 'Overview', 'url' => route('iwrs.modules.drug-supply'), 'active' => $active === 'overview'],
            ['label' => 'Kits', 'url' => route('iwrs.modules.drug-supply.kits'), 'active' => $active === 'kits'],
            ['label' => 'Inventory', 'url' => route('iwrs.modules.drug-supply.inventory'), 'active' => $active === 'inventory'],
            ['label' => 'Dispensing', 'url' => route('iwrs.modules.drug-supply.dispensing'), 'active' => $active === 'dispensing'],
            ['label' => 'Returns & Replacements', 'url' => route('iwrs.modules.drug-supply.returns'), 'active' => $active === 'returns'],
            ['label' => 'Reconciliation', 'url' => route('iwrs.modules.drug-supply.reconciliation'), 'active' => $active === 'reconciliation'],
        ];
    }

    protected function shipmentSubnav(string $active): array
    {
        return [
            ['label' => 'Overview', 'url' => route('iwrs.modules.shipments'), 'active' => $active === 'overview'],
            ['label' => 'Shipment Lifecycle', 'url' => route('iwrs.modules.shipments.lifecycle'), 'active' => $active === 'lifecycle'],
            ['label' => 'Resupply Management', 'url' => route('iwrs.modules.shipments.resupply'), 'active' => $active === 'resupply'],
            ['label' => 'Threshold Watch', 'url' => route('iwrs.modules.shipments.threshold-watch'), 'active' => $active === 'threshold-watch'],
        ];
    }

    protected function notificationSubnav(string $active): array
    {
        return [
            ['label' => 'Overview', 'url' => route('iwrs.modules.notifications'), 'active' => $active === 'overview'],
            ['label' => 'Outbox Queue', 'url' => route('iwrs.modules.notifications.outbox'), 'active' => $active === 'outbox'],
            ['label' => 'Exception Alerts', 'url' => route('iwrs.modules.notifications.alerts'), 'active' => $active === 'alerts'],
        ];
    }

    protected function reconciliationData(User $user, Collection $studyNames, Collection $siteNames, Collection $subjectNames): array
    {
        $kits = $this->scopeIwrsQueryForUser($user, DrugKit::query(), 'study_id', null)
            ->with([
                'inventory',
                'assignments' => fn ($query) => $query->latest('assigned_at'),
                'assignments.returns' => fn ($query) => $query->latest('returned_at'),
            ])
            ->latest('updated_at')
            ->limit(120)
            ->get();

        $rows = $kits->map(function (DrugKit $kit) use ($studyNames, $siteNames, $subjectNames): array {
            $inventory = $kit->inventory;
            $latestAssignment = $kit->assignments->sortByDesc('assigned_at')->first();
            $latestReturn = $latestAssignment?->returns->sortByDesc('returned_at')->first();
            $latestShipmentItem = ShipmentItem::query()
                ->with('shipment')
                ->where('drug_kit_id', $kit->id)
                ->latest('shipment_id')
                ->first();
            $issues = [];

            if (! $inventory) {
                $issues[] = 'No inventory row';
            }

            if ($inventory && $inventory->status !== $kit->status) {
                $issues[] = 'Kit and inventory status mismatch';
            }

            if ($kit->status === 'dispensed' && ! $latestAssignment) {
                $issues[] = 'Dispensed without assignment';
            }

            if ($latestAssignment && $latestAssignment->status === 'returned' && ! $latestReturn) {
                $issues[] = 'Returned assignment without return record';
            }

            if ($latestReturn && ! in_array($kit->status, ['quarantined', 'returned_to_depot', 'available', 'expired', 'damaged'], true)) {
                $issues[] = 'Returned kit still in active status';
            }

            if ($kit->expires_at && $kit->expires_at->isPast() && $kit->status !== 'expired') {
                $issues[] = 'Expired date but status not expired';
            }

            return [
                'study' => $studyNames[$kit->study_id] ?? 'Study '.$kit->study_id,
                'kit_number' => $kit->kit_number,
                'kit_status' => $kit->status,
                'inventory_status' => $inventory?->status ?? 'missing',
                'location' => trim(($inventory?->location_type ?? 'n/a').' / '.($inventory?->location_name ?? 'No location')),
                'site' => $siteNames[$inventory?->site_id] ?? ($inventory?->site_id ? ('Site '.$inventory->site_id) : 'No site'),
                'assignment' => $latestAssignment?->assignment_number ?? 'No assignment',
                'subject' => $subjectNames[$latestAssignment?->subject_id] ?? ($latestAssignment?->subject_id ? ('Subject '.$latestAssignment->subject_id) : 'No subject'),
                'shipment' => $latestShipmentItem?->shipment?->shipment_number ?? 'No shipment',
                'return_number' => $latestReturn?->return_number ?? 'No return',
                'issues' => $issues === [] ? 'OK' : implode('; ', $issues),
                'is_exception' => $issues !== [],
            ];
        });

        $summary = [
            'total_kits' => $rows->count(),
            'ok_rows' => $rows->where('is_exception', false)->count(),
            'exception_rows' => $rows->where('is_exception', true)->count(),
            'missing_inventory' => $rows->filter(fn (array $row) => str_contains($row['issues'], 'No inventory row'))->count(),
            'status_mismatch' => $rows->filter(fn (array $row) => str_contains($row['issues'], 'status mismatch'))->count(),
            'return_mismatch' => $rows->filter(fn (array $row) => str_contains($row['issues'], 'return'))->count(),
        ];

        return [
            'summary' => $summary,
            'rows' => $rows->take(50)->values(),
        ];
    }
}
