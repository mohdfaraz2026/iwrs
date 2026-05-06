<?php

namespace App\Http\Controllers\Iwrs;

use App\Http\Controllers\Controller;
use App\Models\DrugKit;
use App\Models\Edc\EdcSite;
use App\Models\Edc\EdcStudy;
use App\Models\Edc\EdcSubject;
use App\Models\IwrsApiRequest;
use App\Models\IwrsAuditTrail;
use App\Models\IwrsNotificationOutbox;
use App\Models\IwrsStudySetting;
use App\Models\KitInventory;
use App\Models\Randomization;
use App\Models\RandomizationArm;
use App\Models\RandomizationBlock;
use App\Models\RandomizationListEntry;
use App\Models\RandomizationScheme;
use App\Models\RandomizationStratum;
use App\Models\ResupplyRequest;
use App\Models\Shipment;
use App\Models\ShipmentItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DeveloperToolsController extends Controller
{
  public function index(): View
  {
    $edcCounts = [
      ['label' => 'Studies', 'count' => EdcStudy::query()->count()],
      ['label' => 'Sites', 'count' => EdcSite::query()->count()],
      ['label' => 'Subjects', 'count' => EdcSubject::query()->count()],
    ];

    $iwrsCounts = [
      ['label' => 'Study Settings', 'count' => IwrsStudySetting::query()->count()],
      ['label' => 'Treatment Arms', 'count' => RandomizationArm::query()->count()],
      ['label' => 'Randomizations', 'count' => Randomization::query()->count()],
      ['label' => 'Drug Kits', 'count' => DrugKit::query()->count()],
      ['label' => 'Inventory Rows', 'count' => KitInventory::query()->count()],
      ['label' => 'Shipments', 'count' => Shipment::query()->count()],
      ['label' => 'Audit Events', 'count' => IwrsAuditTrail::query()->count()],
    ];

    $tools = [
      [
        'title' => 'Create Sample Data',
        'description' => 'Build a small connected sample dataset in IWRS using the first available EDC study, site, and subject. Useful only for local demo, QA, and developer verification.',
        'action' => route('iwrs.sample-data'),
        'method' => 'POST',
        'button' => 'Create Sample Data',
        'icon' => 'mdi mdi-database-plus-outline',
      ],
    ];

    $hiddenUrl = admin_url('developer-tools');

    return view('iwrs.developer-tools', compact('edcCounts', 'iwrsCounts', 'tools', 'hiddenUrl'));
  }

  public function createSampleData(): RedirectResponse
  {
    $study = EdcStudy::query()->orderBy('id')->first();
    $site = $study ? EdcSite::query()->where('study_id', $study->id)->orderBy('id')->first() : null;
    $subject = $site ? EdcSubject::query()->where('site_id', $site->id)->orderBy('id')->first() : null;

    if (! $study || ! $site || ! $subject) {
      return back()->with('emsg', 'Create at least one EDC study, site, and subject first. IWRS uses those shared IDs.');
    }

    DB::connection('iwrs')->transaction(function () use ($study, $site, $subject): void {
      $userId = Auth::id();

      IwrsStudySetting::query()->updateOrCreate(
        ['study_id' => $study->id],
        [
          'is_blinded' => true,
          'randomization_number_prefix' => 'R' . $study->id,
          'kit_number_prefix' => 'K' . $study->id,
          'status' => 'approved',
          'created_by_user_id' => $userId,
          'approved_by_user_id' => $userId,
          'approved_at' => now(),
        ],
      );

      $active = RandomizationArm::query()->updateOrCreate(
        ['edc_study_id' => $study->id, 'code' => 'A'],
        ['name' => 'Active', 'blinded_label' => 'Treatment A', 'ratio' => 1, 'is_active' => true],
      );

      $placebo = RandomizationArm::query()->updateOrCreate(
        ['edc_study_id' => $study->id, 'code' => 'B'],
        ['name' => 'Placebo', 'blinded_label' => 'Treatment B', 'ratio' => 1, 'is_active' => true],
      );

      $scheme = RandomizationScheme::query()->updateOrCreate(
        ['study_id' => $study->id, 'name' => 'Default Block Stratified Scheme'],
        [
          'method' => 'block_stratified',
          'block_sizes' => [4],
          'stratification_factors' => ['site_id'],
          'allocation_mode' => 'pre_generated_list',
          'is_blinded' => true,
          'status' => 'approved',
          'created_by_user_id' => $userId,
          'approved_by_user_id' => $userId,
          'approved_at' => now(),
        ],
      );

      $stratum = RandomizationStratum::query()->updateOrCreate(
        ['randomization_scheme_id' => $scheme->id, 'stratum_key' => 'site:' . $site->id],
        ['factors' => ['site_id' => $site->id], 'is_active' => true],
      );

      $block = RandomizationBlock::query()->updateOrCreate(
        ['randomization_stratum_id' => $stratum->id, 'block_number' => 1],
        ['block_size' => 4, 'status' => 'open'],
      );

      foreach ([$active, $placebo, $placebo, $active] as $index => $arm) {
        RandomizationListEntry::query()->updateOrCreate(
          ['randomization_block_id' => $block->id, 'sequence_number' => $index + 1],
          ['randomization_arm_id' => $arm->id, 'assignment_code' => 'B1-' . ($index + 1), 'is_allocated' => false],
        );
      }

      $kitA = DrugKit::query()->updateOrCreate(
        ['kit_number' => 'KIT-' . $study->id . '-0001'],
        [
          'study_id' => $study->id,
          'randomization_arm_id' => $active->id,
          'kit_type' => 'treatment',
          'blinded_label' => 'Kit Type A',
          'lot_number' => 'LOT-DEMO',
          'batch_number' => 'BATCH-DEMO',
          'expires_at' => now()->addYear()->toDateString(),
          'status' => 'available',
        ],
      );

      $kitB = DrugKit::query()->updateOrCreate(
        ['kit_number' => 'KIT-' . $study->id . '-0002'],
        [
          'study_id' => $study->id,
          'randomization_arm_id' => $placebo->id,
          'kit_type' => 'treatment',
          'blinded_label' => 'Kit Type B',
          'lot_number' => 'LOT-DEMO',
          'batch_number' => 'BATCH-DEMO',
          'expires_at' => now()->addYear()->toDateString(),
          'status' => 'available',
        ],
      );

      foreach ([$kitA, $kitB] as $kit) {
        KitInventory::query()->updateOrCreate(
          ['drug_kit_id' => $kit->id],
          [
            'study_id' => $study->id,
            'site_id' => $site->id,
            'location_type' => 'site',
            'location_name' => $site->site_code,
            'status' => 'available',
            'received_at' => now(),
          ],
        );
      }

      $shipment = Shipment::query()->updateOrCreate(
        ['shipment_number' => 'SHIP-' . $study->id . '-0001'],
        [
          'study_id' => $study->id,
          'site_id' => $site->id,
          'from_location' => 'Central Depot',
          'to_location' => $site->site_code,
          'carrier' => 'Demo Courier',
          'tracking_number' => 'TRK-DEMO-0001',
          'status' => 'received',
          'shipped_at' => now()->subDay(),
          'received_at' => now(),
          'created_by_user_id' => $userId,
          'received_by_user_id' => $userId,
        ],
      );

      foreach ([$kitA, $kitB] as $kit) {
        ShipmentItem::query()->updateOrCreate([
          'shipment_id' => $shipment->id,
          'drug_kit_id' => $kit->id,
        ]);
      }

      ResupplyRequest::query()->updateOrCreate(
        ['request_number' => 'RS-' . $study->id . '-0001'],
        [
          'study_id' => $study->id,
          'site_id' => $site->id,
          'trigger_type' => 'manual',
          'requested_quantity' => 2,
          'approved_quantity' => 2,
          'status' => 'approved',
          'reason' => 'Demo resupply request for Phase 1 verification.',
          'requested_by_user_id' => $userId,
          'approved_by_user_id' => $userId,
          'approved_at' => now(),
        ],
      );

      IwrsAuditTrail::query()->create([
        'event_type' => 'demo_data_created',
        'study_id' => $study->id,
        'site_id' => $site->id,
        'subject_id' => $subject->id,
        'actor_user_id' => $userId,
        'actor_role' => Auth::user()->role ?? null,
        'source_system' => 'iwrs',
        'new_values' => ['message' => 'Sample RTSM/IWRS records created from EDC identifiers.'],
        'reason' => 'Phase 1 verification',
        'occurred_at' => now(),
      ]);

      IwrsNotificationOutbox::query()->create([
        'notification_type' => 'demo_supply_received',
        'study_id' => $study->id,
        'site_id' => $site->id,
        'subject_id' => $subject->id,
        'recipient_email' => Auth::user()->email,
        'recipient_name' => Auth::user()->name,
        'subject' => 'Demo IWRS supply created',
        'payload' => ['shipment_number' => $shipment->shipment_number],
        'status' => 'pending',
        'queued_at' => now(),
      ]);

      IwrsApiRequest::query()->create([
        'request_id' => 'REQ-' . now()->format('YmdHis') . '-' . $subject->id,
        'source_system' => 'edc',
        'endpoint' => '/api/iwrs/randomize',
        'method' => 'POST',
        'study_id' => $study->id,
        'site_id' => $site->id,
        'subject_id' => $subject->id,
        'request_payload' => ['study_id' => $study->id, 'site_id' => $site->id, 'subject_id' => $subject->id],
        'response_payload' => ['status' => 'demo_logged'],
        'response_status' => 200,
        'idempotency_key' => 'demo-' . $subject->id . '-' . now()->format('YmdHis'),
        'received_at' => now(),
        'responded_at' => now(),
      ]);
    });

    return back()->with('smsg', 'Sample IWRS data created from EDC study/site/subject IDs.');
  }
}
