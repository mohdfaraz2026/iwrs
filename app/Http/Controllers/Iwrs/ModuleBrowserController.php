<?php

namespace App\Http\Controllers\Iwrs;

use App\Http\Controllers\Concerns\ResolvesIwrsAccess;
use App\Http\Controllers\Controller;
use App\Models\Edc\EdcSite;
use App\Models\Edc\EdcStudy;
use App\Models\Edc\EdcSubject;
use App\Models\Edc\EdcVisit;
use App\Models\DrugKit;
use App\Models\IwrsApiRequest;
use App\Models\IwrsAuditTrail;
use App\Models\IwrsNotificationOutbox;
use App\Models\IwrsStudySetting;
use App\Models\Kit;
use App\Models\KitAssignment;
use App\Models\KitInventory;
use App\Models\KitReturn;
use App\Models\Randomization;
use App\Models\RandomizationArm;
use App\Models\RandomizationBlock;
use App\Models\RandomizationListEntry;
use App\Models\RandomizationScheme;
use App\Models\RandomizationStratum;
use App\Models\ReplacementKitRequest;
use App\Models\ResupplyRequest;
use App\Models\Shipment;
use App\Models\ShipmentItem;
use App\Models\UnblindingEvent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ModuleBrowserController extends Controller
{
    use ResolvesIwrsAccess;

    public function randomization(): View
    {
        return $this->randomizationDesign();
    }

    public function randomizationDesign(): View
    {
        $user = Auth::user();

        return $this->page('Randomization Design', 'Study-level RTSM setup, active randomization schemes, and subject randomization activity.', [
            $this->section('Study Settings', $this->scopeIwrsQueryForUser($user, IwrsStudySetting::query(), 'study_id', null)->latest(), ['study_id', 'status', 'is_blinded', 'randomization_number_prefix', 'randomization_number_next']),
            $this->section('Schemes', $this->scopeIwrsQueryForUser($user, RandomizationScheme::query(), 'study_id', null)->latest(), ['study_id', 'name', 'method', 'status', 'is_blinded']),
            $this->section('Randomizations', $this->scopeIwrsQueryForUser($user, Randomization::query(), 'edc_study_id', 'edc_site_id')->latest(), ['edc_study_id', 'edc_site_id', 'edc_subject_id', 'randomization_number', 'randomization_arm_id', 'randomized_at']),
        ], 'iwrs.modules.partials.randomization-design-forms', $this->randomizationFormData());
    }

    public function strataBlocks(): View
    {
        $user = Auth::user();

        return $this->page('Strata & Blocks', 'Stratification factors, block structure, and pre-generated allocation list entries.', [
            $this->section('Strata', RandomizationStratum::query()->whereHas('scheme', fn (Builder $query) => $this->scopeIwrsQueryForUser($user, $query, 'study_id', null))->latest(), ['randomization_scheme_id', 'stratum_key', 'is_active', 'factors']),
            $this->section('Blocks', RandomizationBlock::query()->whereHas('stratum.scheme', fn (Builder $query) => $this->scopeIwrsQueryForUser($user, $query, 'study_id', null))->latest(), ['randomization_stratum_id', 'block_number', 'block_size', 'status']),
            $this->section('List Entries', RandomizationListEntry::query()->whereHas('block.stratum.scheme', fn (Builder $query) => $this->scopeIwrsQueryForUser($user, $query, 'study_id', null))->latest(), ['randomization_block_id', 'randomization_arm_id', 'sequence_number', 'assignment_code', 'is_allocated', 'allocated_randomization_id']),
        ]);
    }

    public function treatmentArms(): View
    {
        $user = Auth::user();

        return $this->page('Treatment Arms', 'Treatment arm definitions, blinded labels, allocation ratios, and activation status.', [
            $this->section('Treatment Arms', $this->scopeIwrsQueryForUser($user, RandomizationArm::query(), 'edc_study_id', null)->latest(), ['edc_study_id', 'name', 'code', 'blinded_label', 'ratio', 'is_active']),
        ], 'iwrs.modules.partials.treatment-arm-form', $this->treatmentArmFormData());
    }

    public function drugSupply(): View
    {
        $user = Auth::user();

        return $this->page('Drug Supply', 'Drug kit master, site inventory, assignments, returns, and replacement workflow.', [
            $this->section('Drug Kits', $this->scopeIwrsQueryForUser($user, DrugKit::query(), 'study_id', null)->latest(), ['study_id', 'kit_number', 'kit_type', 'blinded_label', 'status', 'expires_at']),
            $this->section('Inventory', $this->scopeIwrsQueryForUser($user, KitInventory::query(), 'study_id', 'site_id')->latest(), ['study_id', 'site_id', 'drug_kit_id', 'location_type', 'location_name', 'status']),
            $this->section('Assignments', $this->scopeIwrsQueryForUser($user, KitAssignment::query(), 'study_id', 'site_id')->latest(), ['study_id', 'site_id', 'subject_id', 'visit_id', 'assignment_number', 'status', 'assigned_at']),
            $this->section('Returns', KitReturn::query()->whereHas('assignment', fn (Builder $query) => $this->scopeIwrsQueryForUser($user, $query, 'study_id', 'site_id'))->latest(), ['kit_assignment_id', 'drug_kit_id', 'return_number', 'condition', 'returned_at']),
            $this->section('Replacement Requests', ReplacementKitRequest::query()->whereHas('assignment', fn (Builder $query) => $this->scopeIwrsQueryForUser($user, $query, 'study_id', 'site_id'))->latest(), ['kit_assignment_id', 'replacement_drug_kit_id', 'status', 'reason']),
        ], 'iwrs.modules.partials.supply-forms', $this->supplyFormData());
    }

    public function shipments(): View
    {
        $user = Auth::user();

        return $this->page('Shipments & Resupply', 'Depot-to-site shipment tracking and manual or threshold-based resupply requests.', [
            $this->section('Shipments', $this->scopeIwrsQueryForUser($user, Shipment::query(), 'study_id', 'site_id')->latest(), ['study_id', 'site_id', 'shipment_number', 'carrier', 'tracking_number', 'status', 'shipped_at', 'received_at']),
            $this->section('Resupply Requests', $this->scopeIwrsQueryForUser($user, ResupplyRequest::query(), 'study_id', 'site_id')->latest(), ['study_id', 'site_id', 'request_number', 'trigger_type', 'requested_quantity', 'approved_quantity', 'status']),
        ], 'iwrs.modules.partials.shipment-forms', $this->shipmentFormData());
    }

    public function unblinding(): View
    {
        $user = Auth::user();

        return $this->page('Emergency Unblinding', 'Restricted emergency unblinding events with reason capture and revealed payload tracking.', [
            $this->section('Unblinding Events', $this->scopeIwrsQueryForUser($user, UnblindingEvent::query(), 'study_id', 'site_id')->latest(), ['study_id', 'site_id', 'subject_id', 'event_number', 'requested_role', 'reason', 'unblinded_at', 'unblinded_by_user_id']),
        ], 'iwrs.modules.partials.unblinding-form', $this->unblindingFormData());
    }

    public function audit(): View
    {
        $user = Auth::user();

        return $this->page('Audit Trail', 'GCP and 21 CFR Part 11 style event trail across randomization, supply, unblinding, notifications, and API calls.', [
            $this->section('Audit Trail', $this->scopeIwrsQueryForUser($user, IwrsAuditTrail::query(), 'study_id', 'site_id')->latest('occurred_at'), ['event_type', 'study_id', 'site_id', 'subject_id', 'actor_user_id', 'source_system', 'reason', 'occurred_at']),
        ]);
    }

    public function notifications(): View
    {
        $user = Auth::user();

        return $this->page('Notifications', 'Queue-backed notification outbox for randomization, kit assignment, supply, and unblinding alerts.', [
            $this->section('Notification Outbox', $this->scopeIwrsQueryForUser($user, IwrsNotificationOutbox::query(), 'study_id', 'site_id')->latest(), ['notification_type', 'study_id', 'site_id', 'subject_id', 'recipient_email', 'status', 'queued_at', 'sent_at']),
        ], 'iwrs.modules.partials.notification-tools', $this->notificationFormData());
    }

    public function apiLogs(): View
    {
        $user = Auth::user();

        return $this->page('EDC API Logs', 'Inbound EDC to IWRS request and response log with idempotency tracking.', [
            $this->section('API Requests', $this->scopeIwrsQueryForUser($user, IwrsApiRequest::query(), 'study_id', 'site_id')->latest('received_at'), ['request_id', 'source_system', 'endpoint', 'method', 'study_id', 'site_id', 'subject_id', 'response_status', 'received_at']),
        ]);
    }

    public function developerTools(): View
    {
        $edcCounts = [
            ['label' => 'Studies', 'count' => EdcStudy::query()->count()],
            ['label' => 'Sites', 'count' => EdcSite::query()->count()],
            ['label' => 'Subjects', 'count' => EdcSubject::query()->count()],
        ];

        $iwrsCounts = [
            ['label' => 'Study Settings', 'count' => IwrsStudySetting::query()->count()],
            ['label' => 'Treatment Arms', 'count' => RandomizationArm::query()->count()],
            ['label' => 'Randomizations', 'count' => Randomization::query()->count()],
            ['label' => 'Drug Kits', 'count' => DrugKit::query()->count()],
            ['label' => 'Inventory Rows', 'count' => KitInventory::query()->count()],
            ['label' => 'Shipments', 'count' => Shipment::query()->count()],
            ['label' => 'Audit Events', 'count' => IwrsAuditTrail::query()->count()],
        ];

        $tools = [
            [
                'title' => 'Create Sample Data',
                'description' => 'Build a small connected sample dataset in IWRS using the first available EDC study, site, and subject. Useful only for local demo, QA, and developer verification.',
                'action' => route('iwrs.sample-data'),
                'method' => 'POST',
                'button' => 'Create Sample Data',
                'icon' => 'mdi mdi-database-plus-outline',
            ],
        ];

        $hiddenUrl = admin_url('developer-tools');

        return view('iwrs.developer-tools', compact('edcCounts', 'iwrsCounts', 'tools', 'hiddenUrl'));
    }

    public function createSampleData(): RedirectResponse
    {
        $study = EdcStudy::query()->orderBy('id')->first();
        $site = $study ? EdcSite::query()->where('study_id', $study->id)->orderBy('id')->first() : null;
        $subject = $site ? EdcSubject::query()->where('site_id', $site->id)->orderBy('id')->first() : null;

        if (! $study || ! $site || ! $subject) {
            return back()->with('emsg', 'Create at least one EDC study, site, and subject first. IWRS uses those shared IDs.');
        }

        DB::connection('iwrs')->transaction(function () use ($study, $site, $subject): void {
            $userId = Auth::id();

            IwrsStudySetting::query()->updateOrCreate(
                ['study_id' => $study->id],
                [
                    'is_blinded' => true,
                    'randomization_number_prefix' => 'R'.$study->id,
                    'kit_number_prefix' => 'K'.$study->id,
                    'status' => 'approved',
                    'created_by_user_id' => $userId,
                    'approved_by_user_id' => $userId,
                    'approved_at' => now(),
                ],
            );

            $active = RandomizationArm::query()->updateOrCreate(
                ['edc_study_id' => $study->id, 'code' => 'A'],
                ['name' => 'Active', 'blinded_label' => 'Treatment A', 'ratio' => 1, 'is_active' => true],
            );

            $placebo = RandomizationArm::query()->updateOrCreate(
                ['edc_study_id' => $study->id, 'code' => 'B'],
                ['name' => 'Placebo', 'blinded_label' => 'Treatment B', 'ratio' => 1, 'is_active' => true],
            );

            $scheme = RandomizationScheme::query()->updateOrCreate(
                ['study_id' => $study->id, 'name' => 'Default Block Stratified Scheme'],
                [
                    'method' => 'block_stratified',
                    'block_sizes' => [4],
                    'stratification_factors' => ['site_id'],
                    'allocation_mode' => 'pre_generated_list',
                    'is_blinded' => true,
                    'status' => 'approved',
                    'created_by_user_id' => $userId,
                    'approved_by_user_id' => $userId,
                    'approved_at' => now(),
                ],
            );

            $stratum = RandomizationStratum::query()->updateOrCreate(
                ['randomization_scheme_id' => $scheme->id, 'stratum_key' => 'site:'.$site->id],
                ['factors' => ['site_id' => $site->id], 'is_active' => true],
            );

            $block = RandomizationBlock::query()->updateOrCreate(
                ['randomization_stratum_id' => $stratum->id, 'block_number' => 1],
                ['block_size' => 4, 'status' => 'open'],
            );

            foreach ([$active, $placebo, $placebo, $active] as $index => $arm) {
                RandomizationListEntry::query()->updateOrCreate(
                    ['randomization_block_id' => $block->id, 'sequence_number' => $index + 1],
                    ['randomization_arm_id' => $arm->id, 'assignment_code' => 'B1-'.($index + 1), 'is_allocated' => false],
                );
            }

            $kitA = DrugKit::query()->updateOrCreate(
                ['kit_number' => 'KIT-'.$study->id.'-0001'],
                [
                    'study_id' => $study->id,
                    'randomization_arm_id' => $active->id,
                    'kit_type' => 'treatment',
                    'blinded_label' => 'Kit Type A',
                    'lot_number' => 'LOT-DEMO',
                    'batch_number' => 'BATCH-DEMO',
                    'expires_at' => now()->addYear()->toDateString(),
                    'status' => 'available',
                ],
            );

            $kitB = DrugKit::query()->updateOrCreate(
                ['kit_number' => 'KIT-'.$study->id.'-0002'],
                [
                    'study_id' => $study->id,
                    'randomization_arm_id' => $placebo->id,
                    'kit_type' => 'treatment',
                    'blinded_label' => 'Kit Type B',
                    'lot_number' => 'LOT-DEMO',
                    'batch_number' => 'BATCH-DEMO',
                    'expires_at' => now()->addYear()->toDateString(),
                    'status' => 'available',
                ],
            );

            foreach ([$kitA, $kitB] as $kit) {
                KitInventory::query()->updateOrCreate(
                    ['drug_kit_id' => $kit->id],
                    [
                        'study_id' => $study->id,
                        'site_id' => $site->id,
                        'location_type' => 'site',
                        'location_name' => $site->site_code,
                        'status' => 'available',
                        'received_at' => now(),
                    ],
                );
            }

            $shipment = Shipment::query()->updateOrCreate(
                ['shipment_number' => 'SHIP-'.$study->id.'-0001'],
                [
                    'study_id' => $study->id,
                    'site_id' => $site->id,
                    'from_location' => 'Central Depot',
                    'to_location' => $site->site_code,
                    'carrier' => 'Demo Courier',
                    'tracking_number' => 'TRK-DEMO-0001',
                    'status' => 'received',
                    'shipped_at' => now()->subDay(),
                    'received_at' => now(),
                    'created_by_user_id' => $userId,
                    'received_by_user_id' => $userId,
                ],
            );

            foreach ([$kitA, $kitB] as $kit) {
                ShipmentItem::query()->updateOrCreate([
                    'shipment_id' => $shipment->id,
                    'drug_kit_id' => $kit->id,
                ]);
            }

            ResupplyRequest::query()->updateOrCreate(
                ['request_number' => 'RS-'.$study->id.'-0001'],
                [
                    'study_id' => $study->id,
                    'site_id' => $site->id,
                    'trigger_type' => 'manual',
                    'requested_quantity' => 2,
                    'approved_quantity' => 2,
                    'status' => 'approved',
                    'reason' => 'Demo resupply request for Phase 1 verification.',
                    'requested_by_user_id' => $userId,
                    'approved_by_user_id' => $userId,
                    'approved_at' => now(),
                ],
            );

            IwrsAuditTrail::query()->create([
                'event_type' => 'demo_data_created',
                'study_id' => $study->id,
                'site_id' => $site->id,
                'subject_id' => $subject->id,
                'actor_user_id' => $userId,
                'actor_role' => Auth::user()->role ?? null,
                'source_system' => 'iwrs',
                'new_values' => ['message' => 'Sample RTSM/IWRS records created from EDC identifiers.'],
                'reason' => 'Phase 1 verification',
                'occurred_at' => now(),
            ]);

            IwrsNotificationOutbox::query()->create([
                'notification_type' => 'demo_supply_received',
                'study_id' => $study->id,
                'site_id' => $site->id,
                'subject_id' => $subject->id,
                'recipient_email' => Auth::user()->email,
                'recipient_name' => Auth::user()->name,
                'subject' => 'Demo IWRS supply created',
                'payload' => ['shipment_number' => $shipment->shipment_number],
                'status' => 'pending',
                'queued_at' => now(),
            ]);

            IwrsApiRequest::query()->create([
                'request_id' => 'REQ-'.now()->format('YmdHis').'-'.$subject->id,
                'source_system' => 'edc',
                'endpoint' => '/api/iwrs/randomize',
                'method' => 'POST',
                'study_id' => $study->id,
                'site_id' => $site->id,
                'subject_id' => $subject->id,
                'request_payload' => ['study_id' => $study->id, 'site_id' => $site->id, 'subject_id' => $subject->id],
                'response_payload' => ['status' => 'demo_logged'],
                'response_status' => 200,
                'idempotency_key' => 'demo-'.$subject->id.'-'.now()->format('YmdHis'),
                'received_at' => now(),
                'responded_at' => now(),
            ]);
        });

        return back()->with('smsg', 'Sample IWRS data created from EDC study/site/subject IDs.');
    }

    private function page(string $title, string $description, array $sections, ?string $formPartial = null, array $formData = []): View
    {
        return view('iwrs.modules.index', compact('title', 'description', 'sections', 'formPartial', 'formData'));
    }

    private function section(string $title, Builder $query, array $columns): array
    {
        $records = $query->limit(25)->get();

        return [
            'title' => $title,
            'columns' => $columns,
            'count' => (clone $query)->toBase()->getCountForPagination(),
            'records' => $records->map(fn ($record) => $this->serializeRecord($record, $columns)),
        ];
    }

    private function serializeRecord(object $record, array $columns): Collection
    {
        return collect($columns)->mapWithKeys(function (string $column) use ($record) {
            $value = data_get($record, $column);

            if (is_array($value)) {
                $value = json_encode($value, JSON_UNESCAPED_SLASHES);
            }

            return [$column => $value];
        });
    }

    private function randomizationFormData(): array
    {
        $user = Auth::user();
        $studies = $this->accessibleStudiesQuery($user)->get();
        $subjects = $this->accessibleSubjectsQuery($user)
            ->with(['study', 'site'])
            ->limit(100)
            ->get();

        return compact('studies', 'subjects');
    }

    private function treatmentArmFormData(): array
    {
        $studies = $this->accessibleStudiesQuery(Auth::user())->get();

        return compact('studies');
    }

    private function supplyFormData(): array
    {
        $user = Auth::user();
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

        return compact('studies', 'sites', 'arms', 'availableKits', 'recentRandomizations', 'studyNames', 'siteNames', 'subjectNames', 'visitNames', 'activeAssignments', 'replacementKits', 'inventoryItems', 'inventorySummary', 'reconciliation');
    }

    private function shipmentFormData(): array
    {
        $user = Auth::user();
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
            ->whereIn('status', ['draft', 'shipped', 'in_transit'])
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

        return compact('studies', 'sites', 'inventoryKits', 'openShipments', 'receivedShipments', 'pendingResupplyRequests', 'approvedResupplyRequests', 'fulfillableKits', 'lowStockSites', 'studyNames', 'siteNames');
    }

    private function unblindingFormData(): array
    {
        $user = Auth::user();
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

    private function notificationFormData(): array
    {
        $user = Auth::user();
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

    private function reconciliationData($user, Collection $studyNames, Collection $siteNames, Collection $subjectNames): array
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
