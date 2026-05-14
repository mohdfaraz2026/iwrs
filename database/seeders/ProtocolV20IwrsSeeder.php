<?php

namespace Database\Seeders;

use App\Models\Edc\EdcStudy;
use App\Models\DrugKit;
use App\Models\IwrsStudySetting;
use App\Models\Kit;
use App\Models\KitInventory;
use App\Models\RandomizationArm;
use App\Models\RandomizationBlock;
use App\Models\RandomizationListEntry;
use App\Models\RandomizationScheme;
use App\Models\RandomizationStratum;
use Illuminate\Database\Seeder;

class ProtocolV20IwrsSeeder extends Seeder
{
    public function run(): void
    {
        $study = EdcStudy::query()
            ->where('protocol_number', 'QIU-AC-DFU-2.0')
            ->first();

        if (! $study) {
            $this->command?->warn('EDC study QIU-AC-DFU-2.0 was not found. Run the EDC ProtocolV20Seeder first.');
            return;
        }

        IwrsStudySetting::query()->updateOrCreate(
            ['study_id' => $study->id],
            [
                'is_blinded' => true,
                'randomization_number_prefix' => 'QIU-R',
                'randomization_number_next' => 1,
                'kit_number_prefix' => 'QIU-K',
                'settings' => [
                    'protocol_version' => '2.0',
                    'protocol_date' => '2026-03-30',
                    'planned_sample_size' => 18,
                    'block_size' => 6,
                    'study_arms' => ['Placebo', 'QIU/P', 'QIU/PT'],
                    'emergency_unblinding_requires_medical_necessity' => true,
                ],
                'status' => 'active',
                'approved_at' => now(),
            ],
        );

        $arms = collect([
            ['name' => 'Placebo add-on to standard wound care', 'code' => 'PLACEBO', 'blinded_label' => 'Treatment A'],
            ['name' => 'Raw plant extract QIU/P add-on to standard wound care', 'code' => 'QIU-P', 'blinded_label' => 'Treatment B'],
            ['name' => 'Tissue-culture extract QIU/PT add-on to standard wound care', 'code' => 'QIU-PT', 'blinded_label' => 'Treatment C'],
        ])->mapWithKeys(fn (array $arm) => [
            $arm['code'] => RandomizationArm::query()->updateOrCreate(
                ['edc_study_id' => $study->id, 'code' => $arm['code']],
                [
                    'name' => $arm['name'],
                    'blinded_label' => $arm['blinded_label'],
                    'ratio' => 1,
                    'is_active' => true,
                ],
            ),
        ]);

        $scheme = RandomizationScheme::query()->updateOrCreate(
            ['study_id' => $study->id, 'name' => 'Protocol V2.0 Block Randomization'],
            [
                'method' => 'block',
                'block_sizes' => [6],
                'stratification_factors' => [],
                'allocation_mode' => 'pre_generated_list',
                'is_blinded' => true,
                'seed_hash' => hash('sha256', 'QIU-AC-DFU-2.0|block-size-6|18'),
                'status' => 'active',
                'approved_at' => now(),
            ],
        );

        $stratum = RandomizationStratum::query()->updateOrCreate(
            ['randomization_scheme_id' => $scheme->id, 'stratum_key' => 'ALL'],
            ['factors' => ['site' => 'pooled'], 'is_active' => true],
        );

        $blockSequences = [
            ['PLACEBO', 'QIU-P', 'QIU-PT', 'QIU-P', 'QIU-PT', 'PLACEBO'],
            ['QIU-P', 'PLACEBO', 'QIU-PT', 'PLACEBO', 'QIU-P', 'QIU-PT'],
            ['QIU-PT', 'QIU-P', 'PLACEBO', 'QIU-PT', 'PLACEBO', 'QIU-P'],
        ];

        foreach ($blockSequences as $blockIndex => $sequence) {
            $block = RandomizationBlock::query()->updateOrCreate(
                ['randomization_stratum_id' => $stratum->id, 'block_number' => $blockIndex + 1],
                ['block_size' => 6, 'status' => 'active'],
            );

            foreach ($sequence as $sequenceIndex => $armCode) {
                RandomizationListEntry::query()->updateOrCreate(
                    ['randomization_block_id' => $block->id, 'sequence_number' => $sequenceIndex + 1],
                    [
                        'randomization_arm_id' => $arms[$armCode]->id,
                        'assignment_code' => sprintf('QIU-%02d-%02d', $blockIndex + 1, $sequenceIndex + 1),
                        'is_allocated' => false,
                    ],
                );
            }
        }

        foreach ($blockSequences as $blockIndex => $sequence) {
            foreach ($sequence as $sequenceIndex => $armCode) {
                $kitNumber = sprintf('QIU-K-%03d', ($blockIndex * 6) + $sequenceIndex + 1);
                $arm = $arms[$armCode];

                $legacyKit = Kit::query()->updateOrCreate(
                    ['kit_number' => $kitNumber],
                    [
                        'edc_study_id' => $study->id,
                        'edc_site_id' => null,
                        'randomization_arm_id' => $arm->id,
                        'status' => 'available',
                        'expires_at' => '2026-12-31',
                    ],
                );

                $drugKit = DrugKit::query()->updateOrCreate(
                    ['kit_number' => $kitNumber],
                    [
                        'study_id' => $study->id,
                        'randomization_arm_id' => $arm->id,
                        'kit_type' => 'oral_and_topical',
                        'blinded_label' => $arm->blinded_label,
                        'lot_number' => 'AC-DFU-V20',
                        'batch_number' => sprintf('B%02d', $blockIndex + 1),
                        'manufactured_at' => '2026-03-30',
                        'expires_at' => '2026-12-31',
                        'status' => $legacyKit->status,
                        'metadata' => [
                            'oral_capsule' => '500 mg standardized extract/placebo once daily',
                            'topical_gel' => '5% w/w extract/placebo once daily after wound cleaning',
                            'blinding' => 'Matched capsule and topical presentation',
                            'storage' => 'Light-resistant airtight packaging; controlled temperature and humidity',
                        ],
                    ],
                );

                KitInventory::query()->updateOrCreate(
                    ['drug_kit_id' => $drugKit->id],
                    [
                        'study_id' => $study->id,
                        'site_id' => null,
                        'location_type' => 'depot',
                        'location_name' => 'Central Depot',
                        'status' => 'available',
                        'received_at' => now(),
                    ],
                );
            }
        }
    }
}
