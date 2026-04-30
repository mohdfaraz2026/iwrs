@extends('sponsor.layouts.main')

@section('title', 'Help')

@section('breadcrumb')
  <li class="breadcrumb-item"><a href="{{ sponsor_url('dashboard') }}">Study List</a></li>
  <li class="breadcrumb-item"><a href="{{ route('sponsor.studies.show', $study) }}">{{ $study->protocol_number }}</a></li>
  <li class="breadcrumb-item active" aria-current="page">Help</li>
@endsection

@section('content')
  <div class="row g-4">
    <div class="col-lg-6">
      <div class="panel">
        <div class="panel-title">How To Use This Sponsor View</div>
        <div class="p-4">
          <div class="mb-3">
            <div class="fw-semibold mb-1">Home</div>
            <div class="text-muted">Returns to your assigned study list.</div>
          </div>
          <div class="mb-3">
            <div class="fw-semibold mb-1">Back to Study</div>
            <div class="text-muted">Returns to the selected study dashboard overview.</div>
          </div>
          <div class="mb-3">
            <div class="fw-semibold mb-1">Reports</div>
            <div class="text-muted">Opens sponsor-facing subject, randomization, kit, shipment, and accountability reports.</div>
          </div>
          <div class="mb-3">
            <div class="fw-semibold mb-1">Visit Schedule</div>
            <div class="text-muted">Shows the study visit listing from EDC.</div>
          </div>
          <div>
            <div class="fw-semibold mb-1">Audit Trail / DCF</div>
            <div class="text-muted">Shows sponsor-visible oversight and correction-related activity.</div>
          </div>
        </div>
      </div>
    </div>
    <div class="col-lg-6">
      <div class="panel">
        <div class="panel-title">Current Data Sources</div>
        <div class="p-4">
          <div class="mb-3">
            <div class="fw-semibold mb-1">From EDC</div>
            <div class="text-muted">Study, site, subject, and visit details.</div>
          </div>
          <div class="mb-3">
            <div class="fw-semibold mb-1">From IWRS</div>
            <div class="text-muted">Randomization, kit inventory, kit assignment, shipment, return, resupply, and audit records.</div>
          </div>
          <div>
            <div class="fw-semibold mb-1">Access Model</div>
            <div class="text-muted">Sponsors see only studies assigned to their account in the EDC study-user mapping.</div>
          </div>
        </div>
      </div>
    </div>
  </div>
@endsection
