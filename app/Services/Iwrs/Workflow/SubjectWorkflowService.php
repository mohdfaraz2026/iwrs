<?php

namespace App\Services\Iwrs\Workflow;

use App\Models\DrugKit;
use App\Models\Edc\EdcSubject;
use App\Models\Edc\EdcVisit;
use App\Models\IwrsStudySetting;
use App\Models\Kit;
use App\Models\KitAssignment;
use App\Models\KitInventory;
use App\Models\KitReturn;
use App\Models\ReplacementKitRequest;
use App\Models\Randomization;
use App\Models\RandomizationArm;
use App\Models\RandomizationBlock;
use App\Models\RandomizationListEntry;
use App\Models\RandomizationScheme;
use App\Models\RandomizationStratum;
use App\Models\UnblindingEvent;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

class SubjectWorkflowService extends BaseWorkflowService
{
    private array $recoverableRandomizationStatuses = ['screened', 'enrolled'];

    public function randomize(User $user, array $data): void
    {
        $subject = $this->accessibleSubjectsQuery($user)
            ->with(['study', 'site'])
            ->findOrFail($data['edc_subject_id']);

        $this->ensure(
            ! Randomization::query()->where('edc_subject_id', $subject->id)->exists(),
            'edc_subject_id',
            'This EDC subject is already randomized in IWRS.'
        );

        $randomizationValidationError = $this->validateSubjectForRandomization($user, $subject);
        if ($randomizationValidationError) {
            $this->ensure(false, 'edc_subject_id', $randomizationValidationError);
        }

        DB::transaction(function () use ($subject, $data, $user): void {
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
                'performed_by_user_id' => $user->id,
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
                $user
            );
        });
    }

    public function resetEdcRandomizationMarker(User $user, int $subjectId, string $ipAddress, ?string $userAgent): void
    {
        $this->ensure(
            $user->isSuperAdmin() || $user->role === User::ROLE_ADMIN,
            'edc_subject_id',
            'Only super-admin or admin can reset an EDC randomization marker.'
        );

        $subject = $this->accessibleSubjectsQuery($user)
            ->with(['study', 'site'])
            ->findOrFail($subjectId);

        $this->ensure(
            ! Randomization::query()->where('edc_subject_id', $subject->id)->exists(),
            'edc_subject_id',
            'This subject already has an IWRS randomization record. Reset is blocked.'
        );

        $this->ensure(
            filled($subject->randomization_number),
            'edc_subject_id',
            'This subject does not currently have an EDC randomization number to clear.'
        );

        $normalizedStatus = strtolower(trim((string) $subject->status));
        $this->ensure(
            in_array($normalizedStatus, $this->recoverableRandomizationStatuses, true),
            'edc_subject_id',
            'Only screened or enrolled subjects can be reset from this recovery action.'
        );

        DB::transaction(function () use ($subject, $user, $ipAddress, $userAgent): void {
            $oldValues = [
                'status' => $subject->status,
                'randomization_number' => $subject->randomization_number,
            ];

            $subject->forceFill([
                'randomization_number' => null,
            ])->save();

            $this->createAuditTrail(
                'edc_randomization_marker_reset',
                EdcSubject::class,
                $subject->id,
                $subject->study_id,
                $subject->site_id,
                $subject->id,
                $user,
                $ipAddress,
                $userAgent,
                [
                    'old_values' => $oldValues,
                    'new_values' => [
                        'status' => $subject->status,
                        'randomization_number' => null,
                    ],
                    'reason' => 'Cleared stale EDC randomization number so the subject can re-enter IWRS randomization flow.',
                ]
            );
        });
    }

    public function dispense(User $user, array $data): void
    {
        $randomization = $this->scopeIwrsQueryForUser($user, Randomization::query(), 'edc_study_id', 'edc_site_id')
            ->findOrFail($data['randomization_id']);
        $kit = $this->scopeIwrsQueryForUser($user, Kit::query(), 'edc_study_id', 'edc_site_id')
            ->findOrFail($data['kit_id']);
        $visit = null;

        if (! empty($data['visit_id'])) {
            $visit = $this->accessibleVisitsQuery($user)
                ->where('study_id', $randomization->edc_study_id)
                ->where('site_id', $randomization->edc_site_id)
                ->where('subject_id', $randomization->edc_subject_id)
                ->findOrFail($data['visit_id']);
        }

        $subject = $this->accessibleSubjectsQuery($user)->findOrFail($randomization->edc_subject_id);

        $this->ensure(! $randomization->kit_id, 'randomization_id', 'A kit has already been dispensed for this randomization.');
        $this->ensure($kit->status === 'available', 'kit_id', 'Selected kit is not available.');
        $this->ensure((int) $kit->edc_study_id === (int) $randomization->edc_study_id, 'kit_id', 'Selected kit belongs to another study.');
        $this->ensure(
            ! $kit->edc_site_id || (int) $kit->edc_site_id === (int) $randomization->edc_site_id,
            'kit_id',
            'Selected kit is assigned to another site.'
        );
        $this->ensure(
            ! $kit->randomization_arm_id || (int) $kit->randomization_arm_id === (int) $randomization->randomization_arm_id,
            'kit_id',
            'Selected kit does not match the randomized arm.'
        );

        $dispensationValidationErrors = $this->validateSubjectForDispensation($subject, $randomization, $visit);
        if ($dispensationValidationErrors !== []) {
            throw \Illuminate\Validation\ValidationException::withMessages($dispensationValidationErrors);
        }

        if ($visit) {
            $this->ensure(
                ! KitAssignment::query()
                    ->where('subject_id', $randomization->edc_subject_id)
                    ->where('visit_id', $visit->id)
                    ->whereIn('status', ['assigned', 'dispensed'])
                    ->exists(),
                'visit_id',
                'A dispensation already exists for this subject and visit.'
            );
        }

        $drugKit = DrugKit::query()
            ->with('inventory')
            ->where('kit_number', $kit->kit_number)
            ->first();

        if ($drugKit?->inventory) {
            $this->ensure($drugKit->inventory->status === 'available', 'kit_id', 'The linked IWRS inventory row is not available for dispensation.');
            $this->ensure(
                ! $drugKit->inventory->site_id || (int) $drugKit->inventory->site_id === (int) $randomization->edc_site_id,
                'kit_id',
                'The linked IWRS inventory row is assigned to another site.'
            );
        }

        DB::transaction(function () use ($randomization, $kit, $visit, $drugKit, $user): void {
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
                    'assigned_by_user_id' => $user->id,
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
                $user
            );
        });
    }

    public function storeReturn(User $user, array $data): void
    {
        $assignment = $this->scopeIwrsQueryForUser($user, KitAssignment::query(), 'study_id', 'site_id')
            ->with('drugKit')
            ->findOrFail($data['kit_assignment_id']);

        $this->ensure(
            ! KitReturn::query()->where('kit_assignment_id', $assignment->id)->exists(),
            'kit_assignment_id',
            'A return has already been recorded for this assignment.'
        );

        DB::transaction(function () use ($assignment, $data, $user): void {
            $return = KitReturn::query()->create([
                'kit_assignment_id' => $assignment->id,
                'drug_kit_id' => $assignment->drug_kit_id,
                'return_number' => $this->nextReturnNumber($assignment->study_id),
                'returned_at' => now(),
                'condition' => $data['condition'] ?? 'returned',
                'quantity_returned' => $data['quantity_returned'] ?? 1,
                'accountability_notes' => $data['accountability_notes'] ?? null,
                'received_by_user_id' => $user->id,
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
                $user
            );
        });
    }

    public function storeReplacement(User $user, array $data): bool
    {
        $assignment = $this->scopeIwrsQueryForUser($user, KitAssignment::query(), 'study_id', 'site_id')
            ->with(['drugKit', 'randomization'])
            ->findOrFail($data['kit_assignment_id']);

        $replacementKit = null;
        if (! empty($data['replacement_drug_kit_id'])) {
            $replacementKit = $this->scopedDrugKitsForUser($user)
                ->findOrFail($data['replacement_drug_kit_id']);

            $this->ensure(
                (int) $replacementKit->study_id === (int) $assignment->study_id,
                'replacement_drug_kit_id',
                'Replacement kit belongs to another study.'
            );

            $this->ensure(
                $replacementKit->status === 'available',
                'replacement_drug_kit_id',
                'Replacement kit is not available.'
            );
        }

        DB::transaction(function () use ($assignment, $replacementKit, $data, $user): void {
            $replacement = ReplacementKitRequest::query()->create([
                'kit_assignment_id' => $assignment->id,
                'replacement_drug_kit_id' => $replacementKit?->id,
                'status' => $replacementKit ? 'approved' : 'pending',
                'reason' => $data['reason'],
                'requested_by_user_id' => $user->id,
                'approved_by_user_id' => $replacementKit ? $user->id : null,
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
                    'assigned_by_user_id' => $user->id,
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
                $user
            );
        });

        return (bool) $replacementKit;
    }

    public function cancelReplacement(User $user, int $replacementRequestId, string $ipAddress, ?string $userAgent): void
    {
        $replacement = ReplacementKitRequest::query()
            ->whereHas('assignment', fn ($query) => $this->scopeIwrsQueryForUser($user, $query, 'study_id', 'site_id'))
            ->with('assignment')
            ->findOrFail($replacementRequestId);

        $this->ensure($replacement->status === 'pending', 'replacement_request_id', 'Only pending replacement requests can be cancelled.');

        $oldValues = [
            'status' => $replacement->status,
            'reason' => $replacement->reason,
        ];

        $replacement->update(['status' => 'cancelled']);

        $this->createAuditTrail(
            'replacement_request_cancelled',
            ReplacementKitRequest::class,
            $replacement->id,
            $replacement->assignment?->study_id,
            $replacement->assignment?->site_id,
            $replacement->assignment?->subject_id,
            $user,
            $ipAddress,
            $userAgent,
            [
                'old_values' => $oldValues,
                'new_values' => ['status' => 'cancelled'],
                'reason' => 'Replacement request cancelled before fulfillment.',
            ]
        );
    }

    public function storeUnblinding(User $user, array $data, string $ipAddress, ?string $userAgent): void
    {
        $this->ensure(
            $user->isSuperAdmin() || in_array($user->role, [User::ROLE_ADMIN, User::ROLE_PI, User::ROLE_INVESTIGATOR, User::ROLE_STUDY_MANAGER], true),
            'randomization_id',
            'You are not authorized to perform emergency unblinding.'
        );

        $randomization = $this->scopeIwrsQueryForUser($user, Randomization::query(), 'edc_study_id', 'edc_site_id')
            ->with('arm')
            ->findOrFail($data['randomization_id']);

        $this->ensure(
            ! UnblindingEvent::query()->where('randomization_id', $randomization->id)->exists(),
            'randomization_id',
            'This subject has already been unblinded.'
        );

        DB::transaction(function () use ($randomization, $data, $user, $ipAddress, $userAgent): void {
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

            $this->createAuditTrail(
                'emergency_unblinding',
                UnblindingEvent::class,
                $event->id,
                $randomization->edc_study_id,
                $randomization->edc_site_id,
                $randomization->edc_subject_id,
                $user,
                $ipAddress,
                $userAgent,
                [
                    'new_values' => $event->revealed_payload,
                    'reason' => $data['reason'],
                    'signature_meaning' => 'Emergency unblinding medically required',
                ]
            );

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

    private function validateSubjectForRandomization(User $user, EdcSubject $subject): ?string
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

        $screeningVisit = $this->accessibleVisitsQuery($user)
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

    private function accessibleVisitsQuery(User $user)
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
