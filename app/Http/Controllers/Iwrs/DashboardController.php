<?php

namespace App\Http\Controllers\Iwrs;

use App\Http\Controllers\Concerns\ResolvesIwrsAccess;
use App\Http\Controllers\Controller;
use App\Models\Edc\EdcSite;
use App\Models\Edc\EdcStudy;
use App\Models\Edc\EdcSubject;
use App\Models\Edc\EdcVisit;
use App\Models\DrugKit;
use App\Models\IwrsAuditTrail;
use App\Models\IwrsNotificationOutbox;
use App\Models\Kit;
use App\Models\KitAssignment;
use App\Models\KitInventory;
use App\Models\KitReturn;
use App\Models\ReplacementKitRequest;
use App\Models\RandomizationBlock;
use App\Models\Randomization;
use App\Models\RandomizationArm;
use App\Models\RandomizationListEntry;
use App\Models\RandomizationScheme;
use App\Models\RandomizationStratum;
use App\Models\ResupplyRequest;
use App\Models\Shipment;
use App\Models\ShipmentItem;
use App\Models\IwrsStudySetting;
use App\Models\UnblindingEvent;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    use ResolvesIwrsAccess;

    public function index(): View
    {
        return $this->renderDashboard('overview');
    }

    public function activity(): View
    {
        return $this->renderDashboard('activity');
    }

    public function supply(): View
    {
        return $this->renderDashboard('supply');
    }

    public function oversight(): View
    {
        return $this->renderDashboard('oversight');
    }

    private function renderDashboard(string $dashboardTab): View
    {
        $user = Auth::user();

        $studies = $this->accessibleStudiesQuery($user)
            ->withCount(['sites', 'subjects'])
            ->get();

        $sites = $this->accessibleSitesQuery($user)
            ->with('study')
            ->get();

        $subjects = $this->accessibleSubjectsQuery($user)
            ->with(['study', 'site'])
            ->limit(100)
            ->get();

        $arms = $this->scopeIwrsQueryForUser($user, RandomizationArm::query(), 'edc_study_id', null)
            ->orderBy('edc_study_id')
            ->orderBy('name')
            ->get();

        $availableKits = $this->scopeIwrsQueryForUser($user, Kit::query(), 'edc_study_id', 'edc_site_id')
            ->with('arm')
            ->where('status', 'available')
            ->orderBy('kit_number')
            ->get();

        $recentRandomizations = $this->scopeIwrsQueryForUser($user, Randomization::query(), 'edc_study_id', 'edc_site_id')
            ->with(['arm', 'kit'])
            ->latest('randomized_at')
            ->limit(20)
            ->get();

        $studyNames = $studies->pluck('protocol_number', 'id');
        $siteNames = $sites->mapWithKeys(fn (EdcSite $site) => [
            $site->id => trim($site->site_code.' - '.$site->name),
        ]);
        $subjectNames = $subjects->mapWithKeys(fn (EdcSubject $subject) => [
            $subject->id => trim($subject->subject_code.' - '.$subject->initials),
        ]);

        $dashboardHeading = match ($user->role) {
            User::ROLE_STUDY_MANAGER => 'Study Manager Dashboard',
            User::ROLE_INVESTIGATOR => 'Investigator Dashboard',
            User::ROLE_SITE_COORDINATOR => 'Site Coordinator Dashboard',
            User::ROLE_PHARMACIST => 'Pharmacist Dashboard',
            User::ROLE_MONITOR => 'Monitor Dashboard',
            User::ROLE_SUPPLY_MANAGER => 'Supply Manager Dashboard',
            User::ROLE_AUDITOR => 'Auditor Dashboard',
            User::ROLE_PI => 'PI Dashboard',
            User::ROLE_CRA => 'CRA Dashboard',
            User::ROLE_HOSPITAL => 'Hospital Dashboard',
            User::ROLE_ADMIN => 'IWRS Admin Dashboard',
            default => 'IWRS Dashboard',
        };

        $dashboardIntro = match ($user->role) {
            User::ROLE_STUDY_MANAGER => 'Study oversight view for setup readiness, subject movement, and operational follow-up.',
            User::ROLE_INVESTIGATOR => 'Investigator view for subject progress, site activity, and controlled operational actions.',
            User::ROLE_SITE_COORDINATOR => 'Daily site coordination workspace for subject services and operational follow-up.',
            User::ROLE_PHARMACIST => 'Unblinded supply workspace for inventory, receipts, and accountability actions.',
            User::ROLE_MONITOR => 'Monitoring workspace for assigned studies, sites, and operational exceptions.',
            User::ROLE_SUPPLY_MANAGER => 'Cross-study supply management workspace for depot support, shipments, and resupply.',
            User::ROLE_AUDITOR => 'Read-only traceability workspace for audit and inspection readiness.',
            User::ROLE_PI => 'Principal investigator view for site-level subject operations and oversight.',
            User::ROLE_CRA => 'Operational study monitoring workspace for your assigned portfolio.',
            User::ROLE_HOSPITAL => 'Site operations workspace connected to your assigned hospital studies.',
            User::ROLE_ADMIN => 'Separate IWRS workspace connected to EDC study, site, and subject data.',
            default => 'Separate IWRS workspace connected to EDC study, site, and subject data.',
        };

        $dashboardMode = 'default';
        $dashboardContext = [];
        $dashboardSubnav = $this->dashboardSubnav($dashboardTab);

        if ($user->role === User::ROLE_STUDY_MANAGER) {
            $dashboardMode = 'study-manager';

            $summary = [
                ['label' => 'Randomization Schemes', 'value' => $this->scopeIwrsQueryForUser($user, RandomizationScheme::query(), 'study_id', null)->count()],
                ['label' => 'Treatment Arms', 'value' => $this->scopeIwrsQueryForUser($user, RandomizationArm::query(), 'edc_study_id', null)->count()],
                ['label' => 'Randomized Subjects', 'value' => $this->scopeIwrsQueryForUser($user, Randomization::query(), 'edc_study_id', 'edc_site_id')->count()],
                ['label' => 'Dispensed Subjects', 'value' => $this->scopeIwrsQueryForUser($user, Randomization::query(), 'edc_study_id', 'edc_site_id')->whereNotNull('dispensed_at')->count()],
                ['label' => 'Pending Resupply', 'value' => $this->scopeIwrsQueryForUser($user, ResupplyRequest::query(), 'study_id', 'site_id')->whereIn('status', ['pending', 'approved'])->count()],
                ['label' => 'Open Shipments', 'value' => $this->scopeIwrsQueryForUser($user, Shipment::query(), 'study_id', 'site_id')->whereIn('status', ['pending', 'shipped', 'received'])->count()],
            ];

            $lowStockSites = $this->scopeIwrsQueryForUser($user, KitInventory::query(), 'study_id', 'site_id')
                ->select('study_id', 'site_id', DB::raw('COUNT(*) as available_kits'))
                ->where('status', 'available')
                ->whereNotNull('site_id')
                ->groupBy('study_id', 'site_id')
                ->havingRaw('COUNT(*) <= 2')
                ->orderBy('available_kits')
                ->get()
                ->map(fn ($row) => [
                    'study_label' => $studyNames[$row->study_id] ?? ('Study '.$row->study_id),
                    'site_label' => $siteNames[$row->site_id] ?? ('Site '.$row->site_id),
                    'available_kits' => (int) $row->available_kits,
                ]);

            $topRandomizingSites = $this->scopeIwrsQueryForUser($user, Randomization::query(), 'edc_study_id', 'edc_site_id')
                ->select('edc_site_id', DB::raw('COUNT(*) as total_randomizations'))
                ->groupBy('edc_site_id')
                ->orderByDesc('total_randomizations')
                ->limit(5)
                ->get()
                ->map(fn ($row) => [
                    'site_label' => $siteNames[$row->edc_site_id] ?? ('Site '.$row->edc_site_id),
                    'total_randomizations' => (int) $row->total_randomizations,
                ]);

            $studySetupCoverage = $studies->map(function (EdcStudy $study) use ($user, $studyNames) {
                $hasScheme = $this->scopeIwrsQueryForUser($user, RandomizationScheme::query(), 'study_id', null)
                    ->where('study_id', $study->id)
                    ->exists();
                $armCount = $this->scopeIwrsQueryForUser($user, RandomizationArm::query(), 'edc_study_id', null)
                    ->where('edc_study_id', $study->id)
                    ->count();

                return [
                    'study_label' => $studyNames[$study->id] ?? $study->protocol_number,
                    'has_scheme' => $hasScheme,
                    'arm_count' => $armCount,
                ];
            });

            $dashboardContext = compact('summary', 'lowStockSites', 'topRandomizingSites', 'studySetupCoverage');
        } elseif ($user->role === User::ROLE_PHARMACIST) {
            $dashboardMode = 'pharmacist';

            $inventoryQuery = $this->scopeIwrsQueryForUser($user, KitInventory::query(), 'study_id', 'site_id');
            $shipmentQuery = $this->scopeIwrsQueryForUser($user, Shipment::query(), 'study_id', 'site_id');

            $summary = [
                ['label' => 'Available Kits', 'value' => (clone $inventoryQuery)->where('status', 'available')->count()],
                ['label' => 'Quarantined Kits', 'value' => (clone $inventoryQuery)->where('status', 'quarantined')->count()],
                ['label' => 'Damaged Kits', 'value' => (clone $inventoryQuery)->where('status', 'damaged')->count()],
                ['label' => 'Expired Kits', 'value' => (clone $inventoryQuery)->where('status', 'expired')->count()],
                ['label' => 'Pending Acknowledgments', 'value' => (clone $shipmentQuery)->whereNotNull('received_at')->whereNull('acknowledged_at')->count()],
                ['label' => 'Open Shipments', 'value' => (clone $shipmentQuery)->whereIn('status', ['pending', 'shipped', 'received'])->count()],
            ];

            $expiringSoon = $this->scopeIwrsQueryForUser($user, DrugKit::query()->with('randomizationArm'), 'study_id', null)
                ->whereNotNull('expires_at')
                ->whereDate('expires_at', '<=', Carbon::now()->addDays(30)->toDateString())
                ->orderBy('expires_at')
                ->limit(8)
                ->get()
                ->map(fn (DrugKit $kit) => [
                    'kit_number' => $kit->kit_number,
                    'study_label' => $studyNames[$kit->study_id] ?? ('Study '.$kit->study_id),
                    'arm_code' => $kit->randomizationArm?->code ?? 'N/A',
                    'expires_at' => optional($kit->expires_at)?->format('d M Y'),
                    'status' => $kit->status,
                ]);

            $pendingAcknowledgments = (clone $shipmentQuery)
                ->whereNotNull('received_at')
                ->whereNull('acknowledged_at')
                ->orderByDesc('received_at')
                ->limit(8)
                ->get()
                ->map(fn (Shipment $shipment) => [
                    'shipment_number' => $shipment->shipment_number,
                    'study_label' => $studyNames[$shipment->study_id] ?? ('Study '.$shipment->study_id),
                    'site_label' => $siteNames[$shipment->site_id] ?? ($shipment->to_location ?: 'Site'),
                    'received_at' => optional($shipment->received_at)?->format('d M Y H:i'),
                    'status' => $shipment->status,
                ]);

            $quarantineWatch = (clone $inventoryQuery)
                ->with('drugKit')
                ->where('status', 'quarantined')
                ->orderByDesc('quarantined_at')
                ->limit(8)
                ->get()
                ->map(fn (KitInventory $inventory) => [
                    'kit_number' => $inventory->drugKit?->kit_number ?? 'Kit',
                    'study_label' => $studyNames[$inventory->study_id] ?? ('Study '.$inventory->study_id),
                    'site_label' => $siteNames[$inventory->site_id] ?? ($inventory->location_name ?: 'Depot'),
                    'quarantined_at' => optional($inventory->quarantined_at)?->format('d M Y H:i'),
                    'reason' => $inventory->quarantine_reason ?: 'Manual quarantine action',
                ]);

            $siteInventorySummary = (clone $inventoryQuery)
                ->select(
                    'site_id',
                    DB::raw('SUM(CASE WHEN status = "available" THEN 1 ELSE 0 END) as available_kits'),
                    DB::raw('SUM(CASE WHEN status = "quarantined" THEN 1 ELSE 0 END) as quarantined_kits')
                )
                ->whereNotNull('site_id')
                ->groupBy('site_id')
                ->orderBy('site_id')
                ->get()
                ->map(fn ($row) => [
                    'site_label' => $siteNames[$row->site_id] ?? ('Site '.$row->site_id),
                    'available_kits' => (int) $row->available_kits,
                    'quarantined_kits' => (int) $row->quarantined_kits,
                ]);

            $dashboardContext = compact('summary', 'expiringSoon', 'pendingAcknowledgments', 'quarantineWatch', 'siteInventorySummary');
        } elseif ($user->role === User::ROLE_SUPPLY_MANAGER) {
            $dashboardMode = 'supply-manager';

            $inventoryQuery = $this->scopeIwrsQueryForUser($user, KitInventory::query(), 'study_id', 'site_id');
            $shipmentQuery = $this->scopeIwrsQueryForUser($user, Shipment::query(), 'study_id', 'site_id');
            $resupplyQuery = $this->scopeIwrsQueryForUser($user, ResupplyRequest::query(), 'study_id', 'site_id');

            $summary = [
                ['label' => 'Depot Kits', 'value' => (clone $inventoryQuery)->where('location_type', 'depot')->where('status', 'available')->count()],
                ['label' => 'Pending Resupply', 'value' => (clone $resupplyQuery)->where('status', 'pending')->count()],
                ['label' => 'Approved Not Fulfilled', 'value' => (clone $resupplyQuery)->where('status', 'approved')->count()],
                ['label' => 'Open Shipments', 'value' => (clone $shipmentQuery)->whereIn('status', ['pending', 'shipped', 'received'])->count()],
                ['label' => 'Threshold Alerts', 'value' => (clone $resupplyQuery)->where('trigger_type', 'threshold')->whereIn('status', ['pending', 'approved'])->count()],
                ['label' => 'Awaiting Acknowledgment', 'value' => (clone $shipmentQuery)->whereNotNull('received_at')->whereNull('acknowledged_at')->count()],
            ];

            $approvedBacklog = (clone $resupplyQuery)
                ->where('status', 'approved')
                ->orderByDesc('approved_at')
                ->limit(8)
                ->get()
                ->map(fn (ResupplyRequest $request) => [
                    'request_number' => $request->request_number,
                    'study_label' => $studyNames[$request->study_id] ?? ('Study '.$request->study_id),
                    'site_label' => $siteNames[$request->site_id] ?? ('Site '.$request->site_id),
                    'approved_quantity' => (int) ($request->approved_quantity ?: 0),
                    'approved_at' => optional($request->approved_at)?->format('d M Y H:i'),
                    'trigger_type' => ucfirst((string) $request->trigger_type),
                ]);

            $shipmentPipeline = (clone $shipmentQuery)
                ->orderByDesc('shipped_at')
                ->limit(10)
                ->get()
                ->map(fn (Shipment $shipment) => [
                    'shipment_number' => $shipment->shipment_number,
                    'study_label' => $studyNames[$shipment->study_id] ?? ('Study '.$shipment->study_id),
                    'site_label' => $siteNames[$shipment->site_id] ?? ($shipment->to_location ?: 'Site'),
                    'status' => ucfirst(str_replace('_', ' ', (string) $shipment->status)),
                    'shipped_at' => optional($shipment->shipped_at)?->format('d M Y H:i'),
                    'received_at' => optional($shipment->received_at)?->format('d M Y H:i'),
                ]);

            $depotInventoryByStudy = (clone $inventoryQuery)
                ->select(
                    'study_id',
                    DB::raw('SUM(CASE WHEN location_type = "depot" AND status = "available" THEN 1 ELSE 0 END) as depot_available'),
                    DB::raw('SUM(CASE WHEN location_type = "depot" AND status = "quarantined" THEN 1 ELSE 0 END) as depot_quarantined')
                )
                ->groupBy('study_id')
                ->orderBy('study_id')
                ->get()
                ->map(fn ($row) => [
                    'study_label' => $studyNames[$row->study_id] ?? ('Study '.$row->study_id),
                    'depot_available' => (int) $row->depot_available,
                    'depot_quarantined' => (int) $row->depot_quarantined,
                ]);

            $thresholdWatch = (clone $inventoryQuery)
                ->select('study_id', 'site_id', DB::raw('COUNT(*) as available_kits'))
                ->where('status', 'available')
                ->whereNotNull('site_id')
                ->groupBy('study_id', 'site_id')
                ->havingRaw('COUNT(*) <= 2')
                ->orderBy('available_kits')
                ->limit(10)
                ->get()
                ->map(fn ($row) => [
                    'study_label' => $studyNames[$row->study_id] ?? ('Study '.$row->study_id),
                    'site_label' => $siteNames[$row->site_id] ?? ('Site '.$row->site_id),
                    'available_kits' => (int) $row->available_kits,
                ]);

            $dashboardContext = compact('summary', 'approvedBacklog', 'shipmentPipeline', 'depotInventoryByStudy', 'thresholdWatch');
        } elseif (in_array($user->role, [User::ROLE_MONITOR, User::ROLE_CRA], true)) {
            $dashboardMode = 'monitor';

            $randomizationQuery = $this->scopeIwrsQueryForUser($user, Randomization::query(), 'edc_study_id', 'edc_site_id');
            $shipmentQuery = $this->scopeIwrsQueryForUser($user, Shipment::query(), 'study_id', 'site_id');
            $inventoryQuery = $this->scopeIwrsQueryForUser($user, KitInventory::query(), 'study_id', 'site_id');
            $notificationQuery = $this->scopeIwrsQueryForUser($user, IwrsNotificationOutbox::query(), 'study_id', 'site_id');
            $unblindingQuery = $this->scopeIwrsQueryForUser($user, UnblindingEvent::query(), 'study_id', 'site_id');

            $lowStockSites = (clone $inventoryQuery)
                ->select('study_id', 'site_id', DB::raw('COUNT(*) as available_kits'))
                ->where('status', 'available')
                ->whereNotNull('site_id')
                ->groupBy('study_id', 'site_id')
                ->havingRaw('COUNT(*) <= 2')
                ->orderBy('available_kits')
                ->get();

            $pendingAcknowledgments = (clone $shipmentQuery)
                ->whereNotNull('received_at')
                ->whereNull('acknowledged_at');

            $summary = [
                ['label' => 'Assigned Studies', 'value' => $studies->count()],
                ['label' => 'Assigned Sites', 'value' => $sites->count()],
                ['label' => 'Randomized Subjects', 'value' => (clone $randomizationQuery)->count()],
                ['label' => 'Dispensed Subjects', 'value' => (clone $randomizationQuery)->whereNotNull('dispensed_at')->count()],
                ['label' => 'Low Stock Sites', 'value' => $lowStockSites->count()],
                ['label' => 'Pending Acknowledgments', 'value' => (clone $pendingAcknowledgments)->count()],
                ['label' => 'Failed Notifications', 'value' => (clone $notificationQuery)->where('status', 'failed')->count()],
                ['label' => 'Unblinding Events', 'value' => (clone $unblindingQuery)->count()],
            ];

            $siteFollowUp = $lowStockSites
                ->take(10)
                ->map(fn ($row) => [
                    'study_label' => $studyNames[$row->study_id] ?? ('Study '.$row->study_id),
                    'site_label' => $siteNames[$row->site_id] ?? ('Site '.$row->site_id),
                    'available_kits' => (int) $row->available_kits,
                ]);

            $shipmentFollowUp = (clone $pendingAcknowledgments)
                ->orderByDesc('received_at')
                ->limit(10)
                ->get()
                ->map(fn (Shipment $shipment) => [
                    'shipment_number' => $shipment->shipment_number,
                    'study_label' => $studyNames[$shipment->study_id] ?? ('Study '.$shipment->study_id),
                    'site_label' => $siteNames[$shipment->site_id] ?? ($shipment->to_location ?: 'Site'),
                    'received_at' => optional($shipment->received_at)?->format('d M Y H:i'),
                    'status' => ucfirst(str_replace('_', ' ', (string) $shipment->status)),
                ]);

            $recentUnblinding = (clone $unblindingQuery)
                ->orderByDesc('unblinded_at')
                ->limit(8)
                ->get()
                ->map(fn (UnblindingEvent $event) => [
                    'event_number' => $event->event_number,
                    'study_label' => $studyNames[$event->study_id] ?? ('Study '.$event->study_id),
                    'site_label' => $siteNames[$event->site_id] ?? ('Site '.$event->site_id),
                    'subject_label' => $subjectNames[$event->subject_id] ?? ('Subject '.$event->subject_id),
                    'requested_role' => unslugify((string) $event->requested_role),
                    'unblinded_at' => optional($event->unblinded_at)?->format('d M Y H:i'),
                ]);

            $notificationFailures = (clone $notificationQuery)
                ->where('status', 'failed')
                ->orderByDesc('failed_at')
                ->limit(8)
                ->get()
                ->map(fn (IwrsNotificationOutbox $notification) => [
                    'type' => unslugify(str_replace('_', '-', (string) $notification->notification_type)),
                    'study_label' => $studyNames[$notification->study_id] ?? ('Study '.$notification->study_id),
                    'recipient' => $notification->recipient_email,
                    'failed_at' => optional($notification->failed_at)?->format('d M Y H:i'),
                    'reason' => $notification->failure_reason ?: 'Send failure',
                ]);

            $dashboardContext = compact('summary', 'siteFollowUp', 'shipmentFollowUp', 'recentUnblinding', 'notificationFailures');
        }

        return view('iwrs.dashboard', compact(
            'studies',
            'sites',
            'subjects',
            'arms',
            'availableKits',
            'recentRandomizations',
            'studyNames',
            'siteNames',
            'subjectNames',
            'dashboardHeading',
            'dashboardIntro',
            'dashboardMode',
            'dashboardContext',
            'dashboardTab',
            'dashboardSubnav',
        ));
    }

    private function dashboardSubnav(string $active): array
    {
        return [
            ['label' => 'Overview', 'url' => route('iwrs.dashboard'), 'active' => $active === 'overview'],
            ['label' => 'Activity', 'url' => route('iwrs.dashboard.activity'), 'active' => $active === 'activity'],
            ['label' => 'Supply', 'url' => route('iwrs.dashboard.supply'), 'active' => $active === 'supply'],
            ['label' => 'Oversight', 'url' => route('iwrs.dashboard.oversight'), 'active' => $active === 'oversight'],
        ];
    }

    public function storeArm(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'edc_study_id' => ['required', 'integer'],
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:50'],
            'ratio' => ['required', 'integer', 'min:1', 'max:20'],
        ]);

        $this->accessibleStudiesQuery($request->user())->findOrFail($data['edc_study_id']);

        RandomizationArm::query()->updateOrCreate(
            ['edc_study_id' => $data['edc_study_id'], 'code' => strtoupper($data['code'])],
            [
                'name' => $data['name'],
                'ratio' => $data['ratio'],
                'is_active' => true,
            ],
        );

        return back()->with('status', 'Randomization arm saved.');
    }

    public function deactivateArm(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'randomization_arm_id' => ['required', 'integer'],
        ]);

        $arm = $this->scopeIwrsQueryForUser($request->user(), RandomizationArm::query(), 'edc_study_id', null)
            ->findOrFail($data['randomization_arm_id']);

        if (! $arm->is_active) {
            return back()->with('status', 'Treatment arm is already inactive.');
        }

        $oldValues = [
            'is_active' => $arm->is_active,
        ];

        $arm->update(['is_active' => false]);

        IwrsAuditTrail::query()->create([
            'event_type' => 'randomization_arm_deactivated',
            'auditable_type' => RandomizationArm::class,
            'auditable_id' => $arm->id,
            'study_id' => $arm->edc_study_id,
            'actor_user_id' => $request->user()->id,
            'actor_role' => $request->user()->role,
            'source_system' => 'iwrs',
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 65535),
            'old_values' => $oldValues,
            'new_values' => ['is_active' => false],
            'reason' => 'Treatment arm deactivated from study setup.',
            'occurred_at' => now(),
        ]);

        return back()->with('status', 'Treatment arm deactivated.');
    }

    public function deleteArm(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'randomization_arm_id' => ['required', 'integer'],
        ]);

        $arm = $this->scopeIwrsQueryForUser($request->user(), RandomizationArm::query(), 'edc_study_id', null)
            ->withCount(['randomizations', 'listEntries', 'drugKits'])
            ->findOrFail($data['randomization_arm_id']);

        if ($arm->randomizations_count > 0 || $arm->list_entries_count > 0 || $arm->drug_kits_count > 0) {
            return back()->withErrors([
                'randomization_arm_id' => 'This treatment arm is already in use. Deactivate it instead of deleting.',
            ]);
        }

        $oldValues = [
            'name' => $arm->name,
            'code' => $arm->code,
            'ratio' => $arm->ratio,
            'is_active' => $arm->is_active,
        ];

        $armId = $arm->id;
        $studyId = $arm->edc_study_id;
        $arm->delete();

        IwrsAuditTrail::query()->create([
            'event_type' => 'randomization_arm_deleted',
            'auditable_type' => RandomizationArm::class,
            'auditable_id' => $armId,
            'study_id' => $studyId,
            'actor_user_id' => $request->user()->id,
            'actor_role' => $request->user()->role,
            'source_system' => 'iwrs',
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 65535),
            'old_values' => $oldValues,
            'reason' => 'Unused treatment arm deleted from study setup.',
            'occurred_at' => now(),
        ]);

        return back()->with('status', 'Unused treatment arm deleted.');
    }

    public function deactivateScheme(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'randomization_scheme_id' => ['required', 'integer'],
        ]);

        $scheme = $this->scopeIwrsQueryForUser($request->user(), RandomizationScheme::query(), 'study_id', null)
            ->findOrFail($data['randomization_scheme_id']);

        if ($scheme->status === 'inactive') {
            return back()->with('status', 'Randomization scheme is already inactive.');
        }

        $oldValues = [
            'status' => $scheme->status,
        ];

        $scheme->update(['status' => 'inactive']);

        IwrsAuditTrail::query()->create([
            'event_type' => 'randomization_scheme_deactivated',
            'auditable_type' => RandomizationScheme::class,
            'auditable_id' => $scheme->id,
            'study_id' => $scheme->study_id,
            'actor_user_id' => $request->user()->id,
            'actor_role' => $request->user()->role,
            'source_system' => 'iwrs',
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 65535),
            'old_values' => $oldValues,
            'new_values' => ['status' => 'inactive'],
            'reason' => 'Randomization scheme deactivated from study setup.',
            'occurred_at' => now(),
        ]);

        return back()->with('status', 'Randomization scheme deactivated.');
    }

    public function storeKit(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'edc_study_id' => ['required', 'integer'],
            'edc_site_id' => ['nullable', 'integer'],
            'randomization_arm_id' => ['nullable', 'integer', 'exists:randomization_arms,id'],
            'kit_number' => ['required', 'string', 'max:100', 'unique:kits,kit_number'],
            'expires_at' => ['nullable', 'date'],
        ]);

        $this->accessibleStudiesQuery($request->user())->findOrFail($data['edc_study_id']);

        if (! empty($data['edc_site_id'])) {
            $this->accessibleSitesQuery($request->user())
                ->where('study_id', $data['edc_study_id'])
                ->findOrFail($data['edc_site_id']);
        }

        if (! empty($data['randomization_arm_id'])) {
            $this->scopeIwrsQueryForUser($request->user(), RandomizationArm::query(), 'edc_study_id', null)
                ->where('edc_study_id', $data['edc_study_id'])
                ->findOrFail($data['randomization_arm_id']);
        }

        DB::transaction(function () use ($data): void {
            Kit::query()->create($data + ['status' => 'available']);

            $drugKit = DrugKit::query()->updateOrCreate(
                ['kit_number' => $data['kit_number']],
                [
                    'study_id' => $data['edc_study_id'],
                    'randomization_arm_id' => $data['randomization_arm_id'] ?? null,
                    'kit_type' => 'treatment',
                    'status' => 'available',
                    'expires_at' => $data['expires_at'] ?? null,
                ],
            );

            KitInventory::query()->updateOrCreate(
                ['drug_kit_id' => $drugKit->id],
                [
                    'study_id' => $data['edc_study_id'],
                    'site_id' => $data['edc_site_id'] ?? null,
                    'location_type' => ! empty($data['edc_site_id']) ? 'site' : 'depot',
                    'location_name' => ! empty($data['edc_site_id'])
                        ? (EdcSite::query()->find($data['edc_site_id'])?->site_code ?? 'Site')
                        : 'Central Depot',
                    'status' => 'available',
                    'received_at' => now(),
                ],
            );
        });

        return back()->with('status', 'Kit added to IWRS inventory.');
    }

    public function updateInventory(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'inventory_id' => ['required', 'integer'],
            'status' => ['required', 'string', 'max:40'],
            'location_type' => ['required', 'string', 'max:40'],
            'location_name' => ['nullable', 'string', 'max:255'],
            'site_id' => ['nullable', 'integer'],
            'quarantine_reason' => ['nullable', 'string', 'max:2000'],
        ]);

        $inventory = $this->scopeIwrsQueryForUser($request->user(), KitInventory::query(), 'study_id', 'site_id')
            ->with('drugKit')
            ->findOrFail($data['inventory_id']);

        $siteId = $data['site_id'] ?? null;
        if ($siteId) {
            $this->accessibleSitesQuery($request->user())
                ->where('study_id', $inventory->study_id)
                ->findOrFail($siteId);
        }

        $oldValues = [
            'status' => $inventory->status,
            'location_type' => $inventory->location_type,
            'location_name' => $inventory->location_name,
            'site_id' => $inventory->site_id,
            'quarantined_at' => optional($inventory->quarantined_at)?->toDateTimeString(),
            'quarantine_reason' => $inventory->quarantine_reason,
        ];

        DB::transaction(function () use ($inventory, $data, $siteId, $request, $oldValues): void {
            $status = $data['status'];
            $inventory->update([
                'status' => $status,
                'site_id' => $siteId,
                'location_type' => $data['location_type'],
                'location_name' => $data['location_name'] ?: null,
                'quarantined_at' => $status === 'quarantined' ? now() : null,
                'quarantine_reason' => $status === 'quarantined' ? ($data['quarantine_reason'] ?: 'Manual quarantine action.') : null,
            ]);

            $inventory->drugKit?->update([
                'status' => $status,
            ]);

            $legacyKit = $inventory->drugKit
                ? Kit::query()->where('kit_number', $inventory->drugKit->kit_number)->first()
                : null;

            if ($legacyKit) {
                $legacyKit->update([
                    'status' => $status === 'available' ? 'available' : $status,
                ]);
            }

            IwrsAuditTrail::query()->create([
                'event_type' => 'inventory_status_updated',
                'auditable_type' => KitInventory::class,
                'auditable_id' => $inventory->id,
                'study_id' => $inventory->study_id,
                'site_id' => $inventory->site_id,
                'actor_user_id' => $request->user()->id,
                'actor_role' => $request->user()->role,
                'source_system' => 'iwrs',
                'ip_address' => $request->ip(),
                'user_agent' => substr((string) $request->userAgent(), 0, 65535),
                'old_values' => $oldValues,
                'new_values' => [
                    'status' => $inventory->status,
                    'location_type' => $inventory->location_type,
                    'location_name' => $inventory->location_name,
                    'site_id' => $inventory->site_id,
                    'quarantined_at' => optional($inventory->quarantined_at)?->toDateTimeString(),
                    'quarantine_reason' => $inventory->quarantine_reason,
                ],
                'reason' => $data['quarantine_reason'] ?: 'Manual inventory action',
                'occurred_at' => now(),
            ]);
        });

        return back()->with('status', 'Inventory action applied successfully.');
    }

    public function randomize(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'edc_subject_id' => ['required', 'integer'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $subject = $this->accessibleSubjectsQuery($request->user())
            ->with(['study', 'site'])
            ->findOrFail($data['edc_subject_id']);

        if (Randomization::query()->where('edc_subject_id', $subject->id)->exists()) {
            return back()->withErrors(['edc_subject_id' => 'This EDC subject is already randomized in IWRS.']);
        }

        $randomizationValidationError = $this->validateSubjectForRandomization($subject);
        if ($randomizationValidationError) {
            return back()->withErrors(['edc_subject_id' => $randomizationValidationError]);
        }

        try {
            DB::transaction(function () use ($subject, $data, $request): void {
                $allocation = $this->resolveRandomizationAllocation($subject);
                $randomization = Randomization::query()->create([
                    'edc_study_id' => $subject->study_id,
                    'edc_site_id' => $subject->site_id,
                    'edc_subject_id' => $subject->id,
                    'scheme_id' => $allocation['scheme']?->id,
                    'stratum_id' => $allocation['stratum']?->id,
                    'list_entry_id' => $allocation['listEntry']?->id,
                    'randomization_arm_id' => $allocation['arm']->id,
                    'randomization_number' => $this->nextRandomizationNumber((int) $subject->study_id),
                    'stratification_values' => $allocation['stratification_values'],
                    'randomized_at' => now(),
                    'performed_by_user_id' => $request->user()->id,
                    'source_system' => 'portal',
                    'notes' => $data['notes'] ?? null,
                ]);

                if ($allocation['listEntry']) {
                    $allocation['listEntry']->forceFill([
                        'is_allocated' => true,
                        'allocated_randomization_id' => $randomization->id,
                        'allocated_at' => now(),
                    ])->save();
                }

                $subject->forceFill([
                    'randomization_number' => $randomization->randomization_number,
                    'status' => 'randomized',
                ])->save();

                $this->queueOperationalNotifications(
                    'subject_randomized',
                    $subject->study_id,
                    $subject->site_id,
                    $subject->id,
                    'IWRS Randomization Completed',
                    [
                        'subject_code' => $subject->subject_code,
                        'screening_number' => $subject->screening_number,
                        'randomization_number' => $randomization->randomization_number,
                        'arm_id' => $randomization->randomization_arm_id,
                    ],
                    $request->user()
                );
            });
        } catch (ModelNotFoundException $exception) {
            return back()->withErrors(['edc_subject_id' => $exception->getMessage()]);
        }

        return back()->with('status', 'Subject randomized and EDC subject updated.');
    }

    public function dispense(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'randomization_id' => ['required', 'integer', 'exists:randomizations,id'],
            'kit_id' => ['required', 'integer', 'exists:kits,id'],
            'visit_id' => ['nullable', 'integer'],
        ]);

        $randomization = $this->scopeIwrsQueryForUser($request->user(), Randomization::query(), 'edc_study_id', 'edc_site_id')
            ->findOrFail($data['randomization_id']);
        $kit = $this->scopeIwrsQueryForUser($request->user(), Kit::query(), 'edc_study_id', 'edc_site_id')
            ->findOrFail($data['kit_id']);
        $visit = null;

        if (! empty($data['visit_id'])) {
            $visit = $this->accessibleVisitsQuery($request->user())
                ->where('study_id', $randomization->edc_study_id)
                ->where('site_id', $randomization->edc_site_id)
                ->where('subject_id', $randomization->edc_subject_id)
                ->findOrFail($data['visit_id']);
        }

        $subject = $this->accessibleSubjectsQuery($request->user())
            ->findOrFail($randomization->edc_subject_id);

        if ($randomization->kit_id) {
            return back()->withErrors(['randomization_id' => 'A kit has already been dispensed for this randomization.']);
        }

        if ($kit->status !== 'available') {
            return back()->withErrors(['kit_id' => 'Selected kit is not available.']);
        }

        if ((int) $kit->edc_study_id !== (int) $randomization->edc_study_id) {
            return back()->withErrors(['kit_id' => 'Selected kit belongs to another study.']);
        }

        if ($kit->edc_site_id && (int) $kit->edc_site_id !== (int) $randomization->edc_site_id) {
            return back()->withErrors(['kit_id' => 'Selected kit is assigned to another site.']);
        }

        if ($kit->randomization_arm_id && (int) $kit->randomization_arm_id !== (int) $randomization->randomization_arm_id) {
            return back()->withErrors(['kit_id' => 'Selected kit does not match the randomized arm.']);
        }

        $dispensationValidationErrors = $this->validateSubjectForDispensation($subject, $randomization, $visit);
        if ($dispensationValidationErrors !== []) {
            return back()->withErrors($dispensationValidationErrors);
        }

        if ($visit && KitAssignment::query()
            ->where('subject_id', $randomization->edc_subject_id)
            ->where('visit_id', $visit->id)
            ->whereIn('status', ['assigned', 'dispensed'])
            ->exists()) {
            return back()->withErrors(['visit_id' => 'A dispensation already exists for this subject and visit.']);
        }

        $drugKit = DrugKit::query()
            ->with('inventory')
            ->where('kit_number', $kit->kit_number)
            ->first();

        if ($drugKit?->inventory && $drugKit->inventory->status !== 'available') {
            return back()->withErrors(['kit_id' => 'The linked IWRS inventory row is not available for dispensation.']);
        }

        if ($drugKit?->inventory?->site_id && (int) $drugKit->inventory->site_id !== (int) $randomization->edc_site_id) {
            return back()->withErrors(['kit_id' => 'The linked IWRS inventory row is assigned to another site.']);
        }

        DB::transaction(function () use ($randomization, $kit, $visit, $drugKit): void {
            $kit->update([
                'status' => 'dispensed',
                'dispensed_at' => now(),
            ]);

            $randomization->update([
                'kit_id' => $kit->id,
                'dispensed_at' => now(),
            ]);

            if ($drugKit) {
                $drugKit->update(['status' => 'dispensed']);

                KitInventory::query()
                    ->where('drug_kit_id', $drugKit->id)
                    ->update([
                        'site_id' => $randomization->edc_site_id,
                        'location_type' => 'subject',
                        'location_name' => 'Subject '.$randomization->edc_subject_id,
                        'status' => 'dispensed',
                    ]);

                KitAssignment::query()->create([
                    'study_id' => $randomization->edc_study_id,
                    'site_id' => $randomization->edc_site_id,
                    'subject_id' => $randomization->edc_subject_id,
                    'visit_id' => $visit?->id,
                    'randomization_id' => $randomization->id,
                    'drug_kit_id' => $drugKit->id,
                    'assignment_number' => $this->nextAssignmentNumber(),
                    'assignment_type' => 'dispensation',
                    'status' => 'assigned',
                    'assigned_at' => now(),
                    'assigned_by_user_id' => Auth::id(),
                ]);
            }

            $this->queueOperationalNotifications(
                'kit_dispensed',
                $randomization->edc_study_id,
                $randomization->edc_site_id,
                $randomization->edc_subject_id,
                'IWRS Kit Dispensed',
                [
                    'randomization_number' => $randomization->randomization_number,
                    'kit_number' => $kit->kit_number,
                    'visit_id' => $visit?->id,
                    'visit_name' => $visit?->visit_name,
                ],
                Auth::user()
            );
        });

        return back()->with('status', 'Kit dispensed.');
    }

    public function storeUnblinding(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user->isSuperAdmin() && ! in_array($user->role, [User::ROLE_ADMIN, User::ROLE_PI, User::ROLE_INVESTIGATOR, User::ROLE_STUDY_MANAGER], true)) {
            abort(403, 'You are not authorized to perform emergency unblinding.');
        }

        $data = $request->validate([
            'randomization_id' => ['required', 'integer'],
            'reason' => ['required', 'string', 'max:3000'],
            'medical_necessity_confirmation' => ['required', 'in:confirmed'],
        ]);

        $randomization = $this->scopeIwrsQueryForUser($user, Randomization::query(), 'edc_study_id', 'edc_site_id')
            ->with('arm')
            ->findOrFail($data['randomization_id']);

        if (UnblindingEvent::query()->where('randomization_id', $randomization->id)->exists()) {
            return back()->withErrors(['randomization_id' => 'This subject has already been unblinded.']);
        }

        DB::transaction(function () use ($randomization, $data, $user, $request): void {
            $event = UnblindingEvent::query()->create([
                'study_id' => $randomization->edc_study_id,
                'site_id' => $randomization->edc_site_id,
                'subject_id' => $randomization->edc_subject_id,
                'randomization_id' => $randomization->id,
                'randomization_arm_id' => $randomization->randomization_arm_id,
                'event_number' => $this->nextUnblindingEventNumber($randomization->edc_study_id),
                'requested_role' => $user->role,
                'reason' => $data['reason'],
                'medical_necessity_confirmation' => $data['medical_necessity_confirmation'],
                'unblinded_at' => now(),
                'unblinded_by_user_id' => $user->id,
                'revealed_payload' => [
                    'randomization_number' => $randomization->randomization_number,
                    'arm_code' => $randomization->arm?->code,
                    'arm_name' => $randomization->arm?->name,
                    'blinded_label' => $randomization->arm?->blinded_label,
                ],
            ]);

            IwrsAuditTrail::query()->create([
                'event_type' => 'emergency_unblinding',
                'auditable_type' => UnblindingEvent::class,
                'auditable_id' => $event->id,
                'study_id' => $randomization->edc_study_id,
                'site_id' => $randomization->edc_site_id,
                'subject_id' => $randomization->edc_subject_id,
                'actor_user_id' => $user->id,
                'actor_role' => $user->role,
                'source_system' => 'iwrs',
                'ip_address' => $request->ip(),
                'user_agent' => substr((string) $request->userAgent(), 0, 65535),
                'new_values' => $event->revealed_payload,
                'reason' => $data['reason'],
                'signature_meaning' => 'Emergency unblinding medically required',
                'occurred_at' => now(),
            ]);

            $this->queueOperationalNotifications(
                'emergency_unblinding',
                $randomization->edc_study_id,
                $randomization->edc_site_id,
                $randomization->edc_subject_id,
                'IWRS Emergency Unblinding Completed',
                [
                    'randomization_number' => $randomization->randomization_number,
                    'event_number' => $event->event_number,
                    'reason' => $data['reason'],
                ],
                $user
            );
        });

        return back()->with('status', 'Emergency unblinding completed and audited.');
    }

    public function storeShipment(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'study_id' => ['required', 'integer'],
            'site_id' => ['required', 'integer'],
            'drug_kit_ids' => ['required', 'array', 'min:1'],
            'drug_kit_ids.*' => ['integer'],
            'carrier' => ['nullable', 'string', 'max:255'],
            'tracking_number' => ['nullable', 'string', 'max:255'],
            'shipment_mode' => ['required', 'in:draft,ship_now'],
        ]);

        $this->accessibleStudiesQuery($request->user())->findOrFail($data['study_id']);
        $site = $this->accessibleSitesQuery($request->user())
            ->where('study_id', $data['study_id'])
            ->findOrFail($data['site_id']);

        $kits = $this->scopedDrugKitsForUser($request->user())
            ->with('inventory')
            ->where('study_id', $data['study_id'])
            ->whereIn('id', $data['drug_kit_ids'])
            ->get();

        if ($kits->count() !== count($data['drug_kit_ids'])) {
            return back()->withErrors(['drug_kit_ids' => 'One or more selected kits are not accessible.']);
        }

        foreach ($kits as $kit) {
            if ($kit->status !== 'available') {
                return back()->withErrors(['drug_kit_ids' => "Kit {$kit->kit_number} is not available for shipment."]);
            }
        }

        DB::transaction(function () use ($data, $site, $kits, $request): void {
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
                'created_by_user_id' => $request->user()->id,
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

            IwrsAuditTrail::query()->create([
                'event_type' => $shipNow ? 'shipment_created' : 'shipment_draft_created',
                'auditable_type' => Shipment::class,
                'auditable_id' => $shipment->id,
                'study_id' => $shipment->study_id,
                'site_id' => $shipment->site_id,
                'actor_user_id' => $request->user()->id,
                'actor_role' => $request->user()->role,
                'source_system' => 'iwrs',
                'ip_address' => $request->ip(),
                'user_agent' => substr((string) $request->userAgent(), 0, 65535),
                'new_values' => [
                    'shipment_number' => $shipment->shipment_number,
                    'status' => $shipment->status,
                    'carrier' => $shipment->carrier,
                    'tracking_number' => $shipment->tracking_number,
                    'kit_count' => $kits->count(),
                ],
                'occurred_at' => now(),
            ]);
        });

        return back()->with('status', $data['shipment_mode'] === 'ship_now'
            ? 'Shipment created and kits moved to in-transit.'
            : 'Shipment saved as draft.');
    }

    public function dispatchDraftShipment(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'shipment_id' => ['required', 'integer'],
        ]);

        $shipment = $this->scopeIwrsQueryForUser($request->user(), Shipment::query(), 'study_id', 'site_id')
            ->with(['items.drugKit'])
            ->findOrFail($data['shipment_id']);

        if ($shipment->status !== 'draft') {
            return back()->withErrors(['shipment_id' => 'Only draft shipments can be dispatched.']);
        }

        foreach ($shipment->items as $item) {
            $kit = $item->drugKit;

            if (! $kit) {
                return back()->withErrors(['shipment_id' => 'One or more draft shipment kits are missing.']);
            }

            if ($kit->status !== 'available') {
                return back()->withErrors(['shipment_id' => "Kit {$kit->kit_number} is no longer available for dispatch."]);
            }
        }

        DB::transaction(function () use ($shipment, $request): void {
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

            IwrsAuditTrail::query()->create([
                'event_type' => 'shipment_dispatched_from_draft',
                'auditable_type' => Shipment::class,
                'auditable_id' => $shipment->id,
                'study_id' => $shipment->study_id,
                'site_id' => $shipment->site_id,
                'actor_user_id' => $request->user()->id,
                'actor_role' => $request->user()->role,
                'source_system' => 'iwrs',
                'ip_address' => $request->ip(),
                'user_agent' => substr((string) $request->userAgent(), 0, 65535),
                'old_values' => $oldValues,
                'new_values' => [
                    'status' => $shipment->status,
                    'shipped_at' => optional($shipment->shipped_at)?->toDateTimeString(),
                    'kit_count' => $shipment->items->count(),
                ],
                'reason' => 'Draft shipment dispatched.',
                'occurred_at' => now(),
            ]);
        });

        return back()->with('status', 'Draft shipment dispatched and kits moved to in-transit.');
    }

    public function receiveShipment(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'shipment_id' => ['required', 'integer'],
        ]);

        $shipment = $this->scopeIwrsQueryForUser($request->user(), Shipment::query(), 'study_id', 'site_id')
            ->with('items')
            ->findOrFail($data['shipment_id']);

        if (! in_array($shipment->status, ['shipped', 'in_transit'], true)) {
            return back()->withErrors(['shipment_id' => 'This shipment cannot be received in its current state.']);
        }

        DB::transaction(function () use ($shipment, $request): void {
            $oldValues = [
                'status' => $shipment->status,
                'received_at' => optional($shipment->received_at)?->toDateTimeString(),
                'received_by_user_id' => $shipment->received_by_user_id,
            ];

            $shipment->update([
                'status' => 'received',
                'received_at' => now(),
                'received_by_user_id' => $request->user()->id,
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

            IwrsAuditTrail::query()->create([
                'event_type' => 'shipment_received',
                'auditable_type' => Shipment::class,
                'auditable_id' => $shipment->id,
                'study_id' => $shipment->study_id,
                'site_id' => $shipment->site_id,
                'actor_user_id' => $request->user()->id,
                'actor_role' => $request->user()->role,
                'source_system' => 'iwrs',
                'ip_address' => $request->ip(),
                'user_agent' => substr((string) $request->userAgent(), 0, 65535),
                'old_values' => $oldValues,
                'new_values' => [
                    'status' => $shipment->status,
                    'received_at' => optional($shipment->received_at)?->toDateTimeString(),
                    'received_by_user_id' => $shipment->received_by_user_id,
                ],
                'occurred_at' => now(),
            ]);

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
                $request->user()
            );
        });

        return back()->with('status', 'Shipment marked as received and kit inventory updated.');
    }

    public function acknowledgeShipment(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'shipment_id' => ['required', 'integer'],
            'acknowledgment_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $shipment = $this->scopeIwrsQueryForUser($request->user(), Shipment::query(), 'study_id', 'site_id')
            ->with('items')
            ->findOrFail($data['shipment_id']);

        if ($shipment->status !== 'received') {
            return back()->withErrors(['shipment_id' => 'Only received shipments can be acknowledged.']);
        }

        DB::transaction(function () use ($shipment, $data, $request): void {
            $oldValues = [
                'status' => $shipment->status,
                'acknowledged_at' => optional($shipment->acknowledged_at)?->toDateTimeString(),
                'acknowledged_by_user_id' => $shipment->acknowledged_by_user_id,
                'acknowledgment_notes' => $shipment->acknowledgment_notes,
            ];

            $shipment->update([
                'status' => 'acknowledged',
                'acknowledged_at' => now(),
                'acknowledged_by_user_id' => $request->user()->id,
                'acknowledgment_notes' => $data['acknowledgment_notes'] ?: null,
            ]);

            IwrsAuditTrail::query()->create([
                'event_type' => 'shipment_acknowledged',
                'auditable_type' => Shipment::class,
                'auditable_id' => $shipment->id,
                'study_id' => $shipment->study_id,
                'site_id' => $shipment->site_id,
                'actor_user_id' => $request->user()->id,
                'actor_role' => $request->user()->role,
                'source_system' => 'iwrs',
                'ip_address' => $request->ip(),
                'user_agent' => substr((string) $request->userAgent(), 0, 65535),
                'old_values' => $oldValues,
                'new_values' => [
                    'status' => $shipment->status,
                    'acknowledged_at' => optional($shipment->acknowledged_at)?->toDateTimeString(),
                    'acknowledged_by_user_id' => $shipment->acknowledged_by_user_id,
                    'acknowledgment_notes' => $shipment->acknowledgment_notes,
                ],
                'reason' => $shipment->acknowledgment_notes,
                'occurred_at' => now(),
            ]);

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
                $request->user()
            );
        });

        return back()->with('status', 'Shipment acknowledged and added to the audit trail.');
    }

    public function deleteShipment(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'shipment_id' => ['required', 'integer'],
        ]);

        $shipment = $this->scopeIwrsQueryForUser($request->user(), Shipment::query(), 'study_id', 'site_id')
            ->with('items')
            ->findOrFail($data['shipment_id']);

        if ($shipment->status !== 'draft') {
            return back()->withErrors(['shipment_id' => 'Only draft shipments can be deleted.']);
        }

        DB::transaction(function () use ($shipment, $request): void {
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

            IwrsAuditTrail::query()->create([
                'event_type' => 'shipment_deleted',
                'auditable_type' => Shipment::class,
                'auditable_id' => $shipmentId,
                'study_id' => $studyId,
                'site_id' => $siteId,
                'actor_user_id' => $request->user()->id,
                'actor_role' => $request->user()->role,
                'source_system' => 'iwrs',
                'ip_address' => $request->ip(),
                'user_agent' => substr((string) $request->userAgent(), 0, 65535),
                'old_values' => $oldValues,
                'reason' => 'Draft shipment deleted before operational execution.',
                'occurred_at' => now(),
            ]);
        });

        return back()->with('status', 'Draft shipment deleted.');
    }

    public function storeResupplyRequest(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'study_id' => ['required', 'integer'],
            'site_id' => ['required', 'integer'],
            'requested_quantity' => ['required', 'integer', 'min:1', 'max:999'],
            'reason' => ['nullable', 'string', 'max:2000'],
            'trigger_type' => ['required', 'in:manual,threshold'],
        ]);

        $this->accessibleStudiesQuery($request->user())->findOrFail($data['study_id']);
        $site = $this->accessibleSitesQuery($request->user())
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
            'requested_by_user_id' => $request->user()->id,
        ]);

        IwrsAuditTrail::query()->create([
            'event_type' => 'resupply_request_created',
            'auditable_type' => ResupplyRequest::class,
            'auditable_id' => $resupply->id,
            'study_id' => $resupply->study_id,
            'site_id' => $resupply->site_id,
            'actor_user_id' => $request->user()->id,
            'actor_role' => $request->user()->role,
            'source_system' => 'iwrs',
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 65535),
            'new_values' => [
                'request_number' => $resupply->request_number,
                'requested_quantity' => $resupply->requested_quantity,
                'trigger_type' => $resupply->trigger_type,
                'status' => $resupply->status,
            ],
            'reason' => $resupply->reason,
            'occurred_at' => now(),
        ]);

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
            $request->user()
        );

        return back()->with('status', 'Resupply request created.');
    }

    public function approveResupplyRequest(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'resupply_request_id' => ['required', 'integer'],
            'approved_quantity' => ['required', 'integer', 'min:1', 'max:999'],
        ]);

        $resupply = $this->scopeIwrsQueryForUser($request->user(), ResupplyRequest::query(), 'study_id', 'site_id')
            ->findOrFail($data['resupply_request_id']);

        if (! in_array($resupply->status, ['pending', 'submitted'], true)) {
            return back()->withErrors(['resupply_request_id' => 'Only pending requests can be approved.']);
        }

        $oldValues = [
            'status' => $resupply->status,
            'approved_quantity' => $resupply->approved_quantity,
            'approved_by_user_id' => $resupply->approved_by_user_id,
            'approved_at' => optional($resupply->approved_at)?->toDateTimeString(),
        ];

        $resupply->update([
            'approved_quantity' => $data['approved_quantity'],
            'status' => 'approved',
            'approved_by_user_id' => $request->user()->id,
            'approved_at' => now(),
        ]);

        IwrsAuditTrail::query()->create([
            'event_type' => 'resupply_request_approved',
            'auditable_type' => ResupplyRequest::class,
            'auditable_id' => $resupply->id,
            'study_id' => $resupply->study_id,
            'site_id' => $resupply->site_id,
            'actor_user_id' => $request->user()->id,
            'actor_role' => $request->user()->role,
            'source_system' => 'iwrs',
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 65535),
            'old_values' => $oldValues,
            'new_values' => [
                'status' => $resupply->status,
                'approved_quantity' => $resupply->approved_quantity,
                'approved_by_user_id' => $resupply->approved_by_user_id,
                'approved_at' => optional($resupply->approved_at)?->toDateTimeString(),
            ],
            'reason' => $resupply->reason,
            'occurred_at' => now(),
        ]);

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
            $request->user()
        );

        return back()->with('status', 'Resupply request approved.');
    }

    public function deleteResupplyRequest(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'resupply_request_id' => ['required', 'integer'],
        ]);

        $resupply = $this->scopeIwrsQueryForUser($request->user(), ResupplyRequest::query(), 'study_id', 'site_id')
            ->findOrFail($data['resupply_request_id']);

        if (! in_array($resupply->status, ['pending', 'submitted'], true)) {
            return back()->withErrors(['resupply_request_id' => 'Only pending or submitted resupply requests can be deleted.']);
        }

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

        IwrsAuditTrail::query()->create([
            'event_type' => 'resupply_request_deleted',
            'auditable_type' => ResupplyRequest::class,
            'auditable_id' => $resupplyId,
            'study_id' => $studyId,
            'site_id' => $siteId,
            'actor_user_id' => $request->user()->id,
            'actor_role' => $request->user()->role,
            'source_system' => 'iwrs',
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 65535),
            'old_values' => $oldValues,
            'reason' => 'Pending resupply request deleted before approval.',
            'occurred_at' => now(),
        ]);

        return back()->with('status', 'Pending resupply request deleted.');
    }

    public function fulfillResupplyRequest(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'resupply_request_id' => ['required', 'integer'],
            'drug_kit_ids' => ['required', 'array', 'min:1'],
            'drug_kit_ids.*' => ['integer'],
            'carrier' => ['nullable', 'string', 'max:255'],
            'tracking_number' => ['nullable', 'string', 'max:255'],
        ]);

        $resupply = $this->scopeIwrsQueryForUser($request->user(), ResupplyRequest::query(), 'study_id', 'site_id')
            ->findOrFail($data['resupply_request_id']);

        if ($resupply->status !== 'approved') {
            return back()->withErrors(['resupply_request_id' => 'Only approved requests can be fulfilled.']);
        }

        if ($resupply->fulfillment_shipment_id || $resupply->fulfilled_at) {
            return back()->withErrors(['resupply_request_id' => 'This request has already been fulfilled.']);
        }

        $site = $this->accessibleSitesQuery($request->user())
            ->where('study_id', $resupply->study_id)
            ->findOrFail($resupply->site_id);

        $kits = $this->scopedDrugKitsForUser($request->user())
            ->with('inventory')
            ->where('study_id', $resupply->study_id)
            ->whereIn('id', $data['drug_kit_ids'])
            ->get();

        if ($kits->count() !== count($data['drug_kit_ids'])) {
            return back()->withErrors(['drug_kit_ids' => 'One or more selected kits are not accessible for fulfillment.']);
        }

        $approvedQuantity = (int) ($resupply->approved_quantity ?: 0);
        if ($approvedQuantity < 1) {
            return back()->withErrors(['resupply_request_id' => 'Approved request does not have an approved quantity.']);
        }

        if ($kits->count() > $approvedQuantity) {
            return back()->withErrors(['drug_kit_ids' => 'Selected kits exceed the approved quantity for this request.']);
        }

        foreach ($kits as $kit) {
            if ($kit->status !== 'available') {
                return back()->withErrors(['drug_kit_ids' => "Kit {$kit->kit_number} is not available for fulfillment."]);
            }

            $inventory = $kit->inventory;
            if ($inventory && $inventory->site_id && (int) $inventory->site_id !== (int) $resupply->site_id && ! in_array($inventory->location_type, ['depot', 'warehouse'], true)) {
                return back()->withErrors(['drug_kit_ids' => "Kit {$kit->kit_number} is already located at another site."]);
            }
        }

        DB::transaction(function () use ($resupply, $site, $kits, $data, $request): void {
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
                'created_by_user_id' => $request->user()->id,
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
                'fulfilled_by_user_id' => $request->user()->id,
                'fulfilled_at' => now(),
            ]);

            IwrsAuditTrail::query()->create([
                'event_type' => 'resupply_request_fulfilled',
                'auditable_type' => ResupplyRequest::class,
                'auditable_id' => $resupply->id,
                'study_id' => $resupply->study_id,
                'site_id' => $resupply->site_id,
                'actor_user_id' => $request->user()->id,
                'actor_role' => $request->user()->role,
                'source_system' => 'iwrs',
                'ip_address' => $request->ip(),
                'user_agent' => substr((string) $request->userAgent(), 0, 65535),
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
                'occurred_at' => now(),
            ]);

            IwrsAuditTrail::query()->create([
                'event_type' => 'shipment_created_from_resupply',
                'auditable_type' => Shipment::class,
                'auditable_id' => $shipment->id,
                'study_id' => $shipment->study_id,
                'site_id' => $shipment->site_id,
                'actor_user_id' => $request->user()->id,
                'actor_role' => $request->user()->role,
                'source_system' => 'iwrs',
                'ip_address' => $request->ip(),
                'user_agent' => substr((string) $request->userAgent(), 0, 65535),
                'new_values' => [
                    'shipment_number' => $shipment->shipment_number,
                    'status' => $shipment->status,
                    'resupply_request_id' => $resupply->id,
                    'kit_count' => $kits->count(),
                ],
                'reason' => 'Created from approved resupply request '.$resupply->request_number,
                'occurred_at' => now(),
            ]);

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
                $request->user()
            );
        });

        return back()->with('status', 'Approved resupply request fulfilled and shipment created.');
    }

    public function generateThresholdResupply(Request $request): RedirectResponse
    {
        $user = $request->user();

        $lowStockSites = $this->scopeIwrsQueryForUser($user, KitInventory::query(), 'study_id', 'site_id')
            ->selectRaw('study_id, site_id, count(*) as available_kits')
            ->where('status', 'available')
            ->whereNotNull('site_id')
            ->groupBy('study_id', 'site_id')
            ->havingRaw('count(*) <= 2')
            ->get();

        $created = 0;

        DB::transaction(function () use ($lowStockSites, $user, $request, &$created): void {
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

                IwrsAuditTrail::query()->create([
                    'event_type' => 'resupply_request_threshold_generated',
                    'auditable_type' => ResupplyRequest::class,
                    'auditable_id' => $resupply->id,
                    'study_id' => $resupply->study_id,
                    'site_id' => $resupply->site_id,
                    'actor_user_id' => $user->id,
                    'actor_role' => $user->role,
                    'source_system' => 'iwrs',
                    'ip_address' => $request->ip(),
                    'user_agent' => substr((string) $request->userAgent(), 0, 65535),
                    'new_values' => [
                        'request_number' => $resupply->request_number,
                        'requested_quantity' => $resupply->requested_quantity,
                        'trigger_type' => $resupply->trigger_type,
                        'status' => $resupply->status,
                        'available_kits_at_trigger' => (int) $row->available_kits,
                    ],
                    'reason' => $resupply->reason,
                    'occurred_at' => now(),
                ]);

                $created++;
            }
        });

        return back()->with('status', $created > 0
            ? $created.' threshold-based resupply request(s) created.'
            : 'No new threshold-based resupply requests were needed.');
    }

    public function storeReturn(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kit_assignment_id' => ['required', 'integer'],
            'condition' => ['nullable', 'string', 'max:50'],
            'quantity_returned' => ['nullable', 'integer', 'min:0'],
            'accountability_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $assignment = $this->scopeIwrsQueryForUser($request->user(), KitAssignment::query(), 'study_id', 'site_id')
            ->with('drugKit')
            ->findOrFail($data['kit_assignment_id']);

        if (KitReturn::query()->where('kit_assignment_id', $assignment->id)->exists()) {
            return back()->withErrors(['kit_assignment_id' => 'A return has already been recorded for this assignment.']);
        }

        DB::transaction(function () use ($assignment, $data, $request): void {
            $return = KitReturn::query()->create([
                'kit_assignment_id' => $assignment->id,
                'drug_kit_id' => $assignment->drug_kit_id,
                'return_number' => $this->nextReturnNumber($assignment->study_id),
                'returned_at' => now(),
                'condition' => $data['condition'] ?? 'returned',
                'quantity_returned' => $data['quantity_returned'] ?? 1,
                'accountability_notes' => $data['accountability_notes'] ?? null,
                'received_by_user_id' => $request->user()->id,
            ]);

            $assignment->update(['status' => 'returned']);
            $assignment->drugKit?->update(['status' => 'quarantined']);

            KitInventory::query()->updateOrCreate(
                ['drug_kit_id' => $assignment->drug_kit_id],
                [
                    'study_id' => $assignment->study_id,
                    'site_id' => $assignment->site_id,
                    'location_type' => 'site',
                    'location_name' => 'Returned at site',
                    'status' => 'quarantined',
                    'quarantined_at' => now(),
                    'quarantine_reason' => $data['accountability_notes'] ?? 'Returned kit awaiting accountability review.',
                ],
            );

            $this->queueOperationalNotifications(
                'kit_return_recorded',
                $assignment->study_id,
                $assignment->site_id,
                $assignment->subject_id,
                'IWRS Kit Return Recorded',
                [
                    'assignment_number' => $assignment->assignment_number,
                    'return_number' => $return->return_number,
                    'condition' => $return->condition,
                ],
                $request->user()
            );
        });

        return back()->with('status', 'Kit return recorded.');
    }

    public function storeReplacement(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kit_assignment_id' => ['required', 'integer'],
            'replacement_drug_kit_id' => ['nullable', 'integer'],
            'reason' => ['required', 'string', 'max:2000'],
        ]);

        $assignment = $this->scopeIwrsQueryForUser($request->user(), KitAssignment::query(), 'study_id', 'site_id')
            ->with(['drugKit', 'randomization'])
            ->findOrFail($data['kit_assignment_id']);

        $replacementKit = null;
        if (! empty($data['replacement_drug_kit_id'])) {
            $replacementKit = $this->scopedDrugKitsForUser($request->user())
                ->findOrFail($data['replacement_drug_kit_id']);

            if ((int) $replacementKit->study_id !== (int) $assignment->study_id) {
                return back()->withErrors(['replacement_drug_kit_id' => 'Replacement kit belongs to another study.']);
            }

            if ($replacementKit->status !== 'available') {
                return back()->withErrors(['replacement_drug_kit_id' => 'Replacement kit is not available.']);
            }
        }

        DB::transaction(function () use ($assignment, $replacementKit, $data, $request): void {
            $replacement = ReplacementKitRequest::query()->create([
                'kit_assignment_id' => $assignment->id,
                'replacement_drug_kit_id' => $replacementKit?->id,
                'status' => $replacementKit ? 'approved' : 'pending',
                'reason' => $data['reason'],
                'requested_by_user_id' => $request->user()->id,
                'approved_by_user_id' => $replacementKit ? $request->user()->id : null,
                'approved_at' => $replacementKit ? now() : null,
            ]);

            if ($replacementKit) {
                $replacementKit->update(['status' => 'dispensed']);

                KitInventory::query()->updateOrCreate(
                    ['drug_kit_id' => $replacementKit->id],
                    [
                        'study_id' => $assignment->study_id,
                        'site_id' => $assignment->site_id,
                        'location_type' => 'subject',
                        'location_name' => 'Subject '.$assignment->subject_id,
                        'status' => 'dispensed',
                    ],
                );

                KitAssignment::query()->create([
                    'study_id' => $assignment->study_id,
                    'site_id' => $assignment->site_id,
                    'subject_id' => $assignment->subject_id,
                    'visit_id' => $assignment->visit_id,
                    'randomization_id' => $assignment->randomization_id,
                    'drug_kit_id' => $replacementKit->id,
                    'assignment_number' => $this->nextAssignmentNumber(),
                    'assignment_type' => 'replacement',
                    'status' => 'assigned',
                    'assigned_at' => now(),
                    'assigned_by_user_id' => $request->user()->id,
                    'notes' => 'Replacement for assignment '.$assignment->assignment_number,
                ]);
            }

            $this->queueOperationalNotifications(
                $replacementKit ? 'replacement_kit_assigned' : 'replacement_request_submitted',
                $assignment->study_id,
                $assignment->site_id,
                $assignment->subject_id,
                $replacementKit ? 'IWRS Replacement Kit Assigned' : 'IWRS Replacement Request Submitted',
                [
                    'assignment_number' => $assignment->assignment_number,
                    'replacement_request_id' => $replacement->id,
                    'replacement_kit_number' => $replacementKit?->kit_number,
                    'status' => $replacement->status,
                ],
                $request->user()
            );
        });

        return back()->with('status', $replacementKit ? 'Replacement kit assigned.' : 'Replacement request submitted.');
    }

    public function cancelReplacement(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'replacement_request_id' => ['required', 'integer'],
        ]);

        $replacement = ReplacementKitRequest::query()
            ->whereHas('assignment', fn($query) => $this->scopeIwrsQueryForUser($request->user(), $query, 'study_id', 'site_id'))
            ->with('assignment')
            ->findOrFail($data['replacement_request_id']);

        if ($replacement->status !== 'pending') {
            return back()->withErrors(['replacement_request_id' => 'Only pending replacement requests can be cancelled.']);
        }

        $oldValues = [
            'status' => $replacement->status,
            'reason' => $replacement->reason,
        ];

        $replacement->update(['status' => 'cancelled']);

        IwrsAuditTrail::query()->create([
            'event_type' => 'replacement_request_cancelled',
            'auditable_type' => ReplacementKitRequest::class,
            'auditable_id' => $replacement->id,
            'study_id' => $replacement->assignment?->study_id,
            'site_id' => $replacement->assignment?->site_id,
            'subject_id' => $replacement->assignment?->subject_id,
            'actor_user_id' => $request->user()->id,
            'actor_role' => $request->user()->role,
            'source_system' => 'iwrs',
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 65535),
            'old_values' => $oldValues,
            'new_values' => ['status' => 'cancelled'],
            'reason' => 'Replacement request cancelled before fulfillment.',
            'occurred_at' => now(),
        ]);

        return back()->with('status', 'Pending replacement request cancelled.');
    }

    public function processNotifications(Request $request): RedirectResponse
    {
        $user = $request->user();

        $pending = $this->scopeIwrsQueryForUser($user, IwrsNotificationOutbox::query(), 'study_id', 'site_id')
            ->where('status', 'pending')
            ->orderBy('queued_at')
            ->limit(25)
            ->get();

        $processed = 0;
        $failed = 0;

        foreach ($pending as $notification) {
            $attempts = (int) $notification->attempts + 1;
            $email = trim((string) $notification->recipient_email);

            if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $notification->update([
                    'status' => 'failed',
                    'attempts' => $attempts,
                    'failed_at' => now(),
                    'failure_reason' => 'Recipient email missing or invalid.',
                ]);
                $failed++;
                continue;
            }

            $notification->update([
                'status' => 'sent',
                'attempts' => $attempts,
                'sent_at' => now(),
                'failed_at' => null,
                'failure_reason' => null,
            ]);

            $processed++;
        }

        return back()->with('status', "Notifications processed: {$processed} sent, {$failed} failed.");
    }

    public function retryNotification(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'notification_id' => ['required', 'integer'],
        ]);

        $notification = $this->scopeIwrsQueryForUser($request->user(), IwrsNotificationOutbox::query(), 'study_id', 'site_id')
            ->findOrFail($data['notification_id']);

        $notification->update([
            'status' => 'pending',
            'queued_at' => now(),
            'failed_at' => null,
            'failure_reason' => null,
        ]);

        return back()->with('status', 'Notification moved back to pending for retry.');
    }

    private function nextArmForStudy(int $edcStudyId): ?RandomizationArm
    {
        $arms = RandomizationArm::query()
            ->where('edc_study_id', $edcStudyId)
            ->where('is_active', true)
            ->get();

        if ($arms->isEmpty()) {
            return null;
        }

        $counts = Randomization::query()
            ->select('randomization_arm_id', DB::raw('count(*) as total'))
            ->where('edc_study_id', $edcStudyId)
            ->groupBy('randomization_arm_id')
            ->pluck('total', 'randomization_arm_id');

        return $arms
            ->sortBy(fn (RandomizationArm $arm) => (($counts[$arm->id] ?? 0) + 1) / max(1, $arm->ratio))
            ->first();
    }

    private function validateSubjectForRandomization(EdcSubject $subject): ?string
    {
        $status = strtolower(trim((string) $subject->status));

        if ($status === 'randomized') {
            return 'The EDC subject is already marked randomized.';
        }

        if (in_array($status, ['screen-fail', 'screen_fail', 'screen fail'], true)) {
            return 'Screen-failed subjects cannot be randomized.';
        }

        if (in_array($status, ['withdrawn', 'completed'], true)) {
            return 'Withdrawn or completed subjects cannot be randomized.';
        }

        if (! $subject->enrolled_at) {
            return 'The subject must be enrolled in EDC before IWRS randomization.';
        }

        if (filled($subject->randomization_number)) {
            return 'The subject already has a randomization number in EDC. Please reconcile before randomizing again.';
        }

        $screeningVisit = $this->accessibleVisitsQuery(Auth::user())
            ->where('study_id', $subject->study_id)
            ->where('site_id', $subject->site_id)
            ->where('subject_id', $subject->id)
            ->whereRaw('LOWER(visit_name) like ?', ['%screening%'])
            ->orderByDesc('visit_date')
            ->first();

        if ($screeningVisit && strtolower((string) $screeningVisit->status) !== 'completed') {
            return 'The screening visit must be completed before randomization.';
        }

        return null;
    }

    private function validateSubjectForDispensation(EdcSubject $subject, Randomization $randomization, ?EdcVisit $visit): array
    {
        $status = strtolower(trim((string) $subject->status));

        if ($status !== 'randomized') {
            return ['randomization_id' => 'Only randomized subjects can receive kit dispensation.'];
        }

        if (! filled($subject->randomization_number)) {
            return ['randomization_id' => 'The subject does not have a valid EDC randomization number yet.'];
        }

        if ($visit) {
            $visitStatus = strtolower(trim((string) $visit->status));
            if (! in_array($visitStatus, ['completed', 'in-progress'], true)) {
                return ['visit_id' => 'Only completed or in-progress visits can be used for dispensation.'];
            }

            $visitName = strtolower(trim((string) $visit->visit_name));
            if (str_contains($visitName, 'screening')) {
                return ['visit_id' => 'Screening visits cannot be used for kit dispensation.'];
            }
        }

        $activeAssignment = KitAssignment::query()
            ->where('randomization_id', $randomization->id)
            ->whereIn('status', ['assigned', 'dispensed'])
            ->exists();

        if ($activeAssignment) {
            return ['randomization_id' => 'An active kit assignment already exists for this randomization.'];
        }

        return [];
    }

    private function queueOperationalNotifications(
        string $type,
        ?int $studyId,
        ?int $siteId,
        ?int $subjectId,
        string $subjectLine,
        array $payload,
        ?User $actor = null
    ): void {
        $recipients = $this->notificationRecipientsForScope($studyId, $siteId, $actor);

        foreach ($recipients as $recipient) {
            IwrsNotificationOutbox::query()->create([
                'notification_type' => $type,
                'study_id' => $studyId,
                'site_id' => $siteId,
                'subject_id' => $subjectId,
                'recipient_email' => $recipient->email,
                'recipient_name' => $recipient->name,
                'subject' => $subjectLine,
                'payload' => $payload,
                'status' => 'pending',
                'attempts' => 0,
                'queued_at' => now(),
            ]);
        }
    }

    private function notificationRecipientsForScope(?int $studyId, ?int $siteId, ?User $actor = null): Collection
    {
        $users = User::query()
            ->whereIn('role', ['super-admin', 'admin', 'cra'])
            ->when($studyId, function ($query) use ($studyId): void {
                $query->where(function ($roleQuery) use ($studyId): void {
                    $roleQuery->whereIn('role', ['super-admin', 'admin'])
                        ->orWhereHas('studies', fn ($studyQuery) => $studyQuery->where('study_id', $studyId));
                });
            })
            ->get();

        if ($siteId) {
            $site = EdcSite::query()->find($siteId);
            if ($site?->pi_user_id) {
                $pi = User::query()->find($site->pi_user_id);
                if ($pi) {
                    $users->push($pi);
                }
            }
        }

        if ($actor) {
            $users->push($actor);
        }

        return $users
            ->filter(fn (User $user) => filled($user->email))
            ->unique(fn (User $user) => strtolower((string) $user->email))
            ->values();
    }

    private function nextRandomizationNumber(int $studyId): string
    {
        $settings = IwrsStudySetting::query()->where('study_id', $studyId)->lockForUpdate()->first();

        if ($settings) {
            $prefix = trim((string) $settings->randomization_number_prefix) !== '' ? $settings->randomization_number_prefix : 'R';
            $nextNumber = (int) $settings->randomization_number_next;

            $settings->forceFill([
                'randomization_number_next' => $nextNumber + 1,
            ])->save();

            return $prefix.str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
        }

        $nextId = ((int) Randomization::query()->max('id')) + 1;

        return 'IWRS-'.now()->format('ymd').'-'.str_pad((string) $nextId, 4, '0', STR_PAD_LEFT);
    }

    private function nextShipmentNumber(int $studyId, ?string $siteCode): string
    {
        $nextId = ((int) Shipment::query()->max('id')) + 1;
        $siteToken = preg_replace('/[^A-Za-z0-9]/', '', (string) $siteCode) ?: 'SITE';

        return 'SHIP-'.$studyId.'-'.$siteToken.'-'.str_pad((string) $nextId, 4, '0', STR_PAD_LEFT);
    }

    private function nextAssignmentNumber(): string
    {
        $nextId = ((int) KitAssignment::query()->max('id')) + 1;

        return 'ASN-'.now()->format('ymd').'-'.str_pad((string) $nextId, 4, '0', STR_PAD_LEFT);
    }

    private function nextReturnNumber(int $studyId): string
    {
        $nextId = ((int) KitReturn::query()->max('id')) + 1;

        return 'RET-'.$studyId.'-'.str_pad((string) $nextId, 4, '0', STR_PAD_LEFT);
    }

    private function nextUnblindingEventNumber(int $studyId): string
    {
        $nextId = ((int) UnblindingEvent::query()->max('id')) + 1;

        return 'UNB-'.$studyId.'-'.str_pad((string) $nextId, 4, '0', STR_PAD_LEFT);
    }

    private function nextResupplyRequestNumber(int $studyId, ?string $siteCode): string
    {
        $nextId = ((int) ResupplyRequest::query()->max('id')) + 1;
        $siteToken = preg_replace('/[^A-Za-z0-9]/', '', (string) $siteCode) ?: 'SITE';

        return 'RS-'.$studyId.'-'.$siteToken.'-'.str_pad((string) $nextId, 4, '0', STR_PAD_LEFT);
    }

    private function moveKitToTransit(DrugKit $kit, int $studyId, int $siteId, ?string $siteCode): void
    {
        $kit->update(['status' => 'in_transit']);

        KitInventory::query()->updateOrCreate(
            ['drug_kit_id' => $kit->id],
            [
                'study_id' => $studyId,
                'site_id' => $siteId,
                'location_type' => 'transit',
                'location_name' => $siteCode ?: 'Transit',
                'status' => 'in_transit',
            ],
        );
    }

    private function resolveRandomizationAllocation(EdcSubject $subject): array
    {
        $scheme = RandomizationScheme::query()
            ->where('study_id', $subject->study_id)
            ->whereIn('status', ['approved', 'active', 'draft'])
            ->orderByRaw("case when status = 'approved' then 0 when status = 'active' then 1 else 2 end")
            ->latest('id')
            ->first();

        $stratificationValues = $this->buildStratificationValues($subject, $scheme);
        $stratum = $this->resolveStratum($scheme, $stratificationValues);
        $listEntry = $this->nextListEntry($stratum);
        $arm = $listEntry?->arm;

        if (! $arm) {
            $arm = $this->nextArmForStudy((int) $subject->study_id);
        }

        if (! $arm) {
            throw new ModelNotFoundException('No active randomization arm available for this study.');
        }

        return [
            'scheme' => $scheme,
            'stratum' => $stratum,
            'listEntry' => $listEntry,
            'arm' => $arm,
            'stratification_values' => $stratificationValues,
        ];
    }

    private function buildStratificationValues(EdcSubject $subject, ?RandomizationScheme $scheme): array
    {
        $values = ['site_id' => (int) $subject->site_id];

        foreach ((array) ($scheme?->stratification_factors ?? []) as $factor) {
            if (is_string($factor) && $factor !== '' && ! array_key_exists($factor, $values)) {
                $values[$factor] = data_get($subject, $factor);
            }
        }

        return $values;
    }

    private function resolveStratum(?RandomizationScheme $scheme, array $stratificationValues): ?RandomizationStratum
    {
        if (! $scheme) {
            return null;
        }

        $stratumKey = $this->stratumKeyForValues($scheme, $stratificationValues);

        $query = RandomizationStratum::query()
            ->where('randomization_scheme_id', $scheme->id)
            ->where('is_active', true)
            ->orderBy('id');

        if ($stratumKey !== null) {
            $fallbackKeys = [];

            if (isset($stratificationValues['site_id'])) {
                $fallbackKeys[] = 'site:'.$stratificationValues['site_id'];
            }

            $query->whereIn('stratum_key', array_unique(array_filter([$stratumKey, ...$fallbackKeys])));
        }

        return $query->first();
    }

    private function stratumKeyForValues(RandomizationScheme $scheme, array $stratificationValues): ?string
    {
        $factors = array_values(array_filter((array) ($scheme->stratification_factors ?? []), fn ($value) => is_string($value) && $value !== ''));

        if ($factors === []) {
            return null;
        }

        $parts = [];
        foreach ($factors as $factor) {
            $value = $stratificationValues[$factor] ?? null;
            $parts[] = $factor.':'.$value;
        }

        return implode('|', $parts);
    }

    private function nextListEntry(?RandomizationStratum $stratum): ?RandomizationListEntry
    {
        if (! $stratum) {
            return null;
        }

        return RandomizationListEntry::query()
            ->whereHas('block', function ($query) use ($stratum): void {
                $query->where('randomization_stratum_id', $stratum->id)
                    ->whereIn('status', ['open', 'active']);
            })
            ->where('is_allocated', false)
            ->orderBy(
                RandomizationBlock::query()
                    ->select('block_number')
                    ->whereColumn('randomization_blocks.id', 'randomization_list_entries.randomization_block_id')
                    ->limit(1)
            )
            ->orderBy('sequence_number')
            ->with('arm')
            ->lockForUpdate()
            ->first();
    }

    private function scopedDrugKitsForUser($user)
    {
        return $this->scopeIwrsQueryForUser($user, DrugKit::query(), 'study_id', null);
    }

    private function accessibleVisitsQuery($user)
    {
        $query = EdcVisit::query()->orderByDesc('id');

        if ($user->isSuperAdmin() || $user->isGlobalOperationsRole()) {
            return $query;
        }

        $query->whereIn('study_id', $this->accessibleStudyIdsQuery($user));

        if ($user->isPiLikeRole()) {
            $query->whereIn('site_id', $this->accessibleSitesQuery($user)->select('sites.id'));
        }

        return $query;
    }
}
