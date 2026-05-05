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

    $sections = [
      $this->section('Unblinding Events', $this->scopeIwrsQueryForUser($user, UnblindingEvent::query(), 'study_id', 'site_id')->latest(), ['study_id', 'site_id', 'subject_id', 'event_number', 'requested_role', 'reason', 'unblinded_at', 'unblinded_by_user_id']),
    ];

    return view('iwrs.oversight.unblinding', [
      'title' => 'Emergency Unblinding',
      'description' => 'Restricted emergency unblinding events with reason capture and revealed payload tracking.',
      'sections' => $sections,
      ...$this->unblindingFormData(),
    ]);
  }

  public function audit(): View
  {
    $user = Auth::user();

    return view('iwrs.oversight.audit', [
      'title' => 'Audit Trail',
      'description' => 'GCP and 21 CFR Part 11 style event trail across randomization, supply, unblinding, notifications, and API calls.',
      'sections' => [
        $this->section('Audit Trail', $this->scopeIwrsQueryForUser($user, IwrsAuditTrail::query(), 'study_id', 'site_id')->latest('occurred_at'), ['event_type', 'study_id', 'site_id', 'subject_id', 'actor_user_id', 'source_system', 'reason', 'occurred_at']),
      ],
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

    return view('iwrs.oversight.notifications-overview', [
      'title' => 'Notifications',
      'description' => 'Notification operations are separated into outbox handling and exception monitoring for easier review.',
      'subnav' => $this->notificationSubnav('overview'),
      ...$formData,
    ]);
  }

  public function notificationOutbox(): View
  {
    $user = Auth::user();

    return view('iwrs.oversight.notification-outbox', [
      'title' => 'Notification Outbox',
      'description' => 'Queue-backed randomization, supply, and unblinding messages with processing and retry actions.',
      'subnav' => $this->notificationSubnav('outbox'),
      'sections' => [
        $this->section('Notification Outbox', $this->scopeIwrsQueryForUser($user, IwrsNotificationOutbox::query(), 'study_id', 'site_id')->latest(), ['notification_type', 'study_id', 'site_id', 'subject_id', 'recipient_email', 'status', 'queued_at', 'sent_at']),
      ],
      ...$this->notificationFormData(),
    ]);
  }

  public function notificationAlerts(): View
  {
    return view('iwrs.oversight.notification-alerts', [
      'title' => 'Operational Exception Alerts',
      'description' => 'Keep operational exception monitoring on a cleaner page away from outbox processing actions.',
      'subnav' => $this->notificationSubnav('alerts'),
      ...$this->notificationFormData(),
    ]);
  }

  public function apiLogs(): View
  {
    $user = Auth::user();

    return view('iwrs.oversight.api-logs', [
      'title' => 'EDC API Logs',
      'description' => 'Inbound EDC to IWRS request and response log with idempotency tracking.',
      'sections' => [
        $this->section('API Requests', $this->scopeIwrsQueryForUser($user, IwrsApiRequest::query(), 'study_id', 'site_id')->latest('received_at'), ['request_id', 'source_system', 'endpoint', 'method', 'study_id', 'site_id', 'subject_id', 'response_status', 'received_at']),
      ],
    ]);
  }
}
