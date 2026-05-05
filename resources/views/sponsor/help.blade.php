@extends('sponsor.layouts.main')

@section('title', 'Help')

@section('breadcrumb')
  <li class="breadcrumb-item"><a href="{{ sponsor_url('dashboard') }}">Study List</a></li>
  <li class="breadcrumb-item"><a href="{{ route('sponsor.studies.show', $study) }}">{{ $study->protocol_number }}</a></li>
  <li class="breadcrumb-item active" aria-current="page">Help</li>
@endsection

@push('styles')
  <style>
    .support-shell {
      max-width: 980px;
      margin: 0 auto;
      padding-top: 0.5rem;
    }

    .support-heading {
      font-size: 2rem;
      font-weight: 300;
      color: #1f2f45;
      margin-bottom: 1.75rem;
    }

    .support-card {
      background: #fff;
      border: 1px solid #dce5f0;
      border-radius: 0.5rem;
      padding: 2.2rem 2.15rem;
      box-shadow: 0 8px 24px rgba(34, 62, 90, 0.04);
    }

    .support-grid {
      display: grid;
      grid-template-columns: 340px minmax(0, 1fr);
      gap: 0.55rem 2rem;
      align-items: start;
      font-size: 0.98rem;
    }

    .support-label {
      color: #132a4a;
      font-weight: 700;
    }

    .support-value {
      color: #1f2f45;
    }

    .support-link {
      color: #2c84b8;
      font-weight: 700;
      text-decoration: none;
    }

    .support-link:hover {
      text-decoration: underline;
    }

    .support-links {
      margin-top: 2rem;
      display: grid;
      gap: 0.65rem;
    }

    @media (max-width: 767px) {
      .support-card {
        padding: 1.4rem;
      }

      .support-grid {
        grid-template-columns: 1fr;
        gap: 0.3rem;
      }
    }
  </style>
@endpush

@section('content')
  <div class="support-shell">
    <h2 class="support-heading">{{ $supportContacts['help_title'] ?? 'Help Desk' }}</h2>

    <div class="support-card">
      <div class="support-grid">
        <div class="support-label">For Technical queries:</div>
        <div class="support-value">
          @if (! empty($supportContacts['technical_email']))
            <a href="mailto:{{ $supportContacts['technical_email'] }}" class="support-link">{{ $supportContacts['technical_email'] }}</a>
          @else
            <span>Not configured</span>
          @endif
        </div>

        <div class="support-label">For Server-related/IWRS queries :</div>
        <div class="support-value">
          @if (! empty($supportContacts['iwrs_email']))
            <a href="mailto:{{ $supportContacts['iwrs_email'] }}" class="support-link">{{ $supportContacts['iwrs_email'] }}</a>
          @else
            <span>Not configured</span>
          @endif
        </div>

        <div class="support-label">Contact Number :</div>
        <div class="support-value">{{ $supportContacts['phone'] ?: 'Not configured' }}</div>
      </div>

      <div class="support-links">
        <div class="support-value">
          <span class="support-label">Official Website :</span>
          @if (! empty($supportContacts['official_website']))
            <a href="{{ $supportContacts['official_website'] }}" target="_blank" rel="noopener" class="support-link">{{ preg_replace('#^https?://#', '', $supportContacts['official_website']) }}</a>
          @else
            <span>Not configured</span>
          @endif
        </div>
        <div class="support-value">
          <span class="support-label">Alternate Website :</span>
          @if (! empty($supportContacts['alternate_website']))
            <a href="{{ $supportContacts['alternate_website'] }}" target="_blank" rel="noopener" class="support-link">{{ preg_replace('#^https?://#', '', $supportContacts['alternate_website']) }}</a>
          @else
            <span>Not configured</span>
          @endif
        </div>
      </div>
    </div>
  </div>
@endsection
