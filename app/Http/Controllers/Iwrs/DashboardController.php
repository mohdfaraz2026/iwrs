<?php

namespace App\Http\Controllers\Iwrs;

use App\Http\Controllers\Controller;
use App\Models\Edc\EdcSite;
use App\Models\Edc\EdcStudy;
use App\Models\Edc\EdcSubject;
use App\Models\Kit;
use App\Models\Randomization;
use App\Models\RandomizationArm;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $studies = EdcStudy::query()
            ->withCount(['sites', 'subjects'])
            ->orderBy('protocol_number')
            ->get();

        $sites = EdcSite::query()
            ->with('study')
            ->orderBy('site_code')
            ->get();

        $subjects = EdcSubject::query()
            ->with(['study', 'site'])
            ->orderByDesc('id')
            ->limit(100)
            ->get();

        $arms = RandomizationArm::query()
            ->orderBy('edc_study_id')
            ->orderBy('name')
            ->get();

        $availableKits = Kit::query()
            ->with('arm')
            ->where('status', 'available')
            ->orderBy('kit_number')
            ->get();

        $recentRandomizations = Randomization::query()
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
        ));
    }

    public function storeArm(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'edc_study_id' => ['required', 'integer'],
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:50'],
            'ratio' => ['required', 'integer', 'min:1', 'max:20'],
        ]);

        EdcStudy::query()->findOrFail($data['edc_study_id']);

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

    public function storeKit(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'edc_study_id' => ['required', 'integer'],
            'edc_site_id' => ['nullable', 'integer'],
            'randomization_arm_id' => ['nullable', 'integer', 'exists:randomization_arms,id'],
            'kit_number' => ['required', 'string', 'max:100', 'unique:kits,kit_number'],
            'expires_at' => ['nullable', 'date'],
        ]);

        EdcStudy::query()->findOrFail($data['edc_study_id']);

        if (! empty($data['edc_site_id'])) {
            EdcSite::query()
                ->where('study_id', $data['edc_study_id'])
                ->findOrFail($data['edc_site_id']);
        }

        if (! empty($data['randomization_arm_id'])) {
            RandomizationArm::query()
                ->where('edc_study_id', $data['edc_study_id'])
                ->findOrFail($data['randomization_arm_id']);
        }

        Kit::query()->create($data + ['status' => 'available']);

        return back()->with('status', 'Kit added to IWRS inventory.');
    }

    public function randomize(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'edc_subject_id' => ['required', 'integer'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $subject = EdcSubject::query()->with(['study', 'site'])->findOrFail($data['edc_subject_id']);

        if (Randomization::query()->where('edc_subject_id', $subject->id)->exists()) {
            return back()->withErrors(['edc_subject_id' => 'This EDC subject is already randomized in IWRS.']);
        }

        $arm = $this->nextArmForStudy((int) $subject->study_id);

        if (! $arm) {
            return back()->withErrors(['edc_subject_id' => 'Create at least one active arm for this study before randomizing.']);
        }

        DB::transaction(function () use ($subject, $arm, $data): void {
            $randomization = Randomization::query()->create([
                'edc_study_id' => $subject->study_id,
                'edc_site_id' => $subject->site_id,
                'edc_subject_id' => $subject->id,
                'randomization_arm_id' => $arm->id,
                'randomization_number' => $this->nextRandomizationNumber(),
                'randomized_at' => now(),
                'notes' => $data['notes'] ?? null,
            ]);

            $subject->forceFill([
                'randomization_number' => $randomization->randomization_number,
                'status' => 'randomized',
            ])->save();
        });

        return back()->with('status', 'Subject randomized and EDC subject updated.');
    }

    public function dispense(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'randomization_id' => ['required', 'integer', 'exists:randomizations,id'],
            'kit_id' => ['required', 'integer', 'exists:kits,id'],
        ]);

        $randomization = Randomization::query()->findOrFail($data['randomization_id']);
        $kit = Kit::query()->findOrFail($data['kit_id']);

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

        DB::transaction(function () use ($randomization, $kit): void {
            $kit->update([
                'status' => 'dispensed',
                'dispensed_at' => now(),
            ]);

            $randomization->update([
                'kit_id' => $kit->id,
                'dispensed_at' => now(),
            ]);
        });

        return back()->with('status', 'Kit dispensed.');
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

    private function nextRandomizationNumber(): string
    {
        $nextId = ((int) Randomization::query()->max('id')) + 1;

        return 'IWRS-'.now()->format('ymd').'-'.str_pad((string) $nextId, 4, '0', STR_PAD_LEFT);
    }
}
