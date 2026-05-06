<?php

namespace App\Http\Controllers\Iwrs;

use App\Http\Controllers\Controller;
use App\Services\Iwrs\PageData\StudySetupPageDataService;
use App\Services\Iwrs\Workflow\StudySetupWorkflowService;
use App\Services\Iwrs\Workflow\SubjectWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class StudySetupModuleController extends Controller
{
  public function randomization(StudySetupPageDataService $pageData): View
  {
    return $this->randomizationDesign($pageData);
  }

  public function randomizationDesign(StudySetupPageDataService $pageData): View
  {
    return view('iwrs.study-setup.randomization-design', $pageData->randomizationDesign(Auth::user()));
  }

  public function studySettings(Request $request, StudySetupPageDataService $pageData): View
  {
    return view('iwrs.study-setup.study-settings', $pageData->studySettings(Auth::user(), $request->integer('edit') ?: null));
  }

  public function schemes(Request $request, StudySetupPageDataService $pageData): View
  {
    return view('iwrs.study-setup.schemes', $pageData->schemes(Auth::user(), $request->integer('edit') ?: null));
  }

  public function strataBlocks(StudySetupPageDataService $pageData): View
  {
    return view('iwrs.study-setup.strata-blocks', $pageData->strataBlocks(Auth::user()));
  }

  public function storeStratum(Request $request, StudySetupWorkflowService $workflow): RedirectResponse
  {
    $data = $request->validate([
      'randomization_stratum_id' => ['nullable', 'integer'],
      'randomization_scheme_id' => ['required', 'integer'],
      'stratum_key' => ['required', 'string', 'max:255'],
      'factors_input' => ['nullable', 'string'],
      'is_active' => ['required', 'boolean'],
    ]);

    $workflow->upsertStratum($request->user(), [
      'randomization_stratum_id' => $data['randomization_stratum_id'] ?? null,
      'randomization_scheme_id' => $data['randomization_scheme_id'],
      'stratum_key' => $data['stratum_key'],
      'factors' => $this->parseFactorsInput($data['factors_input'] ?? null),
      'is_active' => (bool) $data['is_active'],
    ], $request->ip(), $request->userAgent());

    return redirect()->route('iwrs.modules.strata-blocks')->with('status', 'Stratum saved.');
  }

  public function storeBlock(Request $request, StudySetupWorkflowService $workflow): RedirectResponse
  {
    $data = $request->validate([
      'randomization_block_id' => ['nullable', 'integer'],
      'randomization_stratum_id' => ['required', 'integer'],
      'block_number' => ['required', 'integer', 'min:1'],
      'block_size' => ['required', 'integer', 'min:1'],
      'status' => ['required', 'in:draft,ready,active,closed'],
    ]);

    $workflow->upsertBlock($request->user(), $data, $request->ip(), $request->userAgent());

    return redirect()->route('iwrs.modules.strata-blocks')->with('status', 'Block saved.');
  }

  public function storeListEntry(Request $request, StudySetupWorkflowService $workflow): RedirectResponse
  {
    $data = $request->validate([
      'randomization_list_entry_id' => ['nullable', 'integer'],
      'randomization_block_id' => ['required', 'integer'],
      'randomization_arm_id' => ['required', 'integer'],
      'sequence_number' => ['required', 'integer', 'min:1'],
      'assignment_code' => ['required', 'string', 'max:100'],
    ]);

    $workflow->upsertListEntry($request->user(), $data, $request->ip(), $request->userAgent());

    return redirect()->route('iwrs.modules.strata-blocks')->with('status', 'List entry saved.');
  }

  public function deactivateStratum(Request $request, StudySetupWorkflowService $workflow): RedirectResponse
  {
    $data = $request->validate([
      'randomization_stratum_id' => ['required', 'integer'],
    ]);

    $workflow->deactivateStratum($request->user(), (int) $data['randomization_stratum_id'], $request->ip(), $request->userAgent());

    return redirect()->route('iwrs.modules.strata-blocks')->with('status', 'Stratum deactivated.');
  }

  public function deleteBlock(Request $request, StudySetupWorkflowService $workflow): RedirectResponse
  {
    $data = $request->validate([
      'randomization_block_id' => ['required', 'integer'],
    ]);

    $workflow->deleteBlock($request->user(), (int) $data['randomization_block_id'], $request->ip(), $request->userAgent());

    return redirect()->route('iwrs.modules.strata-blocks')->with('status', 'Block deleted.');
  }

  public function deleteListEntry(Request $request, StudySetupWorkflowService $workflow): RedirectResponse
  {
    $data = $request->validate([
      'randomization_list_entry_id' => ['required', 'integer'],
    ]);

    $workflow->deleteListEntry($request->user(), (int) $data['randomization_list_entry_id'], $request->ip(), $request->userAgent());

    return redirect()->route('iwrs.modules.strata-blocks')->with('status', 'List entry deleted.');
  }

  public function treatmentArms(Request $request, StudySetupPageDataService $pageData): View
  {
    return view('iwrs.study-setup.treatment-arms', $pageData->treatmentArms(Auth::user(), $request->integer('edit') ?: null));
  }

  public function storeStudySetting(Request $request, StudySetupWorkflowService $workflow): RedirectResponse
  {
    $data = $request->validate([
      'study_setting_id' => ['nullable', 'integer'],
      'study_id' => ['required', 'integer'],
      'is_blinded' => ['required', 'boolean'],
      'randomization_number_prefix' => ['required', 'string', 'max:25'],
      'randomization_number_next' => ['required', 'integer', 'min:1'],
      'kit_number_prefix' => ['nullable', 'string', 'max:25'],
      'status' => ['required', 'in:draft,approved,active,inactive'],
      'settings_json' => ['nullable', 'string'],
    ]);

    $settings = null;
    if (filled($data['settings_json'] ?? null)) {
      $settings = json_decode($data['settings_json'], true);
      if (json_last_error() !== JSON_ERROR_NONE) {
        return back()->withErrors(['settings_json' => 'Settings JSON must be valid JSON.'])->withInput();
      }
    }

    $workflow->upsertStudySetting($request->user(), [
      'study_setting_id' => $data['study_setting_id'] ?? null,
      'study_id' => $data['study_id'],
      'is_blinded' => (bool) $data['is_blinded'],
      'randomization_number_prefix' => $data['randomization_number_prefix'],
      'randomization_number_next' => $data['randomization_number_next'],
      'kit_number_prefix' => $data['kit_number_prefix'] ?? null,
      'status' => $data['status'],
      'settings' => $settings,
    ], $request->ip(), $request->userAgent());

    return redirect()->route('iwrs.modules.study-settings')->with('status', 'Study settings saved.');
  }

  public function storeScheme(Request $request, StudySetupWorkflowService $workflow): RedirectResponse
  {
    $data = $request->validate([
      'randomization_scheme_id' => ['nullable', 'integer'],
      'study_id' => ['required', 'integer'],
      'name' => ['required', 'string', 'max:255'],
      'method' => ['required', 'in:block,block_stratified,simple'],
      'block_sizes_input' => ['nullable', 'string', 'max:255'],
      'stratification_factors_input' => ['nullable', 'string', 'max:255'],
      'allocation_mode' => ['required', 'in:pre_generated_list,dynamic'],
      'is_blinded' => ['required', 'boolean'],
      'status' => ['required', 'in:draft,approved,active,inactive'],
    ]);

    $blockSizes = collect(explode(',', (string) ($data['block_sizes_input'] ?? '')))
      ->map(fn ($value) => (int) trim($value))
      ->filter(fn ($value) => $value > 0)
      ->values()
      ->all();

    $stratificationFactors = collect(explode(',', (string) ($data['stratification_factors_input'] ?? '')))
      ->map(fn ($value) => trim($value))
      ->filter()
      ->values()
      ->all();

    $workflow->upsertScheme($request->user(), [
      'randomization_scheme_id' => $data['randomization_scheme_id'] ?? null,
      'study_id' => $data['study_id'],
      'name' => $data['name'],
      'method' => $data['method'],
      'block_sizes' => $blockSizes,
      'stratification_factors' => $stratificationFactors,
      'allocation_mode' => $data['allocation_mode'],
      'is_blinded' => (bool) $data['is_blinded'],
      'status' => $data['status'],
    ], $request->ip(), $request->userAgent());

    return redirect()->route('iwrs.modules.schemes')->with('status', 'Randomization scheme saved.');
  }

  public function resetRandomizationCandidate(Request $request, SubjectWorkflowService $workflow): RedirectResponse
  {
    $data = $request->validate([
      'edc_subject_id' => ['required', 'integer'],
    ]);

    $workflow->resetEdcRandomizationMarker(
      $request->user(),
      (int) $data['edc_subject_id'],
      $request->ip(),
      $request->userAgent()
    );

    return redirect()->route('iwrs.modules.randomization-design')->with('status', 'EDC randomization marker cleared. The subject is now eligible in the IWRS dropdown.');
  }

  private function parseFactorsInput(?string $input): array
  {
    if (! filled($input)) {
      return [];
    }

    $factors = [];
    foreach (preg_split('/\r\n|\r|\n/', trim($input)) as $line) {
      $line = trim($line);
      if ($line === '') {
        continue;
      }

      [$key, $value] = array_pad(explode(':', $line, 2), 2, null);
      $key = trim((string) $key);
      $value = trim((string) $value);

      if ($key === '') {
        continue;
      }

      $factors[$key] = $value === '' ? null : $value;
    }

    return $factors;
  }
}
