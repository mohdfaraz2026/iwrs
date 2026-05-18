<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DrugKit;
use App\Models\Edc\EdcSubject;
use App\Models\Edc\EdcVisit;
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
use App\Models\RandomizationListEntry;
use App\Models\RandomizationScheme;
use App\Models\RandomizationStratum;
use App\Models\ReplacementKitRequest;
use App\Models\Shipment;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class EdcIwrsController extends Controller
{
    public function randomizeAndDispense(Request $request): JsonResponse
    {
        $configuredApiKey = (string) config('iwrs_api.edc_api_key');
        $providedApiKey = (string) $request->header('X-IWRS-API-KEY');

        if ($configuredApiKey === '' || ! hash_equals($configuredApiKey, $providedApiKey)) {
            return response()->json(['message' => 'Unauthorized integration request.'], 401);
        }

        $payload = $request->validate([
            'study_id' => ['required', 'integer'],
            'site_id' => ['required', 'integer'],
            'subject_id' => ['required', 'integer'],
            'visit_id' => ['nullable', 'integer'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $idempotencyKey = trim((string) ($request->header('Idempotency-Key') ?: $request->input('idempotency_key')));
        if ($idempotencyKey === '') {
            return response()->json(['message' => 'Idempotency-Key header is required.'], 422);
        }

        $existingRequest = IwrsApiRequest::query()->where('idempotency_key', $idempotencyKey)->first();
        if ($existingRequest) {
            return response()->json(
                $existingRequest->response_payload ?? ['message' => 'Request already processed.'],
                (int) ($existingRequest->response_status ?: 200)
            );
        }

        $apiLog = IwrsApiRequest::query()->create([
            'request_id' => 'API-'.now()->format('YmdHis').'-'.Str::upper(Str::random(8)),
            'source_system' => 'edc',
            'endpoint' => '/api/edc/iwrs/randomize-and-dispense',
            'method' => 'POST',
            'study_id' => $payload['study_id'],
            'site_id' => $payload['site_id'],
            'subject_id' => $payload['subject_id'],
            'request_payload' => $payload,
            'idempotency_key' => $idempotencyKey,
            'received_at' => now(),
        ]);

        try {
            $responsePayload = DB::transaction(function () use ($payload, $request): array {
                $subject = EdcSubject::query()
                    ->where('study_id', $payload['study_id'])
                    ->where('site_id', $payload['site_id'])
                    ->findOrFail($payload['subject_id']);

                $randomizationError = $this->validateSubjectForRandomization($subject);
                if ($randomizationError) {
                    throw new \RuntimeException($randomizationError);
                }

                if (Randomization::query()->where('edc_subject_id', $subject->id)->exists()) {
                    throw new \RuntimeException('This subject is already randomized in IWRS.');
                }

                $visit = null;
                if (! empty($payload['visit_id'])) {
                    $visit = EdcVisit::query()
                        ->where('study_id', $subject->study_id)
                        ->where('site_id', $subject->site_id)
                        ->where('subject_id', $subject->id)
                        ->findOrFail($payload['visit_id']);
                }

                $allocation = $this->resolveRandomizationAllocation($subject);
                $drugKit = $this->resolveAvailableDrugKit($subject->study_id, $subject->site_id, $allocation['arm']->id);
                $legacyKit = Kit::query()
                    ->where('kit_number', $drugKit->kit_number)
                    ->where('edc_study_id', $subject->study_id)
                    ->where(function ($query) use ($subject): void {
                        $query->whereNull('edc_site_id')
                            ->orWhere('edc_site_id', $subject->site_id);
                    })
                    ->where('status', 'available')
                    ->first();

                if (! $legacyKit) {
                    throw new \RuntimeException('No linked legacy IWRS kit is available for automatic dispensation.');
                }

                $randomization = Randomization::query()->create([
                    'edc_study_id' => $subject->study_id,
                    'edc_site_id' => $subject->site_id,
                    'edc_subject_id' => $subject->id,
                    'scheme_id' => $allocation['scheme']?->id,
                    'stratum_id' => $allocation['stratum']?->id,
                    'list_entry_id' => $allocation['listEntry']?->id,
                    'randomization_arm_id' => $allocation['arm']->id,
                    'kit_id' => $legacyKit->id,
                    'randomization_number' => $this->nextRandomizationNumber((int) $subject->study_id),
                    'stratification_values' => $allocation['stratification_values'],
                    'randomized_at' => now(),
                    'dispensed_at' => now(),
                    'performed_by_user_id' => null,
                    'source_system' => 'edc_api',
                    'notes' => $payload['notes'] ?? null,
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

                $legacyKit->update([
                    'status' => 'dispensed',
                    'dispensed_at' => now(),
                ]);

                $drugKit->update(['status' => 'dispensed']);

                KitInventory::query()->updateOrCreate(
                    ['drug_kit_id' => $drugKit->id],
                    [
                        'study_id' => $subject->study_id,
                        'site_id' => $subject->site_id,
                        'location_type' => 'subject',
                        'location_name' => 'Subject '.$subject->id,
                        'status' => 'dispensed',
                    ],
                );

                $assignment = KitAssignment::query()->create([
                    'study_id' => $subject->study_id,
                    'site_id' => $subject->site_id,
                    'subject_id' => $subject->id,
                    'visit_id' => $visit?->id,
                    'randomization_id' => $randomization->id,
                    'drug_kit_id' => $drugKit->id,
                    'assignment_number' => $this->nextAssignmentNumber(),
                    'assignment_type' => 'dispensation',
                    'status' => 'assigned',
                    'assigned_at' => now(),
                    'assigned_by_user_id' => null,
                    'notes' => 'Auto-dispensed by EDC API integration.',
                ]);

                IwrsAuditTrail::query()->create([
                    'event_type' => 'api_randomization_and_dispense',
                    'auditable_type' => Randomization::class,
                    'auditable_id' => $randomization->id,
                    'study_id' => $subject->study_id,
                    'site_id' => $subject->site_id,
                    'subject_id' => $subject->id,
                    'actor_user_id' => null,
                    'actor_role' => 'system',
                    'source_system' => 'edc_api',
                    'ip_address' => $request->ip(),
                    'user_agent' => substr((string) $request->userAgent(), 0, 65535),
                    'new_values' => [
                        'randomization_number' => $randomization->randomization_number,
                        'arm_id' => $randomization->randomization_arm_id,
                        'kit_number' => $drugKit->kit_number,
                        'assignment_number' => $assignment->assignment_number,
                    ],
                    'reason' => 'EDC API randomization and automatic kit assignment',
                    'occurred_at' => now(),
                ]);

                $this->queueSystemNotification(
                    'api_randomization_and_dispense',
                    $subject->study_id,
                    $subject->site_id,
                    $subject->id,
                    'IWRS API Randomization Completed',
                    [
                        'subject_code' => $subject->subject_code,
                        'screening_number' => $subject->screening_number,
                        'randomization_number' => $randomization->randomization_number,
                        'kit_number' => $drugKit->kit_number,
                        'assignment_number' => $assignment->assignment_number,
                    ]
                );

                return [
                    'message' => 'Subject randomized and kit assigned successfully.',
                    'study_id' => $subject->study_id,
                    'site_id' => $subject->site_id,
                    'subject_id' => $subject->id,
                    'subject_code' => $subject->subject_code,
                    'screening_number' => $subject->screening_number,
                    'randomization_number' => $randomization->randomization_number,
                    'arm' => [
                        'id' => $allocation['arm']->id,
                        'code' => $allocation['arm']->code,
                        'name' => $allocation['arm']->name,
                        'blinded_label' => $allocation['arm']->blinded_label,
                    ],
                    'kit' => [
                        'legacy_kit_id' => $legacyKit->id,
                        'drug_kit_id' => $drugKit->id,
                        'kit_number' => $drugKit->kit_number,
                        'assignment_number' => $assignment->assignment_number,
                    ],
                    'visit' => $visit ? [
                        'id' => $visit->id,
                        'name' => $visit->visit_name,
                        'status' => $visit->status,
                    ] : null,
                ];
            });

            $apiLog->update([
                'response_payload' => $responsePayload,
                'response_status' => 200,
                'responded_at' => now(),
            ]);

            return response()->json($responsePayload);
        } catch (\Throwable $exception) {
            $responsePayload = [
                'message' => $exception instanceof ModelNotFoundException
                    ? 'Referenced EDC study/site/subject/visit could not be found.'
                    : $exception->getMessage(),
            ];

            $status = $exception instanceof ModelNotFoundException ? 404 : 422;

            $apiLog->update([
                'response_payload' => $responsePayload,
                'response_status' => $status,
                'responded_at' => now(),
            ]);

            return response()->json($responsePayload, $status);
        }
    }

    public function recordReturn(Request $request): JsonResponse
    {
        [$payload, $apiLog, $existingResponse] = $this->prepareApiRequest(
            $request,
            '/api/edc/iwrs/returns',
            [
                'study_id' => ['required', 'integer'],
                'site_id' => ['required', 'integer'],
                'subject_id' => ['required', 'integer'],
                'assignment_number' => ['required', 'string', 'max:255'],
                'condition' => ['nullable', 'string', 'max:50'],
                'quantity_returned' => ['nullable', 'integer', 'min:0'],
                'accountability_notes' => ['nullable', 'string', 'max:2000'],
            ]
        );

        if ($existingResponse) {
            return $existingResponse;
        }

        try {
            $responsePayload = DB::transaction(function () use ($payload, $request): array {
                $assignment = KitAssignment::query()
                    ->where('study_id', $payload['study_id'])
                    ->where('site_id', $payload['site_id'])
                    ->where('subject_id', $payload['subject_id'])
                    ->where('assignment_number', $payload['assignment_number'])
                    ->with('drugKit')
                    ->firstOrFail();

                if (KitReturn::query()->where('kit_assignment_id', $assignment->id)->exists()) {
                    throw new \RuntimeException('A return has already been recorded for this assignment.');
                }

                $return = KitReturn::query()->create([
                    'kit_assignment_id' => $assignment->id,
                    'drug_kit_id' => $assignment->drug_kit_id,
                    'return_number' => $this->nextReturnNumber($assignment->study_id),
                    'returned_at' => now(),
                    'condition' => $payload['condition'] ?? 'returned',
                    'quantity_returned' => $payload['quantity_returned'] ?? 1,
                    'accountability_notes' => $payload['accountability_notes'] ?? null,
                    'received_by_user_id' => null,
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
                        'quarantine_reason' => $payload['accountability_notes'] ?? 'Returned kit awaiting accountability review.',
                    ],
                );

                IwrsAuditTrail::query()->create([
                    'event_type' => 'api_kit_return_recorded',
                    'auditable_type' => KitReturn::class,
                    'auditable_id' => $return->id,
                    'study_id' => $assignment->study_id,
                    'site_id' => $assignment->site_id,
                    'subject_id' => $assignment->subject_id,
                    'actor_user_id' => null,
                    'actor_role' => 'system',
                    'source_system' => 'edc_api',
                    'ip_address' => $request->ip(),
                    'user_agent' => substr((string) $request->userAgent(), 0, 65535),
                    'new_values' => [
                        'assignment_number' => $assignment->assignment_number,
                        'return_number' => $return->return_number,
                        'condition' => $return->condition,
                    ],
                    'reason' => $return->accountability_notes,
                    'occurred_at' => now(),
                ]);

                $this->queueSystemNotification(
                    'api_kit_return_recorded',
                    $assignment->study_id,
                    $assignment->site_id,
                    $assignment->subject_id,
                    'IWRS API Kit Return Recorded',
                    [
                        'assignment_number' => $assignment->assignment_number,
                        'return_number' => $return->return_number,
                        'condition' => $return->condition,
                    ]
                );

                return [
                    'message' => 'Kit return recorded successfully.',
                    'return_number' => $return->return_number,
                    'assignment_number' => $assignment->assignment_number,
                    'status' => $assignment->status,
                ];
            });

            return $this->finishApiRequest($apiLog, $responsePayload, 200);
        } catch (\Throwable $exception) {
            return $this->failApiRequest($apiLog, $exception);
        }
    }

    public function submitReplacementRequest(Request $request): JsonResponse
    {
        [$payload, $apiLog, $existingResponse] = $this->prepareApiRequest(
            $request,
            '/api/edc/iwrs/replacement-requests',
            [
                'study_id' => ['required', 'integer'],
                'site_id' => ['required', 'integer'],
                'subject_id' => ['required', 'integer'],
                'assignment_number' => ['required', 'string', 'max:255'],
                'reason' => ['required', 'string', 'max:2000'],
            ]
        );

        if ($existingResponse) {
            return $existingResponse;
        }

        try {
            $responsePayload = DB::transaction(function () use ($payload, $request): array {
                $assignment = KitAssignment::query()
                    ->where('study_id', $payload['study_id'])
                    ->where('site_id', $payload['site_id'])
                    ->where('subject_id', $payload['subject_id'])
                    ->where('assignment_number', $payload['assignment_number'])
                    ->firstOrFail();

                $replacement = ReplacementKitRequest::query()->create([
                    'kit_assignment_id' => $assignment->id,
                    'replacement_drug_kit_id' => null,
                    'status' => 'pending',
                    'reason' => $payload['reason'],
                    'requested_by_user_id' => null,
                    'approved_by_user_id' => null,
                    'approved_at' => null,
                ]);

                IwrsAuditTrail::query()->create([
                    'event_type' => 'api_replacement_request_submitted',
                    'auditable_type' => ReplacementKitRequest::class,
                    'auditable_id' => $replacement->id,
                    'study_id' => $assignment->study_id,
                    'site_id' => $assignment->site_id,
                    'subject_id' => $assignment->subject_id,
                    'actor_user_id' => null,
                    'actor_role' => 'system',
                    'source_system' => 'edc_api',
                    'ip_address' => $request->ip(),
                    'user_agent' => substr((string) $request->userAgent(), 0, 65535),
                    'new_values' => [
                        'assignment_number' => $assignment->assignment_number,
                        'replacement_request_id' => $replacement->id,
                        'status' => $replacement->status,
                    ],
                    'reason' => $replacement->reason,
                    'occurred_at' => now(),
                ]);

                $this->queueSystemNotification(
                    'api_replacement_request_submitted',
                    $assignment->study_id,
                    $assignment->site_id,
                    $assignment->subject_id,
                    'IWRS API Replacement Request Submitted',
                    [
                        'assignment_number' => $assignment->assignment_number,
                        'replacement_request_id' => $replacement->id,
                        'reason' => $replacement->reason,
                    ]
                );

                return [
                    'message' => 'Replacement request submitted successfully.',
                    'replacement_request_id' => $replacement->id,
                    'assignment_number' => $assignment->assignment_number,
                    'status' => $replacement->status,
                ];
            });

            return $this->finishApiRequest($apiLog, $responsePayload, 200);
        } catch (\Throwable $exception) {
            return $this->failApiRequest($apiLog, $exception);
        }
    }

    public function acknowledgeShipment(Request $request): JsonResponse
    {
        [$payload, $apiLog, $existingResponse] = $this->prepareApiRequest(
            $request,
            '/api/edc/iwrs/shipments/acknowledge',
            [
                'study_id' => ['required', 'integer'],
                'site_id' => ['required', 'integer'],
                'shipment_number' => ['required', 'string', 'max:255'],
                'acknowledgment_notes' => ['nullable', 'string', 'max:2000'],
            ]
        );

        if ($existingResponse) {
            return $existingResponse;
        }

        try {
            $responsePayload = DB::transaction(function () use ($payload, $request): array {
                $shipment = Shipment::query()
                    ->where('study_id', $payload['study_id'])
                    ->where('site_id', $payload['site_id'])
                    ->where('shipment_number', $payload['shipment_number'])
                    ->firstOrFail();

                if ($shipment->status !== 'received') {
                    throw new \RuntimeException('Only received shipments can be acknowledged.');
                }

                $shipment->update([
                    'status' => 'acknowledged',
                    'acknowledged_at' => now(),
                    'acknowledged_by_user_id' => null,
                    'acknowledgment_notes' => $payload['acknowledgment_notes'] ?? null,
                ]);

                IwrsAuditTrail::query()->create([
                    'event_type' => 'api_shipment_acknowledged',
                    'auditable_type' => Shipment::class,
                    'auditable_id' => $shipment->id,
                    'study_id' => $shipment->study_id,
                    'site_id' => $shipment->site_id,
                    'actor_user_id' => null,
                    'actor_role' => 'system',
                    'source_system' => 'edc_api',
                    'ip_address' => $request->ip(),
                    'user_agent' => substr((string) $request->userAgent(), 0, 65535),
                    'new_values' => [
                        'shipment_number' => $shipment->shipment_number,
                        'status' => $shipment->status,
                        'acknowledged_at' => optional($shipment->acknowledged_at)->toDateTimeString(),
                    ],
                    'reason' => $shipment->acknowledgment_notes,
                    'occurred_at' => now(),
                ]);

                $this->queueSystemNotification(
                    'api_shipment_acknowledged',
                    $shipment->study_id,
                    $shipment->site_id,
                    null,
                    'IWRS API Shipment Acknowledged',
                    [
                        'shipment_number' => $shipment->shipment_number,
                        'status' => $shipment->status,
                        'acknowledgment_notes' => $shipment->acknowledgment_notes,
                    ]
                );

                return [
                    'message' => 'Shipment acknowledged successfully.',
                    'shipment_number' => $shipment->shipment_number,
                    'status' => $shipment->status,
                    'acknowledged_at' => optional($shipment->acknowledged_at)->toDateTimeString(),
                ];
            });

            return $this->finishApiRequest($apiLog, $responsePayload, 200);
        } catch (\Throwable $exception) {
            return $this->failApiRequest($apiLog, $exception);
        }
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

        $protocolGateError = $this->validateEdcProtocolGates($subject);
        if ($protocolGateError) {
            return $protocolGateError;
        }

        $screeningVisit = EdcVisit::query()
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

    private function validateEdcProtocolGates(EdcSubject $subject): ?string
    {
        if (
            Schema::connection('edc')->hasTable('protocol_versions')
            && ! DB::connection('edc')->table('protocol_versions')
                ->where('study_id', $subject->study_id)
                ->where('status', 'approved')
                ->whereNull('deleted_at')
                ->where(function ($query): void {
                    $query->whereNull('effective_date')
                        ->orWhereDate('effective_date', '<=', now()->toDateString());
                })
                ->exists()
        ) {
            return 'EDC study has no active approved protocol version.';
        }

        if (
            Schema::connection('edc')->hasTable('subject_consents')
            && Schema::connection('edc')->hasTable('consent_versions')
            && ! DB::connection('edc')->table('subject_consents')
                ->join('consent_versions', 'consent_versions.id', '=', 'subject_consents.consent_version_id')
                ->where('subject_consents.subject_id', $subject->id)
                ->where('subject_consents.study_id', $subject->study_id)
                ->whereIn('subject_consents.status', ['consented', 're-consented'])
                ->where('consent_versions.status', 'active')
                ->whereNull('subject_consents.deleted_at')
                ->whereNull('consent_versions.deleted_at')
                ->exists()
        ) {
            return 'EDC subject has no active signed consent version.';
        }

        if (
            Schema::connection('edc')->hasTable('eligibility_criteria')
            && Schema::connection('edc')->hasTable('subject_eligibility_checks')
        ) {
            $requiredCriteria = DB::connection('edc')->table('eligibility_criteria')
                ->where('study_id', $subject->study_id)
                ->where('status', true)
                ->whereNull('deleted_at')
                ->count();

            $eligibleChecks = DB::connection('edc')->table('subject_eligibility_checks')
                ->join('eligibility_criteria', 'eligibility_criteria.id', '=', 'subject_eligibility_checks.eligibility_criterion_id')
                ->where('subject_eligibility_checks.subject_id', $subject->id)
                ->where('subject_eligibility_checks.study_id', $subject->study_id)
                ->where('eligibility_criteria.study_id', $subject->study_id)
                ->where('eligibility_criteria.status', true)
                ->where('subject_eligibility_checks.is_eligible', true)
                ->whereNull('subject_eligibility_checks.deleted_at')
                ->whereNull('eligibility_criteria.deleted_at')
                ->distinct('subject_eligibility_checks.eligibility_criterion_id')
                ->count('subject_eligibility_checks.eligibility_criterion_id');

            if ($requiredCriteria > 0 && $eligibleChecks < $requiredCriteria) {
                return 'EDC eligibility checklist is incomplete or contains failed criteria.';
            }
        }

        if (
            Schema::connection('edc')->hasTable('subject_enrollment_approvals')
            && ! DB::connection('edc')->table('subject_enrollment_approvals')
                ->where('subject_id', $subject->id)
                ->where('study_id', $subject->study_id)
                ->where('status', 'approved')
                ->whereNull('deleted_at')
                ->exists()
        ) {
            return 'EDC subject enrollment approval is required before IWRS randomization.';
        }

        return null;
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
            $parts[] = $factor.':'.($stratificationValues[$factor] ?? null);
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
            ->orderBy('sequence_number')
            ->first();
    }

    private function nextArmForStudy(int $studyId): ?RandomizationArm
    {
        $arms = RandomizationArm::query()
            ->where('edc_study_id', $studyId)
            ->where('is_active', true)
            ->get();

        if ($arms->isEmpty()) {
            return null;
        }

        $counts = Randomization::query()
            ->select('randomization_arm_id', DB::raw('count(*) as total'))
            ->where('edc_study_id', $studyId)
            ->groupBy('randomization_arm_id')
            ->pluck('total', 'randomization_arm_id');

        return $arms
            ->sortBy(fn (RandomizationArm $arm) => (($counts[$arm->id] ?? 0) + 1) / max(1, $arm->ratio))
            ->first();
    }

    private function resolveAvailableDrugKit(int $studyId, int $siteId, int $armId): DrugKit
    {
        $kit = DrugKit::query()
            ->with('inventory')
            ->where('study_id', $studyId)
            ->where('randomization_arm_id', $armId)
            ->where('status', 'available')
            ->whereHas('inventory', function ($query) use ($siteId): void {
                $query->where('status', 'available')
                    ->where(function ($locationQuery) use ($siteId): void {
                        $locationQuery->where('site_id', $siteId)
                            ->orWhereNull('site_id')
                            ->orWhereIn('location_type', ['depot', 'warehouse']);
                    });
            })
            ->orderBy('kit_number')
            ->first();

        if (! $kit) {
            throw new ModelNotFoundException('No available IWRS drug kit could be found for the randomized arm.');
        }

        return $kit;
    }

    private function nextRandomizationNumber(int $studyId): string
    {
        $settings = IwrsStudySetting::query()->where('study_id', $studyId)->lockForUpdate()->first();

        if ($settings) {
            $prefix = trim((string) $settings->randomization_number_prefix) !== '' ? $settings->randomization_number_prefix : 'R';
            $nextNumber = (int) $settings->randomization_number_next;
            $settings->forceFill(['randomization_number_next' => $nextNumber + 1])->save();

            return $prefix.str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
        }

        $nextId = ((int) Randomization::query()->max('id')) + 1;

        return 'IWRS-'.now()->format('ymd').'-'.str_pad((string) $nextId, 4, '0', STR_PAD_LEFT);
    }

    private function nextAssignmentNumber(): string
    {
        $nextId = ((int) KitAssignment::query()->max('id')) + 1;

        return 'ASN-'.now()->format('ymd').'-'.str_pad((string) $nextId, 4, '0', STR_PAD_LEFT);
    }

    private function queueSystemNotification(string $type, int $studyId, int $siteId, ?int $subjectId, string $subjectLine, array $payload): void
    {
        IwrsNotificationOutbox::query()->create([
            'notification_type' => $type,
            'study_id' => $studyId,
            'site_id' => $siteId,
            'subject_id' => $subjectId,
            'recipient_email' => 'integration@iwrs.local',
            'recipient_name' => 'EDC Integration',
            'subject' => $subjectLine,
            'payload' => $payload,
            'status' => 'pending',
            'attempts' => 0,
            'queued_at' => now(),
        ]);
    }

    private function prepareApiRequest(Request $request, string $endpoint, array $rules): array
    {
        $configuredApiKey = (string) config('iwrs_api.edc_api_key');
        $providedApiKey = (string) $request->header('X-IWRS-API-KEY');

        if ($configuredApiKey === '' || ! hash_equals($configuredApiKey, $providedApiKey)) {
            abort(response()->json(['message' => 'Unauthorized integration request.'], 401));
        }

        $payload = $request->validate($rules);
        $idempotencyKey = trim((string) ($request->header('Idempotency-Key') ?: $request->input('idempotency_key')));
        if ($idempotencyKey === '') {
            abort(response()->json(['message' => 'Idempotency-Key header is required.'], 422));
        }

        $existingRequest = IwrsApiRequest::query()->where('idempotency_key', $idempotencyKey)->first();
        if ($existingRequest) {
            return [
                $payload,
                null,
                response()->json(
                    $existingRequest->response_payload ?? ['message' => 'Request already processed.'],
                    (int) ($existingRequest->response_status ?: 200)
                ),
            ];
        }

        $apiLog = IwrsApiRequest::query()->create([
            'request_id' => 'API-'.now()->format('YmdHis').'-'.Str::upper(Str::random(8)),
            'source_system' => 'edc',
            'endpoint' => $endpoint,
            'method' => 'POST',
            'study_id' => $payload['study_id'] ?? null,
            'site_id' => $payload['site_id'] ?? null,
            'subject_id' => $payload['subject_id'] ?? null,
            'request_payload' => $payload,
            'idempotency_key' => $idempotencyKey,
            'received_at' => now(),
        ]);

        return [$payload, $apiLog, null];
    }

    private function finishApiRequest(IwrsApiRequest $apiLog, array $responsePayload, int $status): JsonResponse
    {
        $apiLog->update([
            'response_payload' => $responsePayload,
            'response_status' => $status,
            'responded_at' => now(),
        ]);

        return response()->json($responsePayload, $status);
    }

    private function failApiRequest(IwrsApiRequest $apiLog, \Throwable $exception): JsonResponse
    {
        $responsePayload = [
            'message' => $exception instanceof ModelNotFoundException
                ? 'Referenced IWRS or EDC record could not be found.'
                : $exception->getMessage(),
        ];

        $status = $exception instanceof ModelNotFoundException ? 404 : 422;

        $apiLog->update([
            'response_payload' => $responsePayload,
            'response_status' => $status,
            'responded_at' => now(),
        ]);

        return response()->json($responsePayload, $status);
    }
}
