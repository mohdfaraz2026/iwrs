<?php

namespace App\Http\Controllers\Iwrs;

use App\Http\Controllers\Controller;
use App\Models\Edc\EdcSite;
use App\Models\Edc\EdcStudy;
use App\Models\Edc\EdcSubject;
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
    public function randomization(): View
    {
        return $this->randomizationDesign();
    }

    public function randomizationDesign(): View
    {
        return $this->page('Randomization Design', 'Study-level RTSM setup, active randomization schemes, and subject randomization activity.', [
            $this->section('Study Settings', IwrsStudySetting::query()->latest(), ['study_id', 'status', 'is_blinded', 'randomization_number_prefix', 'randomization_number_next']),
            $this->section('Schemes', RandomizationScheme::query()->latest(), ['study_id', 'name', 'method', 'status', 'is_blinded']),
            $this->section('Randomizations', Randomization::query()->latest(), ['edc_study_id', 'edc_site_id', 'edc_subject_id', 'randomization_number', 'randomization_arm_id', 'randomized_at']),
        ], 'iwrs.modules.partials.randomization-design-forms', $this->randomizationFormData());
    }

    public function strataBlocks(): View
    {
        return $this->page('Strata & Blocks', 'Stratification factors, block structure, and pre-generated allocation list entries.', [
            $this->section('Strata', RandomizationStratum::query()->latest(), ['randomization_scheme_id', 'stratum_key', 'is_active', 'factors']),
            $this->section('Blocks', RandomizationBlock::query()->latest(), ['randomization_stratum_id', 'block_number', 'block_size', 'status']),
            $this->section('List Entries', RandomizationListEntry::query()->latest(), ['randomization_block_id', 'randomization_arm_id', 'sequence_number', 'assignment_code', 'is_allocated', 'allocated_randomization_id']),
        ]);
    }

    public function treatmentArms(): View
    {
        return $this->page('Treatment Arms', 'Treatment arm definitions, blinded labels, allocation ratios, and activation status.', [
            $this->section('Treatment Arms', RandomizationArm::query()->latest(), ['edc_study_id', 'name', 'code', 'blinded_label', 'ratio', 'is_active']),
        ], 'iwrs.modules.partials.treatment-arm-form', $this->treatmentArmFormData());
    }

    public function drugSupply(): View
    {
        return $this->page('Drug Supply', 'Drug kit master, site inventory, assignments, returns, and replacement workflow.', [
            $this->section('Drug Kits', DrugKit::query()->latest(), ['study_id', 'kit_number', 'kit_type', 'blinded_label', 'status', 'expires_at']),
            $this->section('Inventory', KitInventory::query()->latest(), ['study_id', 'site_id', 'drug_kit_id', 'location_type', 'location_name', 'status']),
            $this->section('Assignments', KitAssignment::query()->latest(), ['study_id', 'site_id', 'subject_id', 'visit_id', 'assignment_number', 'status', 'assigned_at']),
            $this->section('Returns', KitReturn::query()->latest(), ['kit_assignment_id', 'drug_kit_id', 'return_number', 'condition', 'returned_at']),
            $this->section('Replacement Requests', ReplacementKitRequest::query()->latest(), ['kit_assignment_id', 'replacement_drug_kit_id', 'status', 'reason']),
        ], 'iwrs.modules.partials.supply-forms', $this->supplyFormData());
    }

    public function shipments(): View
    {
        return $this->page('Shipments & Resupply', 'Depot-to-site shipment tracking and manual or threshold-based resupply requests.', [
            $this->section('Shipments', Shipment::query()->latest(), ['study_id', 'site_id', 'shipment_number', 'carrier', 'tracking_number', 'status', 'shipped_at', 'received_at']),
            $this->section('Resupply Requests', ResupplyRequest::query()->latest(), ['study_id', 'site_id', 'request_number', 'trigger_type', 'requested_quantity', 'approved_quantity', 'status']),
        ]);
    }

    public function unblinding(): View
    {
        return $this->page('Emergency Unblinding', 'Restricted emergency unblinding events with reason capture and revealed payload tracking.', [
            $this->section('Unblinding Events', UnblindingEvent::query()->latest(), ['study_id', 'site_id', 'subject_id', 'event_number', 'requested_role', 'reason', 'unblinded_at', 'unblinded_by_user_id']),
        ]);
    }

    public function audit(): View
    {
        return $this->page('Audit Trail', 'GCP and 21 CFR Part 11 style event trail across randomization, supply, unblinding, notifications, and API calls.', [
            $this->section('Audit Trail', IwrsAuditTrail::query()->latest('occurred_at'), ['event_type', 'study_id', 'site_id', 'subject_id', 'actor_user_id', 'source_system', 'reason', 'occurred_at']),
        ]);
    }

    public function notifications(): View
    {
        return $this->page('Notifications', 'Queue-backed notification outbox for randomization, kit assignment, supply, and unblinding alerts.', [
            $this->section('Notification Outbox', IwrsNotificationOutbox::query()->latest(), ['notification_type', 'study_id', 'site_id', 'subject_id', 'recipient_email', 'status', 'queued_at', 'sent_at']),
        ]);
    }

    public function apiLogs(): View
    {
        return $this->page('EDC API Logs', 'Inbound EDC to IWRS request and response log with idempotency tracking.', [
            $this->section('API Requests', IwrsApiRequest::query()->latest('received_at'), ['request_id', 'source_system', 'endpoint', 'method', 'study_id', 'site_id', 'subject_id', 'response_status', 'received_at']),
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
        $studies = EdcStudy::query()->orderBy('protocol_number')->get();
        $subjects = EdcSubject::query()
            ->with(['study', 'site'])
            ->orderByDesc('id')
            ->limit(100)
            ->get();

        return compact('studies', 'subjects');
    }

    private function treatmentArmFormData(): array
    {
        $studies = EdcStudy::query()->orderBy('protocol_number')->get();

        return compact('studies');
    }

    private function supplyFormData(): array
    {
        $studies = EdcStudy::query()->orderBy('protocol_number')->get();
        $sites = EdcSite::query()->with('study')->orderBy('site_code')->get();
        $subjects = EdcSubject::query()->with(['study', 'site'])->orderByDesc('id')->limit(100)->get();
        $arms = RandomizationArm::query()->orderBy('edc_study_id')->orderBy('name')->get();
        $availableKits = Kit::query()->with('arm')->where('status', 'available')->orderBy('kit_number')->get();
        $recentRandomizations = Randomization::query()->with(['arm', 'kit'])->latest('randomized_at')->limit(30)->get();
        $studyNames = $studies->pluck('protocol_number', 'id');
        $siteNames = $sites->mapWithKeys(fn (EdcSite $site) => [
            $site->id => trim($site->site_code.' - '.$site->name),
        ]);
        $subjectNames = $subjects->mapWithKeys(fn (EdcSubject $subject) => [
            $subject->id => trim($subject->subject_code.' - '.$subject->initials),
        ]);

        return compact('studies', 'sites', 'arms', 'availableKits', 'recentRandomizations', 'studyNames', 'siteNames', 'subjectNames');
    }
}
