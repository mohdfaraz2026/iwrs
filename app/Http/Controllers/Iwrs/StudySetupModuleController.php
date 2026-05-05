<?php

namespace App\Http\Controllers\Iwrs;

use App\Models\IwrsStudySetting;
use App\Models\Randomization;
use App\Models\RandomizationArm;
use App\Models\RandomizationBlock;
use App\Models\RandomizationListEntry;
use App\Models\RandomizationScheme;
use App\Models\RandomizationStratum;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class StudySetupModuleController extends AbstractModuleController
{
  public function randomization(): View
  {
    return $this->randomizationDesign();
  }

  public function randomizationDesign(): View
  {
    $user = Auth::user();
    $studies = $this->accessibleStudiesQuery($user)->get();
    $studyMap = $studies->keyBy('id');
    $randomizedSubjectIds = Randomization::query()
      ->pluck('edc_subject_id')
      ->filter()
      ->all();
    $subjects = $this->accessibleSubjectsQuery($user)
      ->with(['study', 'site'])
      ->whereNotIn('id', $randomizedSubjectIds)
      ->where(function ($query): void {
        $query->whereNull('randomization_number')
          ->orWhere('randomization_number', '');
      })
      ->limit(100)
      ->get();
    $activeSchemes = $this->scopeIwrsQueryForUser($user, RandomizationScheme::query(), 'study_id', null)
      ->whereIn('status', ['approved', 'active', 'draft'])
      ->orderBy('study_id')
      ->orderBy('name')
      ->get();

    $studySettingsQuery = $this->scopeIwrsQueryForUser($user, IwrsStudySetting::query(), 'study_id', null)->latest();
    $schemesQuery = $this->scopeIwrsQueryForUser($user, RandomizationScheme::query(), 'study_id', null)->latest();
    $randomizationsQuery = $this->scopeIwrsQueryForUser($user, Randomization::query(), 'edc_study_id', 'edc_site_id')->latest();

    $studySettings = $studySettingsQuery->limit(25)->get();
    $schemes = $schemesQuery->limit(25)->get();
    $randomizations = $randomizationsQuery->limit(25)->get();

    $studySettingsCount = (clone $studySettingsQuery)->toBase()->getCountForPagination();
    $schemesCount = (clone $schemesQuery)->toBase()->getCountForPagination();
    $randomizationsCount = (clone $randomizationsQuery)->toBase()->getCountForPagination();

    return view('iwrs.study-setup.randomization-design', [
      'title' => 'Randomization Design',
      'description' => 'Study-level RTSM setup, active randomization schemes, and subject randomization activity.',
      'subnav' => $this->studySetupSubnav('randomization-design'),
      'studies' => $studies,
      'studyMap' => $studyMap,
      'subjects' => $subjects,
      'activeSchemes' => $activeSchemes,
      'studySettings' => $studySettings,
      'schemes' => $schemes,
      'randomizations' => $randomizations,
      'studySettingsCount' => $studySettingsCount,
      'schemesCount' => $schemesCount,
      'randomizationsCount' => $randomizationsCount,
    ]);
  }

  public function strataBlocks(): View
  {
    $user = Auth::user();

    $sections = [
      $this->section('Strata', RandomizationStratum::query()->whereHas('scheme', fn(Builder $query) => $this->scopeIwrsQueryForUser($user, $query, 'study_id', null))->latest(), ['randomization_scheme_id', 'stratum_key', 'is_active', 'factors']),
      $this->section('Blocks', RandomizationBlock::query()->whereHas('stratum.scheme', fn(Builder $query) => $this->scopeIwrsQueryForUser($user, $query, 'study_id', null))->latest(), ['randomization_stratum_id', 'block_number', 'block_size', 'status']),
      $this->section('List Entries', RandomizationListEntry::query()->whereHas('block.stratum.scheme', fn(Builder $query) => $this->scopeIwrsQueryForUser($user, $query, 'study_id', null))->latest(), ['randomization_block_id', 'randomization_arm_id', 'sequence_number', 'assignment_code', 'is_allocated', 'allocated_randomization_id']),
    ];

    return view('iwrs.study-setup.strata-blocks', [
      'title' => 'Strata & Blocks',
      'description' => 'Stratification factors, block structure, and pre-generated allocation list entries.',
      'subnav' => $this->studySetupSubnav('strata-blocks'),
      'sections' => $sections,
    ]);
  }

  public function treatmentArms(): View
  {
    $user = Auth::user();
    $sections = [
      $this->section('Treatment Arms', $this->scopeIwrsQueryForUser($user, RandomizationArm::query(), 'edc_study_id', null)->latest(), ['edc_study_id', 'name', 'code', 'blinded_label', 'ratio', 'is_active']),
    ];

    return view('iwrs.study-setup.treatment-arms', [
      'title' => 'Treatment Arms',
      'description' => 'Treatment arm definitions, blinded labels, allocation ratios, and activation status.',
      'subnav' => $this->studySetupSubnav('treatment-arms'),
      'sections' => $sections,
      ...$this->treatmentArmFormData(),
    ]);
  }
}
