<?php

namespace App\Http\Controllers\Iwrs;

use App\Http\Controllers\Concerns\ResolvesIwrsAccess;
use App\Http\Controllers\Controller;
use App\Models\DrugKit;
use App\Models\Edc\EdcSite;
use App\Models\Edc\EdcStudy;
use App\Models\Edc\EdcSubject;
use App\Models\Edc\EdcVisit;
use App\Models\IwrsAuditTrail;
use App\Models\IwrsNotificationOutbox;
use App\Models\Kit;
use App\Models\KitAssignment;
use App\Models\KitInventory;
use App\Models\KitReturn;
use App\Models\Randomization;
use App\Models\RandomizationArm;
use App\Models\RandomizationScheme;
use App\Models\ReplacementKitRequest;
use App\Models\ResupplyRequest;
use App\Models\Shipment;
use App\Models\ShipmentItem;
use App\Models\UnblindingEvent;
use App\Models\User;
use App\Services\Iwrs\Workflow\NotificationWorkflowService;
use App\Services\Iwrs\Workflow\ShipmentWorkflowService;
use App\Services\Iwrs\Workflow\StudySetupWorkflowService;
use App\Services\Iwrs\Workflow\SubjectWorkflowService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DashboardController extends Controller
{
    use ResolvesIwrsAccess;

    public function __construct(
        private readonly StudySetupWorkflowService $studySetupWorkflow,
        private readonly ShipmentWorkflowService $shipmentWorkflow,
        private readonly NotificationWorkflowService $notificationWorkflow,
        private readonly SubjectWorkflowService $subjectWorkflow,
    ) {}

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
        } elseif ($user->role === User::ROLE_SITE_COORDINATOR) {
            $dashboardMode = 'site-coordinator';

            $visitQuery = EdcVisit::query()
                ->whereIn('study_id', $this->accessibleStudyIdsQuery($user));

            if ($user->isPiLikeRole()) {
                $visitQuery->whereIn('site_id', $this->accessibleSitesQuery($user)->select('sites.id'));
            }

            $randomizationQuery = $this->scopeIwrsQueryForUser($user, Randomization::query(), 'edc_study_id', 'edc_site_id');
            $assignmentQuery = $this->scopeIwrsQueryForUser($user, KitAssignment::query(), 'study_id', 'site_id');
            $inventoryQuery = $this->scopeIwrsQueryForUser($user, KitInventory::query(), 'study_id', 'site_id');
            $shipmentQuery = $this->scopeIwrsQueryForUser($user, Shipment::query(), 'study_id', 'site_id');

            $assignedKitIds = (clone $assignmentQuery)->select('id');

            $summary = [
                ['label' => 'Assigned Studies', 'value' => $studies->count()],
                ['label' => 'Assigned Sites', 'value' => $sites->count()],
                ['label' => 'Active Subjects', 'value' => $subjects->whereNotIn('status', ['completed', 'withdrawn'])->count()],
                ['label' => 'Pending Visits', 'value' => (clone $visitQuery)->whereIn('status', ['scheduled', 'in-progress'])->count()],
                ['label' => 'Awaiting Dispense', 'value' => (clone $randomizationQuery)->whereNull('dispensed_at')->count()],
                ['label' => 'Available Kits', 'value' => (clone $inventoryQuery)->where('status', 'available')->count()],
                ['label' => 'Returns Due', 'value' => (clone $assignmentQuery)->whereIn('status', ['assigned', 'dispensed'])->whereNotIn('id', KitReturn::query()->select('kit_assignment_id'))->count()],
                ['label' => 'Open Shipments', 'value' => (clone $shipmentQuery)->whereIn('status', ['pending', 'shipped', 'received'])->count()],
            ];

            $pendingVisits = (clone $visitQuery)
                ->with('subject')
                ->whereIn('status', ['scheduled', 'in-progress'])
                ->orderBy('visit_date')
                ->limit(10)
                ->get()
                ->map(fn (EdcVisit $visit) => [
                    'visit_name' => $visit->visit_name,
                    'study_label' => $studyNames[$visit->study_id] ?? ('Study '.$visit->study_id),
                    'site_label' => $siteNames[$visit->site_id] ?? ('Site '.$visit->site_id),
                    'subject_label' => $subjectNames[$visit->subject_id] ?? trim(($visit->subject?->subject_code ?: 'Subject').' - '.($visit->subject?->initials ?: $visit->subject_id)),
                    'visit_date' => optional($visit->visit_date)?->format('d M Y'),
                    'status' => unslugify((string) $visit->status),
                ]);

            $dispensationQueue = (clone $randomizationQuery)
                ->whereNull('dispensed_at')
                ->latest('randomized_at')
                ->limit(10)
                ->get()
                ->map(fn (Randomization $randomization) => [
                    'randomization_number' => $randomization->randomization_number,
                    'study_label' => $studyNames[$randomization->edc_study_id] ?? ('Study '.$randomization->edc_study_id),
                    'site_label' => $siteNames[$randomization->edc_site_id] ?? ('Site '.$randomization->edc_site_id),
                    'subject_label' => $subjectNames[$randomization->edc_subject_id] ?? ('Subject '.$randomization->edc_subject_id),
                    'randomized_at' => optional($randomization->randomized_at)?->format('d M Y H:i'),
                ]);

            $recentDispensations = (clone $assignmentQuery)
                ->with('drugKit')
                ->latest('assigned_at')
                ->limit(10)
                ->get()
                ->map(fn (KitAssignment $assignment) => [
                    'assignment_number' => $assignment->assignment_number,
                    'kit_number' => $assignment->drugKit?->kit_number ?? 'Kit',
                    'study_label' => $studyNames[$assignment->study_id] ?? ('Study '.$assignment->study_id),
                    'site_label' => $siteNames[$assignment->site_id] ?? ('Site '.$assignment->site_id),
                    'subject_label' => $subjectNames[$assignment->subject_id] ?? ('Subject '.$assignment->subject_id),
                    'assigned_at' => optional($assignment->assigned_at)?->format('d M Y H:i'),
                    'status' => unslugify((string) $assignment->status),
                ]);

            $siteInventorySummary = (clone $inventoryQuery)
                ->select(
                    'study_id',
                    'site_id',
                    DB::raw('SUM(CASE WHEN status = "available" THEN 1 ELSE 0 END) as available_kits'),
                    DB::raw('SUM(CASE WHEN status = "quarantined" THEN 1 ELSE 0 END) as quarantined_kits'),
                    DB::raw('SUM(CASE WHEN status IN ("damaged", "expired", "lost") THEN 1 ELSE 0 END) as exception_kits')
                )
                ->whereNotNull('site_id')
                ->groupBy('study_id', 'site_id')
                ->orderBy('study_id')
                ->orderBy('site_id')
                ->get()
                ->map(fn ($row) => [
                    'study_label' => $studyNames[$row->study_id] ?? ('Study '.$row->study_id),
                    'site_label' => $siteNames[$row->site_id] ?? ('Site '.$row->site_id),
                    'available_kits' => (int) $row->available_kits,
                    'quarantined_kits' => (int) $row->quarantined_kits,
                    'exception_kits' => (int) $row->exception_kits,
                ]);

            $returnFollowUp = (clone $assignmentQuery)
                ->with('drugKit')
                ->whereIn('status', ['assigned', 'dispensed'])
                ->whereNotIn('id', KitReturn::query()->select('kit_assignment_id'))
                ->latest('assigned_at')
                ->limit(10)
                ->get()
                ->map(fn (KitAssignment $assignment) => [
                    'assignment_number' => $assignment->assignment_number,
                    'kit_number' => $assignment->drugKit?->kit_number ?? 'Kit',
                    'subject_label' => $subjectNames[$assignment->subject_id] ?? ('Subject '.$assignment->subject_id),
                    'assigned_at' => optional($assignment->assigned_at)?->format('d M Y H:i'),
                    'status' => unslugify((string) $assignment->status),
                ]);

            $replacementFollowUp = ReplacementKitRequest::query()
                ->whereIn('kit_assignment_id', $assignedKitIds)
                ->where('status', 'pending')
                ->with('assignment.drugKit')
                ->latest()
                ->limit(10)
                ->get()
                ->map(fn (ReplacementKitRequest $request) => [
                    'assignment_number' => $request->assignment?->assignment_number ?? 'Assignment',
                    'kit_number' => $request->assignment?->drugKit?->kit_number ?? 'Kit',
                    'subject_label' => $request->assignment ? ($subjectNames[$request->assignment->subject_id] ?? ('Subject '.$request->assignment->subject_id)) : 'Subject',
                    'reason' => $request->reason,
                    'created_at' => optional($request->created_at)?->format('d M Y H:i'),
                ]);

            $openShipments = (clone $shipmentQuery)
                ->whereIn('status', ['pending', 'shipped', 'received'])
                ->orderByDesc('shipped_at')
                ->limit(10)
                ->get()
                ->map(fn (Shipment $shipment) => [
                    'shipment_number' => $shipment->shipment_number,
                    'study_label' => $studyNames[$shipment->study_id] ?? ('Study '.$shipment->study_id),
                    'site_label' => $siteNames[$shipment->site_id] ?? ($shipment->to_location ?: 'Site'),
                    'status' => unslugify((string) $shipment->status),
                    'shipped_at' => optional($shipment->shipped_at)?->format('d M Y H:i'),
                    'received_at' => optional($shipment->received_at)?->format('d M Y H:i'),
                ]);

            $dashboardContext = compact('summary', 'pendingVisits', 'dispensationQueue', 'recentDispensations', 'siteInventorySummary', 'returnFollowUp', 'replacementFollowUp', 'openShipments');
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
            'randomization_arm_id' => ['nullable', 'integer'],
            'edc_study_id' => ['required', 'integer'],
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:50'],
            'blinded_label' => ['nullable', 'string', 'max:255'],
            'ratio' => ['required', 'integer', 'min:1', 'max:20'],
        ]);

        $this->studySetupWorkflow->storeArm($request->user(), $data);

        return redirect()->route('iwrs.modules.treatment-arms')->with('status', 'Treatment arm saved.');
    }

    public function deactivateArm(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'randomization_arm_id' => ['required', 'integer'],
        ]);

        $this->studySetupWorkflow->deactivateArm(
            $request->user(),
            $data['randomization_arm_id'],
            $request->ip(),
            $request->userAgent()
        );

        return back()->with('status', 'Treatment arm deactivated.');
    }

    public function deleteArm(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'randomization_arm_id' => ['required', 'integer'],
        ]);

        $this->studySetupWorkflow->deleteArm(
            $request->user(),
            $data['randomization_arm_id'],
            $request->ip(),
            $request->userAgent()
        );

        return back()->with('status', 'Unused treatment arm deleted.');
    }

    public function deactivateScheme(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'randomization_scheme_id' => ['required', 'integer'],
        ]);

        $this->studySetupWorkflow->deactivateScheme(
            $request->user(),
            $data['randomization_scheme_id'],
            $request->ip(),
            $request->userAgent()
        );

        return back()->with('status', 'Randomization scheme deactivated.');
    }

    public function storeKit(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kit_id' => ['nullable', 'integer'],
            'edc_study_id' => ['required', 'integer'],
            'edc_site_id' => ['nullable', 'integer'],
            'randomization_arm_id' => ['nullable', 'integer', 'exists:randomization_arms,id'],
            'kit_number' => [
                'required',
                'string',
                'max:100',
                Rule::unique('kits', 'kit_number')->ignore($request->input('kit_id')),
            ],
            'expires_at' => ['nullable', 'date'],
        ]);

        $kit = null;
        if (! empty($data['kit_id'])) {
            $kit = $this->scopeIwrsQueryForUser($request->user(), Kit::query(), 'edc_study_id', 'edc_site_id')
                ->findOrFail($data['kit_id']);
        }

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

        DB::transaction(function () use ($data, $kit): void {
            $legacyKit = $kit;

            if ($legacyKit) {
                $legacyKit->update([
                    'edc_study_id' => $data['edc_study_id'],
                    'edc_site_id' => $data['edc_site_id'] ?? null,
                    'randomization_arm_id' => $data['randomization_arm_id'] ?? null,
                    'kit_number' => $data['kit_number'],
                    'expires_at' => $data['expires_at'] ?? null,
                ]);
            } else {
                $legacyKit = Kit::query()->create($data + ['status' => 'available']);
            }

            $drugKit = DrugKit::query()->updateOrCreate(
                ['kit_number' => $data['kit_number']],
                [
                    'study_id' => $data['edc_study_id'],
                    'randomization_arm_id' => $data['randomization_arm_id'] ?? null,
                    'kit_type' => 'treatment',
                    'status' => $legacyKit->status ?? 'available',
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

        return redirect()->route('iwrs.modules.drug-supply.kits')->with('status', $kit ? 'Kit updated successfully.' : 'Kit added to IWRS inventory.');
    }

    public function deleteKit(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kit_id' => ['required', 'integer'],
        ]);

        $kit = $this->scopeIwrsQueryForUser($request->user(), Kit::query(), 'edc_study_id', 'edc_site_id')
            ->findOrFail($data['kit_id']);

        $drugKit = DrugKit::query()->where('kit_number', $kit->kit_number)->first();

        $hasUsage = Randomization::query()->where('kit_id', $kit->id)->exists()
            || ($drugKit && (
                KitAssignment::query()->where('drug_kit_id', $drugKit->id)->exists()
                || ShipmentItem::query()->where('drug_kit_id', $drugKit->id)->exists()
                || KitReturn::query()->where('drug_kit_id', $drugKit->id)->exists()
            ));

        if ($hasUsage) {
            return back()->withErrors(['kit_id' => 'This kit is already used in operational records and cannot be deleted.']);
        }

        DB::transaction(function () use ($kit, $drugKit, $request): void {
            $oldValues = [
                'kit_number' => $kit->kit_number,
                'study_id' => $kit->edc_study_id,
                'site_id' => $kit->edc_site_id,
                'status' => $kit->status,
                'expires_at' => optional($kit->expires_at)?->toDateString(),
            ];

            if ($drugKit) {
                KitInventory::query()->where('drug_kit_id', $drugKit->id)->delete();
                $drugKit->delete();
            }

            $kitId = $kit->id;
            $studyId = $kit->edc_study_id;
            $siteId = $kit->edc_site_id;
            $kit->delete();

            IwrsAuditTrail::query()->create([
                'event_type' => 'kit_deleted',
                'auditable_type' => Kit::class,
                'auditable_id' => $kitId,
                'study_id' => $studyId,
                'site_id' => $siteId,
                'actor_user_id' => $request->user()->id,
                'actor_role' => $request->user()->role,
                'source_system' => 'iwrs',
                'ip_address' => $request->ip(),
                'user_agent' => substr((string) $request->userAgent(), 0, 65535),
                'old_values' => $oldValues,
                'reason' => 'Unused kit deleted from master inventory.',
                'occurred_at' => now(),
            ]);
        });

        return redirect()->route('iwrs.modules.drug-supply.kits')->with('status', 'Unused kit deleted.');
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

        return redirect()->route('iwrs.modules.drug-supply.inventory')->with('status', 'Inventory action applied successfully.');
    }

    public function randomize(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'edc_subject_id' => ['required', 'integer'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        try {
            $this->subjectWorkflow->randomize($request->user(), $data);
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

        $this->subjectWorkflow->dispense($request->user(), $data);

        return back()->with('status', 'Kit dispensed.');
    }

    public function storeUnblinding(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'randomization_id' => ['required', 'integer'],
            'reason' => ['required', 'string', 'max:3000'],
            'medical_necessity_confirmation' => ['required', 'in:confirmed'],
        ]);

        $this->subjectWorkflow->storeUnblinding(
            $request->user(),
            $data,
            $request->ip(),
            $request->userAgent()
        );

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

        $this->shipmentWorkflow->storeShipment($request->user(), $data, $request->ip(), $request->userAgent());

        return back()->with('status', $data['shipment_mode'] === 'ship_now'
            ? 'Shipment created and kits moved to in-transit.'
            : 'Shipment saved as draft.');
    }

    public function dispatchDraftShipment(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'shipment_id' => ['required', 'integer'],
        ]);

        $this->shipmentWorkflow->dispatchDraftShipment(
            $request->user(),
            $data['shipment_id'],
            $request->ip(),
            $request->userAgent()
        );

        return back()->with('status', 'Draft shipment dispatched and kits moved to in-transit.');
    }

    public function receiveShipment(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'shipment_id' => ['required', 'integer'],
        ]);

        $this->shipmentWorkflow->receiveShipment(
            $request->user(),
            $data['shipment_id'],
            $request->ip(),
            $request->userAgent()
        );

        return back()->with('status', 'Shipment marked as received and kit inventory updated.');
    }

    public function acknowledgeShipment(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'shipment_id' => ['required', 'integer'],
            'acknowledgment_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $this->shipmentWorkflow->acknowledgeShipment(
            $request->user(),
            $data['shipment_id'],
            $data['acknowledgment_notes'] ?? null,
            $request->ip(),
            $request->userAgent()
        );

        return back()->with('status', 'Shipment acknowledged and added to the audit trail.');
    }

    public function deleteShipment(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'shipment_id' => ['required', 'integer'],
        ]);

        $this->shipmentWorkflow->deleteShipment(
            $request->user(),
            $data['shipment_id'],
            $request->ip(),
            $request->userAgent()
        );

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

        $this->shipmentWorkflow->storeResupplyRequest($request->user(), $data, $request->ip(), $request->userAgent());

        return back()->with('status', 'Resupply request created.');
    }

    public function approveResupplyRequest(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'resupply_request_id' => ['required', 'integer'],
            'approved_quantity' => ['required', 'integer', 'min:1', 'max:999'],
        ]);

        $this->shipmentWorkflow->approveResupplyRequest(
            $request->user(),
            $data['resupply_request_id'],
            $data['approved_quantity'],
            $request->ip(),
            $request->userAgent()
        );

        return back()->with('status', 'Resupply request approved.');
    }

    public function deleteResupplyRequest(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'resupply_request_id' => ['required', 'integer'],
        ]);

        $this->shipmentWorkflow->deleteResupplyRequest(
            $request->user(),
            $data['resupply_request_id'],
            $request->ip(),
            $request->userAgent()
        );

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

        $this->shipmentWorkflow->fulfillResupplyRequest($request->user(), $data, $request->ip(), $request->userAgent());

        return back()->with('status', 'Approved resupply request fulfilled and shipment created.');
    }

    public function generateThresholdResupply(Request $request): RedirectResponse
    {
        $created = $this->shipmentWorkflow->generateThresholdResupply(
            $request->user(),
            $request->ip(),
            $request->userAgent()
        );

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

        $this->subjectWorkflow->storeReturn($request->user(), $data);

        return back()->with('status', 'Kit return recorded.');
    }

    public function storeReplacement(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kit_assignment_id' => ['required', 'integer'],
            'replacement_drug_kit_id' => ['nullable', 'integer'],
            'reason' => ['required', 'string', 'max:2000'],
        ]);

        $assigned = $this->subjectWorkflow->storeReplacement($request->user(), $data);

        return back()->with('status', $assigned ? 'Replacement kit assigned.' : 'Replacement request submitted.');
    }

    public function cancelReplacement(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'replacement_request_id' => ['required', 'integer'],
        ]);

        $this->subjectWorkflow->cancelReplacement(
            $request->user(),
            $data['replacement_request_id'],
            $request->ip(),
            $request->userAgent()
        );

        return back()->with('status', 'Pending replacement request cancelled.');
    }

    public function processNotifications(Request $request): RedirectResponse
    {
        ['processed' => $processed, 'failed' => $failed] = $this->notificationWorkflow->processPending($request->user());

        return back()->with('status', "Notifications processed: {$processed} sent, {$failed} failed.");
    }

    public function retryNotification(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'notification_id' => ['required', 'integer'],
        ]);

        $this->notificationWorkflow->retry($request->user(), $data['notification_id']);

        return back()->with('status', 'Notification moved back to pending for retry.');
    }
}
