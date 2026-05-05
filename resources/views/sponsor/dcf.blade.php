@extends('sponsor.layouts.main')

@section('title', 'Data Correction Form')

@section('breadcrumb')
  <li class="breadcrumb-item"><a href="{{ sponsor_url('dashboard') }}">Study List</a></li>
  <li class="breadcrumb-item"><a href="{{ route('sponsor.studies.show', $study) }}">{{ $study->protocol_number }}</a></li>
  <li class="breadcrumb-item active" aria-current="page">Data Correction Form (DCF)</li>
@endsection

@push('styles')
  <style>
    .dcf-shell {
      padding-top: 0.3rem;
    }

    .dcf-heading {
      font-size: 1.95rem;
      font-weight: 300;
      color: #162c76;
      margin-bottom: 0.9rem;
      text-transform: uppercase;
    }

    .dcf-board {
      background: rgba(255, 255, 255, 0.88);
      min-height: 420px;
      padding: 1.1rem 1rem 1.4rem;
    }

    .dcf-tile {
      display: inline-flex;
      flex-direction: column;
      align-items: center;
      text-decoration: none;
      color: #1f2f45;
    }

    .dcf-file-icon {
      width: 86px;
      height: 94px;
      border-radius: 0.5rem;
      background: linear-gradient(180deg, #f7f9fc 0%, #d7dde7 100%);
      position: relative;
      box-shadow: 0 6px 16px rgba(15, 23, 42, 0.08);
      margin-bottom: 0.75rem;
    }

    .dcf-file-icon::before {
      content: '';
      position: absolute;
      top: 0;
      right: 0;
      width: 28px;
      height: 28px;
      background: linear-gradient(135deg, #c6cfdb 0%, #edf2f7 100%);
      clip-path: polygon(0 0, 100% 100%, 100% 0);
      border-top-right-radius: 0.5rem;
    }

    .dcf-file-label {
      position: absolute;
      left: 50%;
      bottom: 14px;
      transform: translateX(-50%);
      background: linear-gradient(135deg, #ff7b4a 0%, #f04e43 100%);
      color: #fff;
      font-weight: 800;
      font-size: 1rem;
      line-height: 1;
      padding: 0.5rem 0.8rem;
      border-radius: 0.3rem;
      letter-spacing: 0.02em;
    }

    .dcf-caption {
      font-size: 0.98rem;
    }

    .dcf-meta {
      margin-top: 2rem;
      max-width: 620px;
    }

    .dcf-meta .table {
      font-size: 0.88rem;
      margin-bottom: 0;
    }
  </style>
@endpush

@section('content')
  <div class="dcf-shell">
    <h2 class="dcf-heading">IWRS {{ strtoupper($dcfDocument['title']) }}</h2>

    <div class="dcf-board">
      <a href="{{ $dcfDocument['url'] }}" target="_blank" rel="noopener" class="dcf-tile">
        <span class="dcf-file-icon">
          <span class="dcf-file-label">PDF</span>
        </span>
        <span class="dcf-caption">{{ $dcfDocument['title'] }}</span>
      </a>

      @if ($auditRows->count() > 0)
        <div class="dcf-meta">
          <div class="table-responsive">
            <table class="table table-bordered align-middle">
              <thead>
                <tr>
                  <th>Occurred At</th>
                  <th>Event Type</th>
                  <th>Subject ID</th>
                  <th>Reason</th>
                </tr>
              </thead>
              <tbody>
                @foreach ($auditRows->take(5) as $row)
                  <tr>
                    <td>{{ optional($row->occurred_at)->format('d M Y h:i A') }}</td>
                    <td>{{ unslugify(str_replace('_', ' ', $row->event_type)) }}</td>
                    <td>{{ $row->subject_id ?: 'N/A' }}</td>
                    <td>{{ $row->reason ?: 'System recorded event' }}</td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
        </div>
      @endif
    </div>
  </div>
@endsection
