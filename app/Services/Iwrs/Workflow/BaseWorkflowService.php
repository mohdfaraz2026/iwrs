<?php

namespace App\Services\Iwrs\Workflow;

use App\Http\Controllers\Concerns\ResolvesIwrsAccess;
use App\Models\DrugKit;
use App\Models\Edc\EdcSite;
use App\Models\IwrsAuditTrail;
use App\Models\IwrsNotificationOutbox;
use App\Models\KitInventory;
use App\Models\ResupplyRequest;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

abstract class BaseWorkflowService
{
    use ResolvesIwrsAccess;

    protected function ensure(bool $condition, string $field, string $message): void
    {
        if (! $condition) {
            throw ValidationException::withMessages([$field => $message]);
        }
    }

    protected function userAgent(?string $userAgent): string
    {
        return substr((string) $userAgent, 0, 65535);
    }

    protected function createAuditTrail(
        string $eventType,
        string $auditableType,
        int $auditableId,
        ?int $studyId,
        ?int $siteId,
        ?int $subjectId,
        User $actor,
        string $ipAddress,
        ?string $userAgent,
        array $attributes = []
    ): void {
        IwrsAuditTrail::query()->create(array_merge([
            'event_type' => $eventType,
            'auditable_type' => $auditableType,
            'auditable_id' => $auditableId,
            'study_id' => $studyId,
            'site_id' => $siteId,
            'subject_id' => $subjectId,
            'actor_user_id' => $actor->id,
            'actor_role' => $actor->role,
            'source_system' => 'iwrs',
            'ip_address' => $ipAddress,
            'user_agent' => $this->userAgent($userAgent),
            'reason' => request()->attributes->get('part11_signature_reason'),
            'signature_meaning' => request()->attributes->get('part11_signature_meaning'),
            'occurred_at' => now(),
        ], $attributes));
    }

    protected function queueOperationalNotifications(
        string $type,
        ?int $studyId,
        ?int $siteId,
        ?int $subjectId,
        string $subjectLine,
        array $payload,
        ?User $actor = null
    ): void {
        $recipients = $this->notificationRecipientsForScope($studyId, $siteId, $actor);

        foreach ($recipients as $recipient) {
            IwrsNotificationOutbox::query()->create([
                'notification_type' => $type,
                'study_id' => $studyId,
                'site_id' => $siteId,
                'subject_id' => $subjectId,
                'recipient_email' => $recipient->email,
                'recipient_name' => $recipient->name,
                'subject' => $subjectLine,
                'payload' => $payload,
                'status' => 'pending',
                'attempts' => 0,
                'queued_at' => now(),
            ]);
        }
    }

    protected function notificationRecipientsForScope(?int $studyId, ?int $siteId, ?User $actor = null): Collection
    {
        $users = User::query()
            ->whereIn('role', ['super-admin', 'admin', 'cra'])
            ->when($studyId, function ($query) use ($studyId): void {
                $query->where(function ($roleQuery) use ($studyId): void {
                    $roleQuery->whereIn('role', ['super-admin', 'admin'])
                        ->orWhereHas('studies', fn ($studyQuery) => $studyQuery->where('study_id', $studyId));
                });
            })
            ->get();

        if ($siteId) {
            $site = EdcSite::query()->find($siteId);
            if ($site?->pi_user_id) {
                $pi = User::query()->find($site->pi_user_id);
                if ($pi) {
                    $users->push($pi);
                }
            }
        }

        if ($actor) {
            $users->push($actor);
        }

        return $users
            ->filter(fn (User $user) => filled($user->email))
            ->unique(fn (User $user) => strtolower((string) $user->email))
            ->values();
    }

    protected function nextShipmentNumber(int $studyId, ?string $siteCode): string
    {
        $nextId = ((int) Shipment::query()->max('id')) + 1;
        $siteToken = preg_replace('/[^A-Za-z0-9]/', '', (string) $siteCode) ?: 'SITE';

        return 'SHIP-'.$studyId.'-'.$siteToken.'-'.str_pad((string) $nextId, 4, '0', STR_PAD_LEFT);
    }

    protected function nextResupplyRequestNumber(int $studyId, ?string $siteCode): string
    {
        $nextId = ((int) ResupplyRequest::query()->max('id')) + 1;
        $siteToken = preg_replace('/[^A-Za-z0-9]/', '', (string) $siteCode) ?: 'SITE';

        return 'RS-'.$studyId.'-'.$siteToken.'-'.str_pad((string) $nextId, 4, '0', STR_PAD_LEFT);
    }

    protected function moveKitToTransit(DrugKit $kit, int $studyId, int $siteId, ?string $siteCode): void
    {
        $kit->update(['status' => 'in_transit']);

        KitInventory::query()->updateOrCreate(
            ['drug_kit_id' => $kit->id],
            [
                'study_id' => $studyId,
                'site_id' => $siteId,
                'location_type' => 'transit',
                'location_name' => $siteCode ?: 'Transit',
                'status' => 'in_transit',
            ],
        );
    }

    protected function scopedDrugKitsForUser(User $user)
    {
        return $this->scopeIwrsQueryForUser($user, DrugKit::query(), 'study_id', null);
    }
}
