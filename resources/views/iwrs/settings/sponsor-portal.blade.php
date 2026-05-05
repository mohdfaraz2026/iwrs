@extends('iwrs.layouts.main')

@section('title', 'Sponsor Portal Settings')

@section('main-section')
  <div class="page-title-box d-sm-flex align-items-center justify-content-between mb-4">
    <div>
      <h4 class="mb-sm-0">Sponsor Portal Settings</h4>
      <p class="text-muted mb-0 mt-1">Manage sponsor help content, DCF document, and branding from one place.</p>
    </div>
    <a class="btn btn-light btn-admin-soft" href="{{ sponsor_url('dashboard') }}">Open Sponsor Portal</a>
  </div>

  <x-result-notification-field />

  <form action="{{ route('iwrs.settings.sponsor-portal.update') }}" method="POST" enctype="multipart/form-data">
    @csrf
    <div class="row">
      <div class="col-xl-5">
        <div class="card mb-4">
          <div class="card-header">
            <h4 class="card-title mb-0">Branding</h4>
          </div>
          <div class="card-body">
            <div class="mb-3">
              <label class="form-label">Portal Label</label>
              <input type="text" name="portal_label" class="form-control"
                value="{{ old('portal_label', $settings['portal_label']) }}">
            </div>
            <div class="mb-3">
              <label class="form-label">Brand Name</label>
              <input type="text" name="brand_name" class="form-control"
                value="{{ old('brand_name', $settings['brand_name']) }}">
            </div>
            <div class="mb-3">
              <label class="form-label">Sponsor Logo</label>
              <input type="file" name="sponsor_logo" class="form-control">
              <div class="form-text">Accepted: JPG, PNG, WEBP, SVG. Recommended for sponsor sidebar branding.</div>
            </div>
            @if (iwrs_sponsor_logo_url())
              <div class="border rounded-3 p-3 bg-light-subtle mb-3">
                <div class="small text-muted fw-semibold text-uppercase mb-2">Current Logo</div>
                <img src="{{ iwrs_sponsor_logo_url() }}" alt="Sponsor logo" style="max-height: 72px; width: auto;">
              </div>
            @endif

            <div class="mb-3">
              <label class="form-label">DCF Tile Title</label>
              <input type="text" name="dcf_title" class="form-control"
                value="{{ old('dcf_title', $settings['dcf_title']) }}">
            </div>
            <div class="mb-3">
              <label class="form-label">DCF PDF Document</label>
              <input type="file" name="dcf_document" class="form-control">
              <div class="form-text">Upload the sponsor-facing Data Correction Form PDF.</div>
            </div>
          </div>
        </div>
      </div>

      <div class="col-xl-7">
        <div class="card mb-4">
          <div class="card-header">
            <h4 class="card-title mb-0">Help Desk Content</h4>
          </div>
          <div class="card-body">
            <div class="row">
              <div class="col-md-6 mb-3">
                <label class="form-label">Help Page Title</label>
                <input type="text" name="help_title" class="form-control"
                  value="{{ old('help_title', $settings['help_title']) }}">
              </div>
              <div class="col-md-6 mb-3">
                <label class="form-label">Technical Support Email</label>
                <input type="email" name="technical_email" class="form-control"
                  value="{{ old('technical_email', $settings['technical_email']) }}">
              </div>
              <div class="col-md-6 mb-3">
                <label class="form-label">IWRS / Server Support Email</label>
                <input type="email" name="iwrs_email" class="form-control"
                  value="{{ old('iwrs_email', $settings['iwrs_email']) }}">
              </div>
              <div class="col-md-6 mb-3">
                <label class="form-label">Contact Number</label>
                <input type="text" name="phone" class="form-control" value="{{ old('phone', $settings['phone']) }}">
              </div>
              <div class="col-md-6 mb-3">
                <label class="form-label">Official Website</label>
                <input type="url" name="official_website" class="form-control"
                  value="{{ old('official_website', $settings['official_website']) }}">
              </div>
              <div class="col-md-6 mb-3">
                <label class="form-label">Alternate Website</label>
                <input type="url" name="alternate_website" class="form-control"
                  value="{{ old('alternate_website', $settings['alternate_website']) }}">
              </div>
            </div>
          </div>
        </div>

        <div class="card">
          <div class="card-header">
            <h4 class="card-title mb-0">Current Sponsor Output</h4>
          </div>
          <div class="card-body">
            <div class="mb-3"><strong>Portal Label:</strong> {{ $settings['portal_label'] }}</div>
            <div class="mb-3"><strong>Brand Name:</strong> {{ $settings['brand_name'] }}</div>
            <div class="mb-3"><strong>Help Title:</strong> {{ $settings['help_title'] }}</div>
            <div class="mb-3"><strong>Technical Email:</strong> {{ $settings['technical_email'] ?: 'Not set' }}</div>
            <div class="mb-3"><strong>IWRS Email:</strong> {{ $settings['iwrs_email'] ?: 'Not set' }}</div>
            <div class="mb-3"><strong>Phone:</strong> {{ $settings['phone'] ?: 'Not set' }}</div>
            <div class="mb-3"><strong>Official Website:</strong> {{ $settings['official_website'] ?: 'Not set' }}
            </div>
            <div class="mb-0"><strong>Alternate Website:</strong> {{ $settings['alternate_website'] ?: 'Not set' }}
            </div>
          </div>
        </div>
      </div>
    </div>
    <div class="d-flex justify-content-end">
      <button type="submit" class="btn btn-primary btn-admin-soft">Save Sponsor Portal Settings</button>
    </div>
  </form>
@endsection
