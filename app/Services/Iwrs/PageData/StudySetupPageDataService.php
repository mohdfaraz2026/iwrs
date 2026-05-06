<?php

namespace App\Services\Iwrs\PageData;

use App\Models\IwrsStudySetting;
use App\Models\Randomization;
use App\Models\RandomizationArm;
use App\Models\RandomizationBlock;
use App\Models\RandomizationListEntry;
use App\Models\RandomizationScheme;
use App\Models\RandomizationStratum;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class StudySetupPageDataService extends BaseModulePageDataService
{
    public function randomizationDesign(User $user): array
    {
        $formData = $this->randomizationFormData($user);
        $studies = $formData['studies'];
        $studyMap = $studies->keyBy('id');

        $randomizationsQuery = $this->scopeIwrsQueryForUser($user, Randomization::query(), 'edc_study_id', 'edc_site_id')->latest();

        return [
            'title' => 'Randomization Design',
            'description' => 'Study-level RTSM setup, active randomization schemes, and subject randomization activity.',
            'subnav' => $this->studySetupSubnav('randomization-design'),
            ...$formData,
            'studyMap' => $studyMap,
            'randomizations' => $randomizationsQuery->limit(25)->get(),
            'randomizationsCount' => (clone $randomizationsQuery)->toBase()->getCountForPagination(),
        ];
    }

    public function studySettings(User $user, ?int $editId = null): array
    {
        $studies = $this->accessibleStudiesQuery($user)->get();
        $studyMap = $studies->keyBy('id');
        $settingsQuery = $this->scopeIwrsQueryForUser($user, IwrsStudySetting::query(), 'study_id', null)->latest();
        $settingsRecords = $settingsQuery->limit(25)->get();
        $editSetting = $editId
            ? $this->scopeIwrsQueryForUser($user, IwrsStudySetting::query(), 'study_id', null)->findOrFail($editId)
            : null;
        $usedStudyIds = $settingsRecords->pluck('study_id')->filter()->all();
        $availableStudies = $studies->filter(function ($study) use ($usedStudyIds, $editSetting) {
            if ($editSetting && (int) $editSetting->study_id === (int) $study->id) {
                return true;
            }

            return ! in_array((int) $study->id, $usedStudyIds, true);
        })->values();

        return [
            'title' => 'Study Settings',
            'subnav' => $this->studySetupSubnav('study-settings'),
            'studies' => $studies,
            'availableStudies' => $availableStudies,
            'studyMap' => $studyMap,
            'settingsRecords' => $settingsRecords,
            'settingsCount' => (clone $settingsQuery)->toBase()->getCountForPagination(),
            'editSetting' => $editSetting,
            'statusOptions' => ['draft', 'approved', 'active', 'inactive'],
        ];
    }

    public function schemes(User $user, ?int $editId = null): array
    {
        $studies = $this->accessibleStudiesQuery($user)->get();
        $studyMap = $studies->keyBy('id');
        $schemesQuery = $this->scopeIwrsQueryForUser($user, RandomizationScheme::query(), 'study_id', null)->latest();
        $schemeRecords = $schemesQuery->limit(25)->get();
        $editScheme = $editId
            ? $this->scopeIwrsQueryForUser($user, RandomizationScheme::query(), 'study_id', null)->findOrFail($editId)
            : null;
        $usedStudyIds = $schemeRecords->pluck('study_id')->filter()->all();
        $availableStudies = $studies->filter(function ($study) use ($usedStudyIds, $editScheme) {
            if ($editScheme && (int) $editScheme->study_id === (int) $study->id) {
                return true;
            }

            return ! in_array((int) $study->id, $usedStudyIds, true);
        })->values();

        return [
            'title' => 'Schemes',
            'subnav' => $this->studySetupSubnav('schemes'),
            'studies' => $studies,
            'availableStudies' => $availableStudies,
            'studyMap' => $studyMap,
            'schemeRecords' => $schemeRecords,
            'schemesCount' => (clone $schemesQuery)->toBase()->getCountForPagination(),
            'editScheme' => $editScheme,
            'methodOptions' => [
                'block' => 'Block',
                'block_stratified' => 'Block Stratified',
                'simple' => 'Simple',
            ],
            'allocationModeOptions' => [
                'pre_generated_list' => 'Pre-generated List',
                'dynamic' => 'Dynamic',
            ],
            'statusOptions' => ['draft', 'approved', 'active', 'inactive'],
        ];
    }

    public function strataBlocks(User $user): array
    {
        $requestedSection = request()->string('section')->toString();
        $activeSection = in_array($requestedSection, ['strata', 'blocks', 'entries'], true) ? $requestedSection : 'strata';
        if (request()->integer('edit_block')) {
            $activeSection = 'blocks';
        }
        if (request()->integer('edit_entry')) {
            $activeSection = 'entries';
        }

        $studies = $this->accessibleStudiesQuery($user)->get();
        $studyMap = $studies->keyBy('id');
        $schemeRecords = $this->scopeIwrsQueryForUser($user, RandomizationScheme::query(), 'study_id', null)
            ->orderBy('study_id')
            ->orderBy('name')
            ->get();
        $stratumRecords = RandomizationStratum::query()
            ->whereHas('scheme', fn (Builder $query) => $this->scopeIwrsQueryForUser($user, $query, 'study_id', null))
            ->latest()
            ->limit(50)
            ->get();
        $blockRecords = RandomizationBlock::query()
            ->whereHas('stratum.scheme', fn (Builder $query) => $this->scopeIwrsQueryForUser($user, $query, 'study_id', null))
            ->latest()
            ->limit(50)
            ->get();
        $entryRecords = RandomizationListEntry::query()
            ->whereHas('block.stratum.scheme', fn (Builder $query) => $this->scopeIwrsQueryForUser($user, $query, 'study_id', null))
            ->latest()
            ->limit(75)
            ->get();
        $armRecords = $this->scopeIwrsQueryForUser($user, RandomizationArm::query(), 'edc_study_id', null)
            ->where('is_active', true)
            ->orderBy('edc_study_id')
            ->orderBy('name')
            ->get();

        return [
            'title' => 'Strata & Blocks',
            'subnav' => $this->studySetupSubnav('strata-blocks'),
            'activeSection' => $activeSection,
            'localNav' => [
                ['key' => 'strata', 'label' => 'Strata', 'url' => route('iwrs.modules.strata-blocks', ['section' => 'strata'])],
                ['key' => 'blocks', 'label' => 'Blocks', 'url' => route('iwrs.modules.strata-blocks', ['section' => 'blocks'])],
                ['key' => 'entries', 'label' => 'List Entries', 'url' => route('iwrs.modules.strata-blocks', ['section' => 'entries'])],
            ],
            'studies' => $studies,
            'studyMap' => $studyMap,
            'schemeRecords' => $schemeRecords,
            'schemeMap' => $schemeRecords->keyBy('id'),
            'stratumRecords' => $stratumRecords,
            'stratumMap' => $stratumRecords->keyBy('id'),
            'blockRecords' => $blockRecords,
            'blockMap' => $blockRecords->keyBy('id'),
            'entryRecords' => $entryRecords,
            'armRecords' => $armRecords,
            'armMap' => $armRecords->keyBy('id'),
            'strataCount' => RandomizationStratum::query()->whereHas('scheme', fn (Builder $query) => $this->scopeIwrsQueryForUser($user, $query, 'study_id', null))->count(),
            'blocksCount' => RandomizationBlock::query()->whereHas('stratum.scheme', fn (Builder $query) => $this->scopeIwrsQueryForUser($user, $query, 'study_id', null))->count(),
            'entriesCount' => RandomizationListEntry::query()->whereHas('block.stratum.scheme', fn (Builder $query) => $this->scopeIwrsQueryForUser($user, $query, 'study_id', null))->count(),
            'editStratum' => request()->integer('edit_stratum')
                ? RandomizationStratum::query()->whereHas('scheme', fn (Builder $query) => $this->scopeIwrsQueryForUser($user, $query, 'study_id', null))->findOrFail(request()->integer('edit_stratum'))
                : null,
            'editBlock' => request()->integer('edit_block')
                ? RandomizationBlock::query()->whereHas('stratum.scheme', fn (Builder $query) => $this->scopeIwrsQueryForUser($user, $query, 'study_id', null))->findOrFail(request()->integer('edit_block'))
                : null,
            'editEntry' => request()->integer('edit_entry')
                ? RandomizationListEntry::query()->whereHas('block.stratum.scheme', fn (Builder $query) => $this->scopeIwrsQueryForUser($user, $query, 'study_id', null))->findOrFail(request()->integer('edit_entry'))
                : null,
            'blockStatusOptions' => ['draft', 'ready', 'active', 'closed'],
        ];
    }

    public function treatmentArms(User $user, ?int $editId = null): array
    {
        $studies = $this->accessibleStudiesQuery($user)->get();
        $studyMap = $studies->keyBy('id');
        $armsQuery = $this->scopeIwrsQueryForUser($user, RandomizationArm::query(), 'edc_study_id', null)->latest();
        $armRecords = $armsQuery->limit(50)->get();
        $editArm = $editId
            ? $this->scopeIwrsQueryForUser($user, RandomizationArm::query(), 'edc_study_id', null)->findOrFail($editId)
            : null;

        return [
            'title' => 'Treatment Arms',
            'subnav' => $this->studySetupSubnav('treatment-arms'),
            'studies' => $studies,
            'studyMap' => $studyMap,
            'armRecords' => $armRecords,
            'armsCount' => (clone $armsQuery)->toBase()->getCountForPagination(),
            'editArm' => $editArm,
        ];
    }
}
