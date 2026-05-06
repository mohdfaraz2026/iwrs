<?php

namespace App\Services\Iwrs\Workflow;

use App\Models\IwrsStudySetting;
use App\Models\RandomizationArm;
use App\Models\RandomizationBlock;
use App\Models\RandomizationListEntry;
use App\Models\RandomizationScheme;
use App\Models\RandomizationStratum;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class StudySetupWorkflowService extends BaseWorkflowService
{
    public function upsertStudySetting(User $user, array $data, string $ipAddress, ?string $userAgent): IwrsStudySetting
    {
        $this->accessibleStudiesQuery($user)->findOrFail($data['study_id']);

        $setting = null;

        if (! empty($data['study_setting_id'])) {
            $setting = $this->scopeIwrsQueryForUser($user, IwrsStudySetting::query(), 'study_id', null)
                ->findOrFail($data['study_setting_id']);
        }

        $duplicateSetting = $this->scopeIwrsQueryForUser($user, IwrsStudySetting::query(), 'study_id', null)
            ->where('study_id', $data['study_id'])
            ->when($setting, fn ($query) => $query->whereKeyNot($setting->id))
            ->first();

        if ($duplicateSetting) {
            throw ValidationException::withMessages([
                'study_id' => 'This study already has study settings. Please edit the existing record instead of creating another one.',
            ]);
        }

        $payload = [
            'study_id' => $data['study_id'],
            'is_blinded' => (bool) $data['is_blinded'],
            'randomization_number_prefix' => strtoupper(trim((string) $data['randomization_number_prefix'])),
            'randomization_number_next' => (int) $data['randomization_number_next'],
            'kit_number_prefix' => filled($data['kit_number_prefix'] ?? null) ? strtoupper(trim((string) $data['kit_number_prefix'])) : null,
            'status' => $data['status'],
            'settings' => $data['settings'] ?? null,
        ];

        if ($setting) {
            $oldValues = $setting->only([
                'study_id', 'is_blinded', 'randomization_number_prefix', 'randomization_number_next', 'kit_number_prefix', 'status', 'settings',
            ]);
            $setting->update($payload);

            $this->createAuditTrail(
                'study_setting_updated',
                IwrsStudySetting::class,
                $setting->id,
                $setting->study_id,
                null,
                null,
                $user,
                $ipAddress,
                $userAgent,
                [
                    'old_values' => $oldValues,
                    'new_values' => $setting->only([
                        'study_id', 'is_blinded', 'randomization_number_prefix', 'randomization_number_next', 'kit_number_prefix', 'status', 'settings',
                    ]),
                    'reason' => 'Study-level RTSM settings updated.',
                ]
            );

            return $setting;
        }

        $setting = IwrsStudySetting::query()->create($payload + [
            'created_by_user_id' => $user->id,
            'approved_by_user_id' => in_array($data['status'], ['approved', 'active'], true) ? $user->id : null,
            'approved_at' => in_array($data['status'], ['approved', 'active'], true) ? now() : null,
        ]);

        $this->createAuditTrail(
            'study_setting_created',
            IwrsStudySetting::class,
            $setting->id,
            $setting->study_id,
            null,
            null,
            $user,
            $ipAddress,
            $userAgent,
            [
                'new_values' => $setting->only([
                    'study_id', 'is_blinded', 'randomization_number_prefix', 'randomization_number_next', 'kit_number_prefix', 'status', 'settings',
                ]),
                'reason' => 'Study-level RTSM settings created.',
            ]
        );

        return $setting;
    }

    public function upsertScheme(User $user, array $data, string $ipAddress, ?string $userAgent): RandomizationScheme
    {
        $this->accessibleStudiesQuery($user)->findOrFail($data['study_id']);

        $scheme = null;
        if (! empty($data['randomization_scheme_id'])) {
            $scheme = $this->scopeIwrsQueryForUser($user, RandomizationScheme::query(), 'study_id', null)
                ->findOrFail($data['randomization_scheme_id']);
        }

        $duplicateScheme = $this->scopeIwrsQueryForUser($user, RandomizationScheme::query(), 'study_id', null)
            ->where('study_id', $data['study_id'])
            ->when($scheme, fn ($query) => $query->whereKeyNot($scheme->id))
            ->first();

        if ($duplicateScheme) {
            throw ValidationException::withMessages([
                'study_id' => 'This study already has a randomization scheme. Please edit the existing record instead of creating another one.',
            ]);
        }

        $payload = [
            'study_id' => $data['study_id'],
            'name' => trim((string) $data['name']),
            'method' => $data['method'],
            'block_sizes' => $data['block_sizes'],
            'stratification_factors' => $data['stratification_factors'],
            'allocation_mode' => $data['allocation_mode'],
            'is_blinded' => (bool) $data['is_blinded'],
            'status' => $data['status'],
        ];

        if ($scheme) {
            $oldValues = $scheme->only([
                'study_id', 'name', 'method', 'block_sizes', 'stratification_factors', 'allocation_mode', 'is_blinded', 'status',
            ]);
            $updatePayload = $payload;
            if (in_array($data['status'], ['approved', 'active'], true) && ! $scheme->approved_at) {
                $updatePayload['approved_by_user_id'] = $user->id;
                $updatePayload['approved_at'] = now();
            }
            $scheme->update($updatePayload);

            $this->createAuditTrail(
                'randomization_scheme_updated',
                RandomizationScheme::class,
                $scheme->id,
                $scheme->study_id,
                null,
                null,
                $user,
                $ipAddress,
                $userAgent,
                [
                    'old_values' => $oldValues,
                    'new_values' => $scheme->only([
                        'study_id', 'name', 'method', 'block_sizes', 'stratification_factors', 'allocation_mode', 'is_blinded', 'status',
                    ]),
                    'reason' => 'Randomization scheme updated from study setup.',
                ]
            );

            return $scheme;
        }

        $scheme = RandomizationScheme::query()->create($payload + [
            'created_by_user_id' => $user->id,
            'approved_by_user_id' => in_array($data['status'], ['approved', 'active'], true) ? $user->id : null,
            'approved_at' => in_array($data['status'], ['approved', 'active'], true) ? now() : null,
        ]);

        $this->createAuditTrail(
            'randomization_scheme_created',
            RandomizationScheme::class,
            $scheme->id,
            $scheme->study_id,
            null,
            null,
            $user,
            $ipAddress,
            $userAgent,
            [
                'new_values' => $scheme->only([
                    'study_id', 'name', 'method', 'block_sizes', 'stratification_factors', 'allocation_mode', 'is_blinded', 'status',
                ]),
                'reason' => 'Randomization scheme created from study setup.',
            ]
        );

        return $scheme;
    }

    public function storeArm(User $user, array $data): void
    {
        $this->accessibleStudiesQuery($user)->findOrFail($data['edc_study_id']);

        $arm = null;
        if (! empty($data['randomization_arm_id'])) {
            $arm = $this->scopeIwrsQueryForUser($user, RandomizationArm::query(), 'edc_study_id', null)
                ->findOrFail($data['randomization_arm_id']);
        }

        $existingArm = $this->scopeIwrsQueryForUser($user, RandomizationArm::query(), 'edc_study_id', null)
            ->where('edc_study_id', $data['edc_study_id'])
            ->where('code', strtoupper(trim((string) $data['code'])))
            ->when($arm, fn ($query) => $query->whereKeyNot($arm->id))
            ->first();

        if ($existingArm) {
            throw ValidationException::withMessages([
                'code' => 'This study already has a treatment arm with that code. Please use a different arm code.',
            ]);
        }

        $payload = [
            'edc_study_id' => $data['edc_study_id'],
            'name' => trim((string) $data['name']),
            'code' => strtoupper(trim((string) $data['code'])),
            'blinded_label' => filled($data['blinded_label'] ?? null) ? trim((string) $data['blinded_label']) : null,
            'ratio' => $data['ratio'],
            'is_active' => true,
        ];

        if ($arm) {
            $arm->update($payload);

            return;
        }

        RandomizationArm::query()->create($payload);
    }

    public function deactivateArm(User $user, int $armId, string $ipAddress, ?string $userAgent): void
    {
        $arm = $this->scopeIwrsQueryForUser($user, RandomizationArm::query(), 'edc_study_id', null)
            ->findOrFail($armId);

        $this->ensure($arm->is_active, 'randomization_arm_id', 'Treatment arm is already inactive.');

        $oldValues = [
            'is_active' => $arm->is_active,
        ];

        $arm->update(['is_active' => false]);

        $this->createAuditTrail(
            'randomization_arm_deactivated',
            RandomizationArm::class,
            $arm->id,
            $arm->edc_study_id,
            null,
            null,
            $user,
            $ipAddress,
            $userAgent,
            [
                'old_values' => $oldValues,
                'new_values' => ['is_active' => false],
                'reason' => 'Treatment arm deactivated from study setup.',
            ]
        );
    }

    public function deleteArm(User $user, int $armId, string $ipAddress, ?string $userAgent): void
    {
        $arm = $this->scopeIwrsQueryForUser($user, RandomizationArm::query(), 'edc_study_id', null)
            ->withCount(['randomizations', 'listEntries', 'drugKits'])
            ->findOrFail($armId);

        $this->ensure(
            $arm->randomizations_count === 0 && $arm->list_entries_count === 0 && $arm->drug_kits_count === 0,
            'randomization_arm_id',
            'This treatment arm is already in use. Deactivate it instead of deleting.'
        );

        $oldValues = [
            'name' => $arm->name,
            'code' => $arm->code,
            'ratio' => $arm->ratio,
            'is_active' => $arm->is_active,
        ];

        $armId = $arm->id;
        $studyId = $arm->edc_study_id;
        $arm->delete();

        $this->createAuditTrail(
            'randomization_arm_deleted',
            RandomizationArm::class,
            $armId,
            $studyId,
            null,
            null,
            $user,
            $ipAddress,
            $userAgent,
            [
                'old_values' => $oldValues,
                'reason' => 'Unused treatment arm deleted from study setup.',
            ]
        );
    }

    public function deactivateScheme(User $user, int $schemeId, string $ipAddress, ?string $userAgent): void
    {
        $scheme = $this->scopeIwrsQueryForUser($user, RandomizationScheme::query(), 'study_id', null)
            ->findOrFail($schemeId);

        $this->ensure($scheme->status !== 'inactive', 'randomization_scheme_id', 'Randomization scheme is already inactive.');

        $oldValues = [
            'status' => $scheme->status,
        ];

        $scheme->update(['status' => 'inactive']);

        $this->createAuditTrail(
            'randomization_scheme_deactivated',
            RandomizationScheme::class,
            $scheme->id,
            $scheme->study_id,
            null,
            null,
            $user,
            $ipAddress,
            $userAgent,
            [
                'old_values' => $oldValues,
                'new_values' => ['status' => 'inactive'],
                'reason' => 'Randomization scheme deactivated from study setup.',
            ]
        );
    }

    public function upsertStratum(User $user, array $data, string $ipAddress, ?string $userAgent): RandomizationStratum
    {
        $scheme = $this->scopeIwrsQueryForUser($user, RandomizationScheme::query(), 'study_id', null)
            ->findOrFail($data['randomization_scheme_id']);

        $stratum = null;
        if (! empty($data['randomization_stratum_id'])) {
            $stratum = RandomizationStratum::query()
                ->whereHas('scheme', fn ($query) => $this->scopeIwrsQueryForUser($user, $query, 'study_id', null))
                ->findOrFail($data['randomization_stratum_id']);
        }

        $duplicate = RandomizationStratum::query()
            ->where('randomization_scheme_id', $scheme->id)
            ->where('stratum_key', trim((string) $data['stratum_key']))
            ->when($stratum, fn ($query) => $query->whereKeyNot($stratum->id))
            ->first();

        if ($duplicate) {
            throw ValidationException::withMessages([
                'stratum_key' => 'This scheme already has a stratum with that key.',
            ]);
        }

        $payload = [
            'randomization_scheme_id' => $scheme->id,
            'stratum_key' => trim((string) $data['stratum_key']),
            'factors' => $data['factors'] ?? [],
            'is_active' => (bool) $data['is_active'],
        ];

        if ($stratum) {
            $oldValues = $stratum->only(['randomization_scheme_id', 'stratum_key', 'factors', 'is_active']);
            $stratum->update($payload);

            $this->createAuditTrail('randomization_stratum_updated', RandomizationStratum::class, $stratum->id, $scheme->study_id, null, null, $user, $ipAddress, $userAgent, [
                'old_values' => $oldValues,
                'new_values' => $stratum->only(['randomization_scheme_id', 'stratum_key', 'factors', 'is_active']),
                'reason' => 'Stratum updated from study setup.',
            ]);

            return $stratum;
        }

        $stratum = RandomizationStratum::query()->create($payload);

        $this->createAuditTrail('randomization_stratum_created', RandomizationStratum::class, $stratum->id, $scheme->study_id, null, null, $user, $ipAddress, $userAgent, [
            'new_values' => $stratum->only(['randomization_scheme_id', 'stratum_key', 'factors', 'is_active']),
            'reason' => 'Stratum created from study setup.',
        ]);

        return $stratum;
    }

    public function upsertBlock(User $user, array $data, string $ipAddress, ?string $userAgent): RandomizationBlock
    {
        $stratum = RandomizationStratum::query()
            ->whereHas('scheme', fn ($query) => $this->scopeIwrsQueryForUser($user, $query, 'study_id', null))
            ->findOrFail($data['randomization_stratum_id']);

        $block = null;
        if (! empty($data['randomization_block_id'])) {
            $block = RandomizationBlock::query()
                ->whereHas('stratum.scheme', fn ($query) => $this->scopeIwrsQueryForUser($user, $query, 'study_id', null))
                ->findOrFail($data['randomization_block_id']);
        }

        $duplicate = RandomizationBlock::query()
            ->where('randomization_stratum_id', $stratum->id)
            ->where('block_number', (int) $data['block_number'])
            ->when($block, fn ($query) => $query->whereKeyNot($block->id))
            ->first();

        if ($duplicate) {
            throw ValidationException::withMessages([
                'block_number' => 'This stratum already has a block with that number.',
            ]);
        }

        $payload = [
            'randomization_stratum_id' => $stratum->id,
            'block_number' => (int) $data['block_number'],
            'block_size' => (int) $data['block_size'],
            'status' => $data['status'],
        ];

        if ($block) {
            $oldValues = $block->only(['randomization_stratum_id', 'block_number', 'block_size', 'status']);
            $block->update($payload);

            $this->createAuditTrail('randomization_block_updated', RandomizationBlock::class, $block->id, $stratum->scheme->study_id, null, null, $user, $ipAddress, $userAgent, [
                'old_values' => $oldValues,
                'new_values' => $block->only(['randomization_stratum_id', 'block_number', 'block_size', 'status']),
                'reason' => 'Block updated from study setup.',
            ]);

            return $block;
        }

        $block = RandomizationBlock::query()->create($payload);

        $this->createAuditTrail('randomization_block_created', RandomizationBlock::class, $block->id, $stratum->scheme->study_id, null, null, $user, $ipAddress, $userAgent, [
            'new_values' => $block->only(['randomization_stratum_id', 'block_number', 'block_size', 'status']),
            'reason' => 'Block created from study setup.',
        ]);

        return $block;
    }

    public function upsertListEntry(User $user, array $data, string $ipAddress, ?string $userAgent): RandomizationListEntry
    {
        $block = RandomizationBlock::query()
            ->whereHas('stratum.scheme', fn ($query) => $this->scopeIwrsQueryForUser($user, $query, 'study_id', null))
            ->findOrFail($data['randomization_block_id']);
        $arm = $this->scopeIwrsQueryForUser($user, RandomizationArm::query(), 'edc_study_id', null)
            ->where('edc_study_id', $block->stratum->scheme->study_id)
            ->findOrFail($data['randomization_arm_id']);

        $entry = null;
        if (! empty($data['randomization_list_entry_id'])) {
            $entry = RandomizationListEntry::query()
                ->whereHas('block.stratum.scheme', fn ($query) => $this->scopeIwrsQueryForUser($user, $query, 'study_id', null))
                ->findOrFail($data['randomization_list_entry_id']);
        }

        $duplicateSequence = RandomizationListEntry::query()
            ->where('randomization_block_id', $block->id)
            ->where('sequence_number', (int) $data['sequence_number'])
            ->when($entry, fn ($query) => $query->whereKeyNot($entry->id))
            ->first();

        if ($duplicateSequence) {
            throw ValidationException::withMessages([
                'sequence_number' => 'This block already has that sequence number.',
            ]);
        }

        $duplicateCode = RandomizationListEntry::query()
            ->where('randomization_block_id', $block->id)
            ->where('assignment_code', strtoupper(trim((string) $data['assignment_code'])))
            ->when($entry, fn ($query) => $query->whereKeyNot($entry->id))
            ->first();

        if ($duplicateCode) {
            throw ValidationException::withMessages([
                'assignment_code' => 'This block already has that assignment code.',
            ]);
        }

        $payload = [
            'randomization_block_id' => $block->id,
            'randomization_arm_id' => $arm->id,
            'sequence_number' => (int) $data['sequence_number'],
            'assignment_code' => strtoupper(trim((string) $data['assignment_code'])),
        ];

        if ($entry) {
            $this->ensure(! $entry->is_allocated, 'randomization_list_entry_id', 'Allocated list entries cannot be edited.');
            $oldValues = $entry->only(['randomization_block_id', 'randomization_arm_id', 'sequence_number', 'assignment_code']);
            $entry->update($payload);

            $this->createAuditTrail('randomization_list_entry_updated', RandomizationListEntry::class, $entry->id, $block->stratum->scheme->study_id, null, null, $user, $ipAddress, $userAgent, [
                'old_values' => $oldValues,
                'new_values' => $entry->only(['randomization_block_id', 'randomization_arm_id', 'sequence_number', 'assignment_code']),
                'reason' => 'List entry updated from study setup.',
            ]);

            return $entry;
        }

        $entry = RandomizationListEntry::query()->create($payload + [
            'is_allocated' => false,
        ]);

        $this->createAuditTrail('randomization_list_entry_created', RandomizationListEntry::class, $entry->id, $block->stratum->scheme->study_id, null, null, $user, $ipAddress, $userAgent, [
            'new_values' => $entry->only(['randomization_block_id', 'randomization_arm_id', 'sequence_number', 'assignment_code']),
            'reason' => 'List entry created from study setup.',
        ]);

        return $entry;
    }

    public function deactivateStratum(User $user, int $stratumId, string $ipAddress, ?string $userAgent): void
    {
        $stratum = RandomizationStratum::query()
            ->whereHas('scheme', fn ($query) => $this->scopeIwrsQueryForUser($user, $query, 'study_id', null))
            ->findOrFail($stratumId);

        $this->ensure($stratum->is_active, 'randomization_stratum_id', 'Stratum is already inactive.');
        $stratum->update(['is_active' => false]);

        $this->createAuditTrail('randomization_stratum_deactivated', RandomizationStratum::class, $stratum->id, $stratum->scheme->study_id, null, null, $user, $ipAddress, $userAgent, [
            'new_values' => ['is_active' => false],
            'reason' => 'Stratum deactivated from study setup.',
        ]);
    }

    public function deleteBlock(User $user, int $blockId, string $ipAddress, ?string $userAgent): void
    {
        $block = RandomizationBlock::query()
            ->whereHas('stratum.scheme', fn ($query) => $this->scopeIwrsQueryForUser($user, $query, 'study_id', null))
            ->withCount('entries')
            ->findOrFail($blockId);

        $this->ensure($block->entries_count === 0, 'randomization_block_id', 'Delete list entries first before deleting the block.');
        $oldValues = $block->only(['randomization_stratum_id', 'block_number', 'block_size', 'status']);
        $studyId = $block->stratum->scheme->study_id;
        $block->delete();

        $this->createAuditTrail('randomization_block_deleted', RandomizationBlock::class, $blockId, $studyId, null, null, $user, $ipAddress, $userAgent, [
            'old_values' => $oldValues,
            'reason' => 'Unused block deleted from study setup.',
        ]);
    }

    public function deleteListEntry(User $user, int $entryId, string $ipAddress, ?string $userAgent): void
    {
        $entry = RandomizationListEntry::query()
            ->whereHas('block.stratum.scheme', fn ($query) => $this->scopeIwrsQueryForUser($user, $query, 'study_id', null))
            ->findOrFail($entryId);

        $this->ensure(! $entry->is_allocated, 'randomization_list_entry_id', 'Allocated list entries cannot be deleted.');
        $oldValues = $entry->only(['randomization_block_id', 'randomization_arm_id', 'sequence_number', 'assignment_code']);
        $studyId = $entry->block->stratum->scheme->study_id;
        $entry->delete();

        $this->createAuditTrail('randomization_list_entry_deleted', RandomizationListEntry::class, $entryId, $studyId, null, null, $user, $ipAddress, $userAgent, [
            'old_values' => $oldValues,
            'reason' => 'Unused list entry deleted from study setup.',
        ]);
    }
}
