<?php

namespace App\Services\Iwrs\PageData;

use App\Models\DrugKit;
use App\Models\KitAssignment;
use App\Models\KitInventory;
use App\Models\KitReturn;
use App\Models\Randomization;
use App\Models\ReplacementKitRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class SupplyPageDataService extends BaseModulePageDataService
{
    public function overview(User $user): array
    {
        $data = $this->supplyFormData($user);
        $data['overviewCards'] = [
            [
                'title' => 'Kits',
                'description' => 'Register and maintain blinded kit master records.',
                'url' => route('iwrs.modules.drug-supply.kits'),
                'icon' => 'mdi mdi-pill',
            ],
            [
                'title' => 'Inventory',
                'description' => 'Review kit locations and apply inventory status changes.',
                'url' => route('iwrs.modules.drug-supply.inventory'),
                'icon' => 'mdi mdi-warehouse',
            ],
            [
                'title' => 'Dispensing',
                'description' => 'Dispense available kits against randomizations and review active assignments.',
                'url' => route('iwrs.modules.drug-supply.dispensing'),
                'icon' => 'mdi mdi-package-variant-closed',
            ],
            [
                'title' => 'Returns & Replacements',
                'description' => 'Record kit returns and manage replacement requests from one focused page.',
                'url' => route('iwrs.modules.drug-supply.returns'),
                'icon' => 'mdi mdi-refresh-circle',
            ],
            [
                'title' => 'Reconciliation',
                'description' => 'Review accountability mismatches across kit, inventory, assignment, shipment, and return records.',
                'url' => route('iwrs.modules.drug-supply.reconciliation'),
                'icon' => 'mdi mdi-clipboard-check-multiple-outline',
            ],
        ];

        return [
            'title' => 'Drug Supply',
            'description' => 'Supply workflow is now split into smaller submodules so teams can work on kits, dispensing, returns, and reconciliation separately.',
            'subnav' => $this->supplySubnav('overview'),
            ...$data,
        ];
    }

    public function kits(User $user, ?int $editId = null): array
    {
        $data = $this->supplyFormData($user);
        $editKit = $editId
            ? $this->scopeIwrsQueryForUser($user, Kit::query(), 'edc_study_id', 'edc_site_id')->findOrFail($editId)
            : null;

        return [
            'title' => 'Kits',
            'description' => 'Create, edit, and review kit master records separately from inventory actions.',
            'subnav' => $this->supplySubnav('kits'),
            'editKit' => $editKit,
            ...$data,
        ];
    }

    public function inventory(User $user): array
    {
        return [
            'title' => 'Inventory',
            'description' => 'Apply kit status and location actions on a dedicated inventory page.',
            'subnav' => $this->supplySubnav('inventory'),
            'editKit' => null,
            ...$this->supplyFormData($user),
        ];
    }

    public function dispensing(User $user): array
    {
        return [
            'title' => 'Dispensing',
            'description' => 'Use this page for subject-facing kit dispensation and active assignment review.',
            'subnav' => $this->supplySubnav('dispensing'),
            'sections' => [
                $this->section('Assignments', $this->scopeIwrsQueryForUser($user, KitAssignment::query(), 'study_id', 'site_id')->latest(), ['study_id', 'site_id', 'subject_id', 'visit_id', 'assignment_number', 'status', 'assigned_at']),
                $this->section('Randomizations Pending Kit', $this->scopeIwrsQueryForUser($user, Randomization::query()->whereNull('kit_id'), 'edc_study_id', 'edc_site_id')->latest(), ['edc_study_id', 'edc_site_id', 'edc_subject_id', 'randomization_number', 'randomization_arm_id', 'randomized_at']),
            ],
            ...$this->supplyFormData($user),
        ];
    }

    public function returnsReplacements(User $user): array
    {
        return [
            'title' => 'Returns & Replacements',
            'description' => 'Keep return recording and replacement requests together so accountability follow-up is easier to read.',
            'subnav' => $this->supplySubnav('returns'),
            'sections' => [
                $this->section('Returns', KitReturn::query()->whereHas('assignment', fn (Builder $query) => $this->scopeIwrsQueryForUser($user, $query, 'study_id', 'site_id'))->latest(), ['kit_assignment_id', 'drug_kit_id', 'return_number', 'condition', 'returned_at']),
                $this->section('Replacement Requests', ReplacementKitRequest::query()->whereHas('assignment', fn (Builder $query) => $this->scopeIwrsQueryForUser($user, $query, 'study_id', 'site_id'))->latest(), ['kit_assignment_id', 'replacement_drug_kit_id', 'status', 'reason']),
            ],
            ...$this->supplyFormData($user),
        ];
    }

    public function reconciliation(User $user): array
    {
        return [
            'title' => 'Reconciliation',
            'description' => 'Review cross-table accountability checks without the operational forms crowding the same screen.',
            'subnav' => $this->supplySubnav('reconciliation'),
            ...$this->supplyFormData($user),
        ];
    }
}
