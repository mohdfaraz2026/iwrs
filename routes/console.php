<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use App\Models\IwrsAuditTrail;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('part11:verify-audit-chain', function () {
    $previousHash = null;
    $checked = 0;
    $missing = 0;
    $failed = 0;

    IwrsAuditTrail::query()->orderBy('id')->each(function (IwrsAuditTrail $audit) use (&$previousHash, &$checked, &$missing, &$failed): void {
        if (! $audit->record_hash) {
            $missing++;
            $previousHash = null;
            $this->warn("Audit #{$audit->id} has no hash and cannot be verified.");
            return;
        }

        $expected = hash('sha256', json_encode([
            'previous_hash' => $audit->previous_hash,
            'event_type' => $audit->event_type,
            'auditable_type' => $audit->auditable_type,
            'auditable_id' => $audit->auditable_id,
            'study_id' => $audit->study_id,
            'site_id' => $audit->site_id,
            'subject_id' => $audit->subject_id,
            'actor_user_id' => $audit->actor_user_id,
            'old_values' => $audit->old_values,
            'new_values' => $audit->new_values,
            'reason' => $audit->reason,
            'signature_meaning' => $audit->signature_meaning,
            'occurred_at' => optional($audit->occurred_at)->toJSON(),
        ], JSON_UNESCAPED_SLASHES));

        if ($audit->previous_hash !== $previousHash) {
            $failed++;
            $this->error("Audit #{$audit->id} previous_hash does not match the prior row.");
        }

        if (! hash_equals($expected, $audit->record_hash)) {
            $failed++;
            $this->error("Audit #{$audit->id} record_hash is invalid.");
        }

        $previousHash = $audit->record_hash;
        $checked++;
    });

    $this->info("IWRS audit verification complete. Checked: {$checked}; Missing hash: {$missing}; Failures: {$failed}.");

    return $failed === 0 ? 0 : 1;
})->purpose('Verify the IWRS Part 11 audit hash chain');

Artisan::command('part11:seal-legacy-audits', function () {
    $previousHash = null;
    $sealed = 0;

    IwrsAuditTrail::query()->orderBy('id')->each(function (IwrsAuditTrail $audit) use (&$previousHash, &$sealed): void {
        if ($audit->record_hash) {
            $previousHash = $audit->record_hash;
            return;
        }

        $audit->reason ??= 'Legacy IWRS audit row sealed after Part 11 controls were enabled.';
        $audit->signature_meaning ??= 'System legacy audit sealing';
        $audit->occurred_at ??= $audit->created_at ?? now();
        $audit->previous_hash = $previousHash;
        $audit->record_hash = hash('sha256', json_encode([
            'previous_hash' => $audit->previous_hash,
            'event_type' => $audit->event_type,
            'auditable_type' => $audit->auditable_type,
            'auditable_id' => $audit->auditable_id,
            'study_id' => $audit->study_id,
            'site_id' => $audit->site_id,
            'subject_id' => $audit->subject_id,
            'actor_user_id' => $audit->actor_user_id,
            'old_values' => $audit->old_values,
            'new_values' => $audit->new_values,
            'reason' => $audit->reason,
            'signature_meaning' => $audit->signature_meaning,
            'occurred_at' => optional($audit->occurred_at)->toJSON(),
        ], JSON_UNESCAPED_SLASHES));
        $audit->saveQuietly();

        $previousHash = $audit->record_hash;
        $sealed++;
    });

    $this->info("IWRS legacy audit sealing complete. Sealed rows: {$sealed}.");

    return 0;
})->purpose('Add Part 11 hashes to legacy IWRS audit rows');
