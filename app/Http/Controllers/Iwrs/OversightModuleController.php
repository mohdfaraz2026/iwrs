<?php

namespace App\Http\Controllers\Iwrs;

use App\Models\IwrsApiRequest;
use App\Models\IwrsAuditTrail;
use App\Models\IwrsNotificationOutbox;
use App\Models\UnblindingEvent;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class OversightModuleController extends AbstractModuleController
{
  public function unblinding(): View
  {
    $user = Auth::user();

    return $this->page('Emergency Unblinding', 'Restricted emergency unblinding events with reason capture and revealed payload tracking.', [
      $this->section('Unblinding Events', $this->scopeIwrsQueryForUser($user, UnblindingEvent::query(), 'study_id', 'site_id')->latest(), ['study_id', 'site_id', 'subject_id', 'event_number', 'requested_role', 'reason', 'unblinded_at', 'unblinded_by_user_id']),
    ], 'iwrs.modules.partials.unblinding-form', $this->unblindingFormData());
  }

  public function audit(): View
  {
    $user = Auth::user();

    return $this->page('Audit Trail', 'GCP and 21 CFR Part 11 style event trail across randomization, supply, unblinding, notifications, and API calls.', [
      $this->section('Audit Trail', $this->scopeIwrsQueryForUser($user, IwrsAuditTrail::query(), 'study_id', 'site_id')->latest('occurred_at'), ['event_type', 'study_id', 'site_id', 'subject_id', 'actor_user_id', 'source_system', 'reason', 'occurred_at']),
    ]);
  }

  public function notifications(): View
  {
    $formData = $this->notificationFormData();
    $formData['overviewCards'] = [
      [
        'title' => 'Outbox Queue',
        'description' => 'Review queued, sent, and failed notifications together with retry actions.',
        'url' => route('iwrs.modules.notifications.outbox'),
        'icon' => 'mdi mdi-email-fast-outline',
      ],
      [
        'title' => 'Exception Alerts',
        'description' => 'Track low stock, accountability exceptions, and threshold alerts separately from email queue work.',
        'url' => route('iwrs.modules.notifications.alerts'),
        'icon' => 'mdi mdi-alert-decagram-outline',
      ],
    ];

    return $this->page('Notifications', 'Notification operations are separated into outbox handling and exception monitoring for easier review.', [], 'iwrs.modules.partials.notifications-overview', $formData, $this->notificationSubnav('overview'));
  }

  public function notificationOutbox(): View
  {
    $user = Auth::user();

    return $this->page('Notification Outbox', 'Queue-backed randomization, supply, and unblinding messages with processing and retry actions.', [
      $this->section('Notification Outbox', $this->scopeIwrsQueryForUser($user, IwrsNotificationOutbox::query(), 'study_id', 'site_id')->latest(), ['notification_type', 'study_id', 'site_id', 'subject_id', 'recipient_email', 'status', 'queued_at', 'sent_at']),
    ], 'iwrs.modules.partials.notification-outbox', $this->notificationFormData(), $this->notificationSubnav('outbox'));
  }

  public function notificationAlerts(): View
  {
    return $this->page('Operational Exception Alerts', 'Keep operational exception monitoring on a cleaner page away from outbox processing actions.', [], 'iwrs.modules.partials.notification-alerts', $this->notificationFormData(), $this->notificationSubnav('alerts'));
  }

  public function apiLogs(): View
  {
    $user = Auth::user();

    return $this->page('EDC API Logs', 'Inbound EDC to IWRS request and response log with idempotency tracking.', [
      $this->section('API Requests', $this->scopeIwrsQueryForUser($user, IwrsApiRequest::query(), 'study_id', 'site_id')->latest('received_at'), ['request_id', 'source_system', 'endpoint', 'method', 'study_id', 'site_id', 'subject_id', 'response_status', 'received_at']),
    ]);
  }
}
