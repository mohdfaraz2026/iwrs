<?php

namespace App\Services\Iwrs\Workflow;

use App\Models\IwrsNotificationOutbox;
use App\Models\User;

class NotificationWorkflowService extends BaseWorkflowService
{
    public function processPending(User $user): array
    {
        $pending = $this->scopeIwrsQueryForUser($user, IwrsNotificationOutbox::query(), 'study_id', 'site_id')
            ->where('status', 'pending')
            ->orderBy('queued_at')
            ->limit(25)
            ->get();

        $processed = 0;
        $failed = 0;

        foreach ($pending as $notification) {
            $attempts = (int) $notification->attempts + 1;
            $email = trim((string) $notification->recipient_email);

            if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $notification->update([
                    'status' => 'failed',
                    'attempts' => $attempts,
                    'failed_at' => now(),
                    'failure_reason' => 'Recipient email missing or invalid.',
                ]);
                $failed++;
                continue;
            }

            $notification->update([
                'status' => 'sent',
                'attempts' => $attempts,
                'sent_at' => now(),
                'failed_at' => null,
                'failure_reason' => null,
            ]);

            $processed++;
        }

        return compact('processed', 'failed');
    }

    public function retry(User $user, int $notificationId): void
    {
        $notification = $this->scopeIwrsQueryForUser($user, IwrsNotificationOutbox::query(), 'study_id', 'site_id')
            ->findOrFail($notificationId);

        $notification->update([
            'status' => 'pending',
            'queued_at' => now(),
            'failed_at' => null,
            'failure_reason' => null,
        ]);
    }
}
