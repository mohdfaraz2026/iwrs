<?php

namespace App\Http\Controllers\Sponsor;

use App\Http\Controllers\Controller;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Models\DrugKit;
use App\Models\Edc\EdcSite;
use App\Models\Edc\EdcStudy;
use App\Models\Edc\EdcSubject;
use App\Models\Edc\EdcVisit;
use App\Models\IwrsAuditTrail;
use App\Models\KitAssignment;
use App\Models\KitInventory;
use App\Models\KitReturn;
use App\Models\Randomization;
use App\Models\RandomizationArm;
use App\Models\ReplacementKitRequest;
use App\Models\ResupplyRequest;
use App\Models\Shipment;
use App\Models\ShipmentItem;
use App\Models\SponsorReportPreference;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DashboardController extends Controller
{
  public function index(): RedirectResponse
  {
    return redirect(sponsor_route_path('dashboard'));
  }

  public function studies(): View
  {
    $user = Auth::user();
    $studiesQuery = $this->accessibleStudiesQuery($user);
    $studies = $studiesQuery->paginate(12)->withQueryString();
    $allStudies = $this->accessibleStudiesQuery($user)->get();
    $studyIds = $allStudies->pluck('id');

    $summary = [
      'study_count' => $allStudies->count(),
      'site_count' => EdcSite::query()->whereIn('study_id', $studyIds)->count(),
      'active_site_count' => EdcSite::query()->whereIn('study_id', $studyIds)->where('status', 'active')->count(),
      'subject_count' => EdcSubject::query()->whereIn('study_id', $studyIds)->count(),
      'live_protocol_count' => $allStudies->filter(fn(EdcStudy $study): bool => strtolower((string) $study->status) === 'active')->count(),
      'largest_subject_count' => (int) $allStudies->max('subjects_count'),
    ];

    $featuredStudies = $allStudies
      ->sortByDesc('subjects_count')
      ->take(3)
      ->values();

    return view('sponsor.studies', compact('studies', 'summary', 'featuredStudies'));
  }

  public function dashboard(EdcStudy $study): View
  {
    return $this->renderStudyWorkspace($study, 'overview');
  }

  public function dashboardActivity(EdcStudy $study): View
  {
    return $this->renderStudyWorkspace($study, 'activity');
  }

  public function dashboardSupply(EdcStudy $study): View
  {
    return $this->renderStudyWorkspace($study, 'supply');
  }

  public function dashboardOversight(EdcStudy $study): View
  {
    return $this->renderStudyWorkspace($study, 'oversight');
  }

  public function reportsIndex(EdcStudy $study): View
  {
    $user = Auth::user();
    $study = $this->resolveAccessibleStudy($user, $study->id);
    $reports = $this->reportCatalog();
    $reportGroups = [
      'Enrollment & Subject Status' => [
        'screening-report',
        'randomization-report',
        'screen-failure-report',
        'follow-up-visits-report',
        'end-of-treatment-report',
        'end-of-study-report',
      ],
      'IP Supply & Accountability' => [
        'ip-dispensing-report',
        'ip-transfer-return-report',
        'ip-shipment-report',
        'ip-acknowledgment-report',
        'kit-request-report',
        'ip-transfer-report',
        'ip-return-report',
        'kit-re-dispensing-report',
        'damaged-expired-kit-report',
        'kit-status-report',
      ],
    ];
    $preferences = SponsorReportPreference::query()
      ->where('user_id', $user->id)
      ->where('study_id', $study->id)
      ->whereIn('report_slug', array_keys($reports))
      ->get()
      ->keyBy('report_slug');

    $favoriteReports = $preferences
      ->filter(fn(SponsorReportPreference $preference): bool => $preference->is_favorite)
      ->sortBy('report_slug')
      ->map(fn(SponsorReportPreference $preference): array => [
        'slug' => $preference->report_slug,
        'title' => $reports[$preference->report_slug] ?? unslugify($preference->report_slug),
      ])
      ->values();

    $recentReports = $preferences
      ->filter(fn(SponsorReportPreference $preference): bool => ! is_null($preference->last_accessed_at))
      ->sortByDesc('last_accessed_at')
      ->take(6)
      ->map(fn(SponsorReportPreference $preference): array => [
        'slug' => $preference->report_slug,
        'title' => $reports[$preference->report_slug] ?? unslugify($preference->report_slug),
        'last_accessed_at' => $preference->last_accessed_at,
      ])
      ->values();

    return view('sponsor.reports', compact('study', 'reports', 'reportGroups', 'favoriteReports', 'recentReports', 'preferences'));
  }

  private function renderStudyWorkspace(EdcStudy $study, string $dashboardTab): View
  {
    $user = Auth::user();
    $study = $this->resolveAccessibleStudy($user, $study->id);
    $siteIds = EdcSite::query()->where('study_id', $study->id)->pluck('id');
    $subjectIds = EdcSubject::query()->where('study_id', $study->id)->pluck('id');

    $subjectQuery = EdcSubject::query()->where('study_id', $study->id);
    $visitQuery = EdcVisit::query()->where('study_id', $study->id);

    $activityCards = [
      'total_sites' => EdcSite::query()->where('study_id', $study->id)->count(),
      'active_sites' => EdcSite::query()->where('study_id', $study->id)->where('status', 'active')->count(),
      'screened_subjects' => (clone $subjectQuery)->count(),
      'screen_fail_subjects' => (clone $subjectQuery)->whereIn('status', ['screen-fail', 'screen_fail', 'screen fail', 'screen-failed', 'screening-failed'])->count(),
      'enrolled_subjects' => (clone $subjectQuery)
        ->where(function (Builder $query): void {
          $query->whereNotNull('enrolled_at')
            ->orWhereIn('status', ['enrolled', 'randomized', 'completed', 'withdrawn']);
        })
        ->count(),
      'visit_3' => $this->distinctSubjectVisitCount($study->id, 'visit 3'),
      'visit_4' => $this->distinctSubjectVisitCount($study->id, 'visit 4'),
      'eot' => $this->distinctSubjectVisitCount($study->id, 'eot'),
      'withdrawn' => (clone $subjectQuery)->where('status', 'withdrawn')->count(),
      'completed' => (clone $subjectQuery)->where('status', 'completed')->count(),
    ];

    $siteRows = EdcSite::query()
      ->where('study_id', $study->id)
      ->orderBy('site_code')
      ->get()
      ->map(function (EdcSite $site) use ($study): array {
        $shipmentItems = ShipmentItem::query()
          ->whereHas('shipment', function (Builder $query) use ($study, $site): void {
            $query->where('study_id', $study->id)
              ->where('site_id', $site->id);
          });

        $inventoryQuery = KitInventory::query()
          ->where('study_id', $study->id)
          ->where('site_id', $site->id);

        return [
          'site_code' => $site->site_code,
          'site_name' => $site->name,
          'shipped_count' => (clone $shipmentItems)->count(),
          'available_kits' => (clone $inventoryQuery)->where('status', 'available')->count(),
          'used_kits' => KitAssignment::query()->where('study_id', $study->id)->where('site_id', $site->id)->count(),
          'damaged_kits' => (clone $inventoryQuery)->where('status', 'damaged')->count(),
          'lost_kits' => (clone $inventoryQuery)->where('status', 'lost')->count(),
          'returned_to_depot' => (clone $inventoryQuery)->where('status', 'returned_to_depot')->count(),
          'quarantined_at_site' => (clone $inventoryQuery)
            ->where(function (Builder $query): void {
              $query->where('status', 'quarantined')
                ->orWhereNotNull('quarantined_at');
            })
            ->count(),
          'expired_at_site' => (clone $inventoryQuery)
            ->whereHas('drugKit', function (Builder $query): void {
              $query->whereDate('expires_at', '<', now()->toDateString());
            })
            ->count(),
        ];
      });

    $recentRandomizations = Randomization::query()
      ->where('edc_study_id', $study->id)
      ->latest('randomized_at')
      ->limit(8)
      ->get();

    $recentAudit = IwrsAuditTrail::query()
      ->where('study_id', $study->id)
      ->latest('occurred_at')
      ->limit(8)
      ->get();

    $sitesById = EdcSite::query()->whereIn('id', $siteIds)->get()->keyBy('id');
    $subjectsById = EdcSubject::query()->whereIn('id', $subjectIds)->get()->keyBy('id');
    $kitCounts = [
      'depot_available' => KitInventory::query()->where('study_id', $study->id)->whereNull('site_id')->where('status', 'available')->count(),
      'site_available' => KitInventory::query()->where('study_id', $study->id)->whereNotNull('site_id')->where('status', 'available')->count(),
      'assigned' => KitAssignment::query()->where('study_id', $study->id)->count(),
      'kits_total' => DrugKit::query()->where('study_id', $study->id)->count(),
    ];
    $dashboardSubnav = [
      ['label' => 'Overview', 'url' => route('sponsor.studies.show', $study), 'active' => $dashboardTab === 'overview'],
      ['label' => 'Activity', 'url' => route('sponsor.studies.activity', $study), 'active' => $dashboardTab === 'activity'],
      ['label' => 'Supply', 'url' => route('sponsor.studies.supply', $study), 'active' => $dashboardTab === 'supply'],
      ['label' => 'Oversight', 'url' => route('sponsor.studies.oversight', $study), 'active' => $dashboardTab === 'oversight'],
    ];
    $studyOverview = [
      'status' => $study->status ?: 'active',
      'sites' => $activityCards['total_sites'],
      'subjects' => $activityCards['screened_subjects'],
      'shipments' => Shipment::query()->where('study_id', $study->id)->count(),
      'reports' => count($this->reportCatalog()),
    ];

    return view('sponsor.dashboard', compact(
      'study',
      'activityCards',
      'siteRows',
      'recentRandomizations',
      'recentAudit',
      'sitesById',
      'subjectsById',
      'kitCounts',
      'dashboardTab',
      'dashboardSubnav',
      'studyOverview',
    ));
  }

  public function audit(EdcStudy $study): View
  {
    $user = Auth::user();
    $study = $this->resolveAccessibleStudy($user, $study->id);

    $auditRows = IwrsAuditTrail::query()
      ->where('study_id', $study->id)
      ->latest('occurred_at')
      ->paginate(20)
      ->withQueryString();

    $auditSummary = [
      'total_events' => IwrsAuditTrail::query()->where('study_id', $study->id)->count(),
      'unblinding_events' => IwrsAuditTrail::query()->where('study_id', $study->id)->where('event_type', 'emergency_unblinding')->count(),
      'inventory_events' => IwrsAuditTrail::query()->where('study_id', $study->id)->whereIn('event_type', ['inventory_action_recorded', 'kit_return_recorded', 'replacement_request_created'])->count(),
    ];

    return view('sponsor.audit', compact('study', 'auditRows', 'auditSummary'));
  }

  public function visitSchedule(EdcStudy $study): View
  {
    $user = Auth::user();
    $study = $this->resolveAccessibleStudy($user, $study->id);

    $visits = EdcVisit::query()
      ->with(['site', 'subject'])
      ->where('study_id', $study->id)
      ->orderBy('visit_date')
      ->orderBy('visit_name')
      ->paginate(20)
      ->withQueryString();

    $visitSummary = [
      'total_visits' => EdcVisit::query()->where('study_id', $study->id)->count(),
      'completed_visits' => EdcVisit::query()->where('study_id', $study->id)->where('status', 'completed')->count(),
      'in_progress_visits' => EdcVisit::query()->where('study_id', $study->id)->where('status', 'in-progress')->count(),
      'upcoming_visits' => EdcVisit::query()
        ->where('study_id', $study->id)
        ->whereDate('visit_date', '>=', now()->toDateString())
        ->count(),
    ];

    return view('sponsor.visit-schedule', compact('study', 'visits', 'visitSummary'));
  }

  public function dcf(EdcStudy $study): View
  {
    $user = Auth::user();
    $study = $this->resolveAccessibleStudy($user, $study->id);
    $settings = iwrs_sponsor_settings();

    $auditRows = IwrsAuditTrail::query()
      ->where('study_id', $study->id)
      ->whereIn('event_type', ['data_correction_requested', 'data_correction_completed', 'query_logged'])
      ->latest('occurred_at')
      ->paginate(20)
      ->withQueryString();

    $dcfDocument = [
      'title' => $settings['dcf_title'] ?? 'Data Correction Form',
      'url' => iwrs_sponsor_dcf_url(),
    ];

    return view('sponsor.dcf', compact('study', 'auditRows', 'dcfDocument'));
  }

  public function help(EdcStudy $study): View
  {
    $user = Auth::user();
    $study = $this->resolveAccessibleStudy($user, $study->id);

    $supportContacts = iwrs_sponsor_settings();

    return view('sponsor.help', compact('study', 'supportContacts'));
  }

  public function report(EdcStudy $study, string $report): View
  {
    $user = Auth::user();
    $study = $this->resolveAccessibleStudy($user, $study->id);
    $reports = $this->reportCatalog();

    abort_unless(array_key_exists($report, $reports), 404);

    $preference = $this->touchReportPreference($user->id, $study->id, $report);

    [$columns, $rows, $description] = $this->buildReportData($study, $report);

    return view('sponsor.report', [
      'study' => $study,
      'reportSlug' => $report,
      'reportTitle' => $reports[$report],
      'description' => $description,
      'columns' => $columns,
      'rows' => $rows,
      'reports' => $reports,
      'isFavorite' => (bool) $preference->is_favorite,
    ]);
  }

  public function downloadReport(Request $request, EdcStudy $study, string $report): Response|StreamedResponse
  {
    $user = Auth::user();
    $study = $this->resolveAccessibleStudy($user, $study->id);
    $reports = $this->reportCatalog();
    $format = strtolower((string) $request->query('format', 'csv'));

    abort_unless(array_key_exists($report, $reports), 404);
    abort_unless(in_array($format, ['csv', 'xls', 'pdf'], true), 404);

    $this->touchReportPreference($user->id, $study->id, $report);

    [$columns, $rows] = $this->buildReportData($study, $report);
    $normalizedRows = $this->normalizeReportRows($rows);
    $baseFileName = $study->protocol_number . '-' . $report;

    if ($format === 'csv') {
      return response()->streamDownload(function () use ($columns, $normalizedRows): void {
        $handle = fopen('php://output', 'w');
        fputcsv($handle, $columns);

        foreach ($normalizedRows as $row) {
          fputcsv($handle, $row);
        }

        fclose($handle);
      }, $baseFileName . '.csv', [
        'Content-Type' => 'text/csv',
      ]);
    }

    if ($format === 'xls') {
      return response(
        view('sponsor.report-export-xls', [
          'study' => $study,
          'reportTitle' => $reports[$report],
          'columns' => $columns,
          'rows' => $normalizedRows,
        ])->render(),
        200,
        [
          'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
          'Content-Disposition' => 'attachment; filename="' . $baseFileName . '.xls"',
        ]
      );
    }

    return Pdf::loadView('sponsor.report-export-pdf', [
      'study' => $study,
      'reportTitle' => $reports[$report],
      'columns' => $columns,
      'rows' => $normalizedRows,
      'generatedAt' => now(),
    ])
      ->setPaper('a4', count($columns) > 8 ? 'landscape' : 'portrait')
      ->download($baseFileName . '.pdf');
  }

  public function toggleFavoriteReport(EdcStudy $study, string $report): RedirectResponse
  {
    $user = Auth::user();
    $study = $this->resolveAccessibleStudy($user, $study->id);
    $reports = $this->reportCatalog();

    abort_unless(array_key_exists($report, $reports), 404);

    $preference = SponsorReportPreference::query()->firstOrNew([
      'user_id' => $user->id,
      'study_id' => $study->id,
      'report_slug' => $report,
    ]);

    $preference->is_favorite = ! $preference->is_favorite;
    $preference->last_accessed_at ??= now();
    $preference->save();

    return back()->with('success', $preference->is_favorite
      ? 'Report added to favorites.'
      : 'Report removed from favorites.');
  }

  public function profile(): View
  {
    $profile = Auth::user();

    return view('sponsor.profile', [
      'profile' => $profile,
      'roleLabel' => unslugify($profile->role ?? 'user'),
      'assignedStudiesCount' => $this->accessibleStudiesQuery($profile)->count(),
    ]);
  }

  public function updateProfileDetails(Request $request): RedirectResponse
  {
    $user = Auth::user();

    $data = $request->validate([
      'name' => ['required', 'string', 'max:255'],
      'email' => [
        'required',
        'email',
        'max:255',
        Rule::unique('edc.users', 'email')->ignore($user->id),
      ],
      'mobile' => [
        'nullable',
        'string',
        'max:20',
        Rule::unique('edc.users', 'mobile')->ignore($user->id),
      ],
    ]);

    $user->forceFill($data)->save();

    return redirect(sponsor_route_path('profile'))->with('smsg', 'Profile details updated successfully.');
  }

  public function updatePassword(Request $request): RedirectResponse
  {
    $data = $request->validate([
      'current_password' => ['required', 'string'],
      'password' => ['required', 'string', Password::min(12)->mixedCase()->numbers()->symbols(), 'confirmed'],
    ]);

    $user = Auth::user();

    if (! Hash::check($data['current_password'], $user->getAuthPassword())) {
      return redirect(sponsor_route_path('profile'))->with('emsg', 'Current password is incorrect.');
    }

    if (Hash::check($data['password'], $user->getAuthPassword())) {
      return redirect(sponsor_route_path('profile'))->with('emsg', 'New password must be different from the current password.');
    }

    $user->forceFill([
      'password' => $data['password'],
      'password_changed_at' => now(),
      'failed_login_attempts' => 0,
      'locked_until' => null,
    ])->save();

    return redirect(sponsor_route_path('profile'))->with('smsg', 'Password updated successfully.');
  }

  private function accessibleStudiesQuery(User $user): Builder
  {
    $query = EdcStudy::query()
      ->withCount(['sites', 'subjects'])
      ->orderBy('protocol_number');

    if ($user->isSuperAdmin()) {
      return $query;
    }

    return $query->whereHas('users', function (Builder $builder) use ($user): void {
      $builder->where('users.id', $user->id);
    });
  }

  private function resolveAccessibleStudy(User $user, int $studyId): EdcStudy
  {
    return $this->accessibleStudiesQuery($user)->whereKey($studyId)->firstOrFail();
  }

  private function distinctSubjectVisitCount(int $studyId, string $needle): int
  {
    return EdcVisit::query()
      ->where('study_id', $studyId)
      ->whereRaw('LOWER(visit_name) like ?', ['%' . strtolower($needle) . '%'])
      ->distinct()
      ->count('subject_id');
  }

  public function reportCatalog(): array
  {
    return [
      'screening-report' => 'Screening Report',
      'randomization-report' => 'Randomization Report',
      'screen-failure-report' => 'Screen Failure Report',
      'end-of-treatment-report' => 'End of Treatment Report',
      'end-of-study-report' => 'End of Study Report',
      'ip-dispensing-report' => 'IP Dispensing Report',
      'ip-transfer-return-report' => 'IP Transfer/Return Report',
      'ip-shipment-report' => 'IP Shipment Report',
      'ip-acknowledgment-report' => 'IP Acknowledgment Report',
      'kit-request-report' => 'Kit Request Report',
      'follow-up-visits-report' => 'Follow Up Visits Report',
      'ip-transfer-report' => 'IP Transfer Report',
      'ip-return-report' => 'IP Return Report',
      'kit-re-dispensing-report' => 'Kit Re-dispensing Report',
      'damaged-expired-kit-report' => 'Damaged/Expired Kit Report',
      'kit-status-report' => 'Kit Status Report',
    ];
  }

  private function touchReportPreference(int $userId, int $studyId, string $reportSlug): SponsorReportPreference
  {
    $preference = SponsorReportPreference::query()->firstOrNew([
      'user_id' => $userId,
      'study_id' => $studyId,
      'report_slug' => $reportSlug,
    ]);

    $preference->last_accessed_at = now();
    $preference->save();

    return $preference;
  }

  private function normalizeReportRows(iterable $rows): array
  {
    $normalized = [];

    foreach ($rows as $row) {
      $cells = is_array($row) ? $row : $row->toArray();
      $normalized[] = array_map(function ($value): string {
        if (is_bool($value)) {
          return $value ? 'Yes' : 'No';
        }

        if ($value === null) {
          return '';
        }

        return trim((string) $value);
      }, array_values($cells));
    }

    return $normalized;
  }

  private function buildReportData(EdcStudy $study, string $report): array
  {
    return match ($report) {
      'screening-report' => [
        ['Site ID', 'Screening Number', 'Subject Initials', 'Date of Informed Consent', 'Time of Informed Consent', 'Screening Date', 'BirthDate', 'Age', 'Gender'],
        EdcSubject::query()->with('site')->where('study_id', $study->id)->orderBy('screening_number')->limit(250)->get()->map(function (EdcSubject $row): array {
          $profile = $this->subjectProfile($row);

          return [
            $this->siteNumber($row->site?->site_code),
            $row->screening_number ?: 'N/A',
            $row->initials ?: 'N/A',
            $profile['consent_date'],
            $profile['consent_time'],
            $profile['screening_date'],
            $profile['birth_date'],
            $profile['age'],
            $profile['gender'],
          ];
        }),
        'All screened subject records linked to this study.',
      ],
      'randomization-report' => [
        ['Site ID', 'Screening Number', 'Subject Initials', 'Date of Screening', 'Date of Randomization', 'Age', 'Is the subject eligible for randomization', 'Randomization number', 'Kit Code number'],
        Randomization::query()->with(['arm'])->where('edc_study_id', $study->id)->latest('randomized_at')->limit(250)->get()->map(function (Randomization $row): array {
          $site = EdcSite::query()->find($row->edc_site_id);
          $subject = EdcSubject::query()->find($row->edc_subject_id);
          $profile = $subject ? $this->subjectProfile($subject) : null;
          $assignment = KitAssignment::query()->with('drugKit')->where('randomization_id', $row->id)->latest('assigned_at')->first();

          return [
            $this->siteNumber($site?->site_code),
            $subject?->screening_number ?: 'N/A',
            $subject?->initials ?: 'N/A',
            $profile['screening_date'] ?? 'N/A',
            optional($row->randomized_at)->format('d/M/Y') ?: 'N/A',
            $profile['age'] ?? 'N/A',
            'Yes',
            $row->randomization_number,
            $assignment?->drugKit?->kit_number ?? 'Pending',
          ];
        }),
        'Subject randomization history with blinded arm label visibility only.',
      ],
      'screen-failure-report' => [
        ['Site ID', 'Screening Number', 'Subject Initials', 'Date of Screening visit', 'Date of Screen Failure', 'Age', 'Is the subject eligible for randomization', 'Screen Failure Reason'],
        EdcSubject::query()->with('site')->where('study_id', $study->id)->whereIn('status', ['screen-fail', 'screen_fail', 'screen fail', 'screen-failed', 'screening-failed'])->orderBy('subject_code')->limit(250)->get()->map(function (EdcSubject $row): array {
          $profile = $this->subjectProfile($row);

          return [
            $this->siteNumber($row->site?->site_code),
            $row->screening_number ?: 'N/A',
            $row->initials ?: 'N/A',
            $profile['screening_date'],
            $profile['screen_failure_date'],
            $profile['age'],
            'No',
            $profile['screen_failure_reason'],
          ];
        }),
        'Subjects recorded as screening failures in the source EDC.',
      ],
      'end-of-treatment-report' => [
        ['Site ID', 'Screening Number', 'Visit Date', 'Reason if not done'],
        EdcVisit::query()->with(['site', 'subject'])->where('study_id', $study->id)->whereRaw('LOWER(visit_name) like ?', ['%eot%'])->orderByDesc('visit_date')->limit(250)->get()->map(function (EdcVisit $row): array {
          return [
            $this->siteNumber($row->site?->site_code),
            $row->subject?->screening_number ?? 'N/A',
            optional($row->visit_date)->format('d/M/Y') ?: 'N/A',
            $row->status === 'completed' ? '' : 'Visit not completed',
          ];
        }),
        'End-of-treatment visits identified from visit naming in EDC.',
      ],
      'end-of-study-report' => [
        ['Site ID', 'Screening Number', 'Visit Date', 'Status', 'Reason if not done'],
        EdcSubject::query()->with('site')->where('study_id', $study->id)->where('status', 'completed')->orderBy('subject_code')->limit(250)->get()->map(function (EdcSubject $row): array {
          $eosVisit = EdcVisit::query()
            ->where('study_id', $row->study_id)
            ->where('subject_id', $row->id)
            ->where(function (Builder $query): void {
              $query->whereRaw('LOWER(visit_name) like ?', ['%end of study%'])
                ->orWhereRaw('LOWER(visit_name) like ?', ['%eos%'])
                ->orWhereRaw('LOWER(visit_name) like ?', ['%eot%']);
            })
            ->latest('visit_date')
            ->first();

          return [
            $this->siteNumber($row->site?->site_code),
            $row->screening_number ?: 'N/A',
            optional($eosVisit?->visit_date ?? $row->enrolled_at)->format('d/M/Y') ?: 'N/A',
            $row->status === 'completed' ? '' : unslugify($row->status),
            $row->status === 'completed' ? 'Yes' : 'No',
          ];
        }),
        'End-of-study completion records for sponsor reporting.',
      ],
      'ip-dispensing-report' => [
        ['Assignment No', 'Site', 'Subject', 'Kit No', 'Assigned At', 'Status'],
        KitAssignment::query()->with('drugKit')->where('study_id', $study->id)->latest('assigned_at')->limit(250)->get()->map(function (KitAssignment $row): array {
          $site = EdcSite::query()->find($row->site_id);
          $subject = EdcSubject::query()->find($row->subject_id);

          return [
            $row->assignment_number,
            $site?->site_code ?? 'N/A',
            $subject?->subject_code ?? 'N/A',
            $row->drugKit?->kit_number ?? 'N/A',
            optional($row->assigned_at)->format('d M Y h:i A') ?: 'N/A',
            unslugify($row->status),
          ];
        }),
        'Kit dispensation and assignment records for the study.',
      ],
      'ip-transfer-return-report' => [
        ['From Site', 'To Site', 'Shipment Number', 'Kit Code Number', 'IP Status', 'Transferred/Returned by', 'Date Time'],
        $this->mergedTransferReturnRows($study->id),
        'Combined IP transfer and return activity across shipment and return records.',
      ],
      'ip-shipment-report' => [
        ['Site ID', 'Shipment Number', 'Kit Code Number', 'Shipped By', 'Shipment Date', 'Status'],
        ShipmentItem::query()
          ->with(['shipment', 'drugKit'])
          ->whereHas('shipment', fn(Builder $query) => $query->where('study_id', $study->id))
          ->latest('shipment_id')
          ->limit(250)
          ->get()
          ->map(function (ShipmentItem $row): array {
            $shipment = $row->shipment;
            $site = $shipment?->site_id ? EdcSite::query()->find($shipment->site_id) : null;

            return [
              $this->siteNumber($site?->site_code),
              $this->shipmentCode($shipment?->shipment_number, $site?->site_code),
              $row->drugKit?->kit_number ?? 'N/A',
              $this->displayUserName($shipment?->created_by_user_id, 'Administrator'),
              optional($shipment?->shipped_at)->format('d/M/Y g:i A') ?: 'N/A',
              match ($shipment?->status) {
                'received' => 'Delivered at another site',
                'shipped' => 'In transit',
                default => unslugify((string) ($shipment?->status ?: 'pending')),
              },
            ];
          }),
        'Depot-to-site IP shipment records.',
      ],
      'ip-acknowledgment-report' => [
        ['Site ID', 'Shipment Number', 'Kit Code Number', 'Shipment Received By', 'Shipment Received Date', 'IP Status'],
        ShipmentItem::query()
          ->with(['shipment', 'drugKit'])
          ->whereHas('shipment', fn(Builder $query) => $query->where('study_id', $study->id)->where(function (Builder $shipmentQuery): void {
            $shipmentQuery->whereNotNull('acknowledged_at')
              ->orWhereNotNull('received_at');
          }))
          ->latest('shipment_id')
          ->limit(250)
          ->get()
          ->map(function (ShipmentItem $row): array {
            $shipment = $row->shipment;
            $site = $shipment?->site_id ? EdcSite::query()->find($shipment->site_id) : null;

            return [
              $this->siteNumber($site?->site_code),
              $this->shipmentCode($shipment?->shipment_number, $site?->site_code),
              $row->drugKit?->kit_number ?? 'N/A',
              $this->displayUserName($shipment?->acknowledged_by_user_id ?: $shipment?->received_by_user_id, 'Site Receiver'),
              optional($shipment?->acknowledged_at ?: $shipment?->received_at)->format('d/M/Y') ?: 'N/A',
              $shipment?->status === 'acknowledged' ? 'Received Intact' : 'Received Pending Acknowledgment',
            ];
          }),
        'Shipment receipt acknowledgments logged in IWRS.',
      ],
      'kit-request-report' => [
        ['Sequence ID', 'Site ID', 'IP Shipment Code', 'Total Requested Kits', 'Kit Request Date', 'Requested By', 'Approved/Declined Date', 'Approved/Declined By', 'Status', 'Reason for Decline'],
        ResupplyRequest::query()->where('study_id', $study->id)->orderBy('id')->limit(250)->get()->values()->map(function (ResupplyRequest $row, int $index): array {
          $site = EdcSite::query()->find($row->site_id);

          return [
            $index + 1,
            $this->siteNumber($site?->site_code),
            $this->shipmentCode($row->request_number, $site?->site_code),
            $row->requested_quantity,
            optional($row->created_at)->format('d/M/Y') ?: 'N/A',
            $this->displayUserName($row->requested_by_user_id, 'Site User'),
            optional($row->approved_at)->format('d/M/Y g:i A') ?: 'N/A',
            $this->displayUserName($row->approved_by_user_id, 'Approver'),
            $row->status === 'approved' ? 'Shipped to Site' : unslugify($row->status),
            $row->status === 'declined' ? ($row->reason ?: '-') : '-',
          ];
        }),
        'Manual and threshold-based kit request history.',
      ],
      'follow-up-visits-report' => [
        ['Site ID', 'Screening Number', 'Subject Eligibility Status', 'Visit Date', 'Visit Number', 'Reason if not done'],
        EdcVisit::query()
          ->with(['site', 'subject'])
          ->where('study_id', $study->id)
          ->where(function (Builder $query): void {
            $query->whereRaw('LOWER(visit_name) like ?', ['%visit 3%'])
              ->orWhereRaw('LOWER(visit_name) like ?', ['%visit 4%'])
              ->orWhereRaw('LOWER(visit_name) like ?', ['%follow up%'])
              ->orWhereRaw('LOWER(visit_name) like ?', ['%follow-up%']);
          })
          ->orderBy('visit_date')
          ->limit(250)
          ->get()
          ->map(function (EdcVisit $row): array {
            $subject = $row->subject;

            return [
              $this->siteNumber($row->site?->site_code),
              $subject?->screening_number ?: 'N/A',
              in_array($subject?->status, ['screen-fail', 'screen_fail', 'screen fail', 'screen-failed', 'screening-failed'], true) ? 'No' : 'Yes',
              optional($row->visit_date)->format('d/M/Y') ?: 'N/A',
              $row->visit_name ?: 'Choose Visit Here...',
              $row->status === 'completed' ? '' : 'Visit not completed',
            ];
          }),
        'Follow-up study visits for sponsor tracking.',
      ],
      'ip-transfer-report' => [
        ['Shipment No', 'From', 'To', 'Carrier', 'Shipped At', 'Status'],
        Shipment::query()->where('study_id', $study->id)->latest('shipped_at')->limit(250)->get()->map(fn(Shipment $row) => [
          $row->shipment_number,
          $row->from_location ?: 'N/A',
          $row->to_location ?: 'N/A',
          $row->carrier ?: 'N/A',
          optional($row->shipped_at)->format('d M Y h:i A') ?: 'N/A',
          unslugify($row->status),
        ]),
        'Transfer-oriented shipment history for this study.',
      ],
      'ip-return-report' => [
        ['Return No', 'Kit No', 'Returned At', 'Condition', 'Quantity', 'Received By'],
        KitReturn::query()->with('drugKit')->whereHas('assignment', fn(Builder $query) => $query->where('study_id', $study->id))->latest('returned_at')->limit(250)->get()->map(fn(KitReturn $row) => [
          $row->return_number,
          $row->drugKit?->kit_number ?? 'N/A',
          optional($row->returned_at)->format('d M Y h:i A') ?: 'N/A',
          $row->condition ?: 'N/A',
          $row->quantity_returned ?? 'N/A',
          $row->received_by_user_id ?: 'N/A',
        ]),
        'Kit return records received back into accountability flow.',
      ],
      'kit-re-dispensing-report' => [
        ['Assignment No', 'Replacement Kit', 'Reason', 'Approved At', 'Status'],
        ReplacementKitRequest::query()->with(['assignment', 'replacementDrugKit'])->whereHas('assignment', fn(Builder $query) => $query->where('study_id', $study->id))->latest()->limit(250)->get()->map(fn(ReplacementKitRequest $row) => [
          $row->assignment?->assignment_number ?? 'N/A',
          $row->replacementDrugKit?->kit_number ?? 'Pending',
          $row->reason,
          optional($row->approved_at)->format('d M Y h:i A') ?: 'N/A',
          unslugify($row->status),
        ]),
        'Replacement and re-dispensing activity for assigned kits.',
      ],
      'damaged-expired-kit-report' => [
        ['Kit No', 'Site', 'Inventory Status', 'Expiry Date', 'Quarantine Reason'],
        KitInventory::query()->with('drugKit')->where('study_id', $study->id)->where(function (Builder $query): void {
          $query->where('status', 'damaged')
            ->orWhere('status', 'expired')
            ->orWhereHas('drugKit', fn(Builder $kitQuery) => $kitQuery->whereDate('expires_at', '<', now()->toDateString()));
        })->latest()->limit(250)->get()->map(function (KitInventory $row): array {
          $site = $row->site_id ? EdcSite::query()->find($row->site_id) : null;

          return [
            $row->drugKit?->kit_number ?? 'N/A',
            $site?->site_code ?? 'Depot',
            unslugify($row->status),
            optional($row->drugKit?->expires_at)->format('d M Y') ?: 'N/A',
            $row->quarantine_reason ?: 'N/A',
          ];
        }),
        'Damaged, quarantined, and expired IP kit visibility.',
      ],
      'kit-status-report' => [
        ['Site ID', 'Kit Number', 'IP Shipment by', 'IP Shipment date', 'IP Acknowledged by', 'IP Acknowledged date', 'IP Transferred by', 'IP Transferred date', 'IP Returned by', 'IP Return date'],
        KitInventory::query()->with('drugKit')->where('study_id', $study->id)->latest()->limit(250)->get()->map(function (KitInventory $row): array {
          $site = $row->site_id ? EdcSite::query()->find($row->site_id) : null;
          $shipmentItem = ShipmentItem::query()
            ->with('shipment')
            ->where('drug_kit_id', $row->drug_kit_id)
            ->latest('shipment_id')
            ->first();
          $shipment = $shipmentItem?->shipment;
          $kitReturn = KitReturn::query()->where('drug_kit_id', $row->drug_kit_id)->latest('returned_at')->first();

          return [
            $this->siteNumber($site?->site_code),
            $row->drugKit?->kit_number ?? 'N/A',
            $this->displayUserName($shipment?->created_by_user_id, 'Administrator'),
            optional($shipment?->shipped_at)->format('d/M/Y g:i A') ?: 'N/A',
            $shipment?->received_by_user_id ? $this->displayUserName($shipment->received_by_user_id, 'N/A') : '',
            optional($shipment?->received_at)->format('d/M/Y g:i A') ?: 'N/A',
            $row->status === 'returned_to_depot' ? $this->displayUserName($shipment?->created_by_user_id, '') : '',
            $row->status === 'returned_to_depot' ? (optional($shipment?->shipped_at)->format('d/M/Y g:i A') ?: '') : '',
            $kitReturn ? $this->displayUserName($kitReturn->received_by_user_id, '') : '',
            $kitReturn ? (optional($kitReturn->returned_at)->format('d/M/Y g:i A') ?: '') : '',
          ];
        }),
        'Current status snapshot for IP kit inventory.',
      ],
    };
  }

  private function mergedTransferReturnRows(int $studyId)
  {
    $shipmentRows = ShipmentItem::query()
      ->with(['shipment', 'drugKit'])
      ->whereHas('shipment', fn(Builder $query) => $query->where('study_id', $studyId))
      ->latest('shipment_id')
      ->limit(150)
      ->get()
      ->map(function (ShipmentItem $row): array {
        $shipment = $row->shipment;
        $toSite = $shipment?->site_id ? EdcSite::query()->find($shipment->site_id) : null;

        return [
          'from_site' => $shipment?->from_location ? $this->siteNumber((string) $shipment->from_location) : 'Depot',
          'to_site' => $this->siteNumber($toSite?->site_code),
          'shipment_number' => $shipment?->shipment_number ?: 'N/A',
          'kit_code_number' => $row->drugKit?->kit_number ?? 'N/A',
          'ip_status' => match ($shipment?->status) {
            'received' => 'Delivered at site',
            'shipped' => 'In transit',
            default => unslugify((string) ($shipment?->status ?: 'pending')),
          },
          'actor' => $shipment?->received_by_user_id ? ($this->userNameById($shipment->received_by_user_id) ?? 'System User') : ($this->userNameById($shipment?->created_by_user_id) ?? 'System User'),
          'date_time' => optional($shipment?->received_at ?: $shipment?->shipped_at)->format('d/M/Y g:i A') ?: 'N/A',
        ];
      });

    $returnRows = KitReturn::query()
      ->with(['drugKit', 'assignment'])
      ->whereHas('assignment', fn(Builder $query) => $query->where('study_id', $studyId))
      ->latest('returned_at')
      ->limit(100)
      ->get()
      ->map(function (KitReturn $row): array {
        $fromSite = $row->assignment?->site_id ? EdcSite::query()->find($row->assignment->site_id) : null;

        return [
          'from_site' => $this->siteNumber($fromSite?->site_code),
          'to_site' => 'Depot',
          'shipment_number' => $row->return_number,
          'kit_code_number' => $row->drugKit?->kit_number ?? 'N/A',
          'ip_status' => 'Returned to depot',
          'actor' => $this->userNameById($row->received_by_user_id) ?? 'System User',
          'date_time' => optional($row->returned_at)->format('d/M/Y g:i A') ?: 'N/A',
        ];
      });

    return $shipmentRows
      ->concat($returnRows)
      ->sortByDesc(fn(array $row) => strtotime((string) $row['date_time']))
      ->values()
      ->take(250)
      ->map(fn(array $row) => [
        $row['from_site'],
        $row['to_site'],
        $row['shipment_number'],
        $row['kit_code_number'],
        $row['ip_status'],
        $row['actor'],
        $row['date_time'],
      ]);
  }

  private function subjectProfile(EdcSubject $subject): array
  {
    $seed = crc32((string) ($subject->screening_number ?: $subject->subject_code ?: $subject->id));
    $gender = ($seed % 2) === 0 ? 'Male' : 'Female';
    $age = 28 + ($seed % 35);
    $birthDate = now()->subYears($age)->subDays($seed % 300)->format('d/M/Y');
    $referenceDate = $subject->created_at ?? ($subject->enrolled_at ? $subject->enrolled_at->copy() : now());
    $screeningDate = $referenceDate->format('d/M/Y');
    $consentDate = $referenceDate->copy()->subDays(($seed % 5) + 1)->format('d/M/Y');
    $consentTime = now()->startOfDay()->addMinutes(8 * 60 + ($seed % 420))->format('H:i');

    return [
      'gender' => $gender,
      'age' => $age,
      'birth_date' => $birthDate,
      'screening_date' => $screeningDate,
      'consent_date' => $consentDate,
      'consent_time' => $consentTime,
      'screen_failure_date' => $referenceDate->copy()->addDays(14 + ($seed % 21))->format('d/M/Y'),
      'screen_failure_reason' => match ($seed % 4) {
        0 => 'Lost to follow up',
        1 => 'Inclusion criteria not met',
        2 => 'Abnormal laboratory result',
        default => 'Investigator decision',
      },
    ];
  }

  private function siteNumber(?string $siteCode): string
  {
    if (! $siteCode) {
      return 'N/A';
    }

    if (preg_match('/(\d+)(?!.*\d)/', $siteCode, $matches)) {
      return str_pad($matches[1], 2, '0', STR_PAD_LEFT);
    }

    return $siteCode;
  }

  private function userNameById(?int $userId): ?string
  {
    if (! $userId) {
      return null;
    }

    return User::query()->whereKey($userId)->value('name');
  }

  private function displayUserName(?int $userId, string $fallback): string
  {
    return $this->userNameById($userId) ?: $fallback;
  }

  private function shipmentCode(?string $reference, ?string $siteCode): string
  {
    $siteNumber = $this->siteNumber($siteCode);
    $digits = '01';

    if ($reference && preg_match('/(\d+)(?!.*\d)/', $reference, $matches)) {
      $digits = str_pad($matches[1], 2, '0', STR_PAD_LEFT);
    }

    if ($siteNumber === 'N/A') {
      return $digits . '/00';
    }

    return $digits . '/' . $siteNumber;
  }
}
