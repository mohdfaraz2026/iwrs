@extends('iwrs.layouts.main')

@section('title', 'Profile')

@section('main-section')
  <div class="row">
    <div class="col-12">
      <div class="page-title-box d-sm-flex align-items-center justify-content-between mb-4">
        <div>
          <h4 class="mb-sm-0">{{ $roleLabel }} Profile</h4>
          <p class="text-muted mb-0 mt-1">Manage your IWRS access profile. Authentication is shared with EDC.</p>
        </div>
        <div class="page-title-right">
          <ol class="breadcrumb m-0">
            <li class="breadcrumb-item"><a href="{{ admin_url('dashboard') }}">IWRS</a></li>
            <li class="breadcrumb-item active">Profile</li>
          </ol>
        </div>
      </div>
    </div>
  </div>

  <x-result-notification-field />

  <div class="row">
    <div class="col-xl-4">
      <div class="card">
        <div class="card-body text-center">
          <img src="{{ userIcon($profile->profile_picture ?? null) }}" class="rounded-circle mb-3" width="104" height="104" style="object-fit: cover;" alt="{{ $profile->name }}">
          <h4 class="mb-1">{{ $profile->name }}</h4>
          <p class="text-muted mb-2">{{ $profile->email }}</p>
          <span class="badge bg-primary-subtle text-primary">{{ $roleLabel }}</span>
          <span class="badge {{ (int) ($profile->status ?? 1) === 1 ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }}">
            {{ (int) ($profile->status ?? 1) === 1 ? 'Active' : 'Inactive' }}
          </span>
        </div>
      </div>

      <div class="card">
        <div class="card-header bg-transparent border-bottom">
          <h4 class="card-title mb-0">RTSM Activity</h4>
        </div>
        <div class="card-body">
          <div class="d-flex justify-content-between py-2 border-bottom">
            <span>Randomizations</span>
            <strong>{{ $activity['randomizations'] }}</strong>
          </div>
          <div class="d-flex justify-content-between py-2 border-bottom">
            <span>Audit Events</span>
            <strong>{{ $activity['audit_events'] }}</strong>
          </div>
          <div class="d-flex justify-content-between py-2 border-bottom">
            <span>API Requests</span>
            <strong>{{ $activity['api_requests'] }}</strong>
          </div>
          <div class="d-flex justify-content-between py-2">
            <span>Pending Notifications</span>
            <strong>{{ $activity['pending_notifications'] }}</strong>
          </div>
        </div>
      </div>
    </div>

    <div class="col-xl-8">
      <div class="card">
        <div class="card-header bg-transparent border-bottom">
          <h4 class="card-title mb-0">Edit Profile Details</h4>
        </div>
        <div class="card-body">
          <form method="post" action="{{ route('iwrs.profile.update-details') }}">
            @csrf
            <div class="row">
              <div class="col-md-6 mb-3">
                <label class="form-label">Full Name</label>
                <input class="form-control" name="name" value="{{ old('name', $profile->name) }}" required>
              </div>
              <div class="col-md-6 mb-3">
                <label class="form-label">Email</label>
                <input class="form-control" type="email" name="email" value="{{ old('email', $profile->email) }}" required>
              </div>
              <div class="col-md-6 mb-3">
                <label class="form-label">Mobile</label>
                <input class="form-control" name="mobile" value="{{ old('mobile', $profile->mobile) }}">
              </div>
              <div class="col-md-6 mb-3">
                <label class="form-label">Last Login</label>
                <input class="form-control" value="{{ $profile->last_login?->format('d M Y h:i A') ?? 'Not available' }}" disabled>
              </div>
            </div>
            <button class="btn btn-primary btn-admin-soft" type="submit"><i class="mdi mdi-content-save-outline me-1"></i> Save Profile</button>
          </form>
        </div>
      </div>

      <div class="card">
        <div class="card-header bg-transparent border-bottom">
          <h4 class="card-title mb-0">Change Password</h4>
        </div>
        <div class="card-body">
          <form method="post" action="{{ route('iwrs.profile.update-password') }}">
            @csrf
            <div class="row">
              <div class="col-md-4 mb-3">
                <label class="form-label">Current Password</label>
                <input class="form-control" type="password" name="current_password" required>
              </div>
              <div class="col-md-4 mb-3">
                <label class="form-label">New Password</label>
                <input class="form-control" type="password" name="password" required>
              </div>
              <div class="col-md-4 mb-3">
                <label class="form-label">Confirm Password</label>
                <input class="form-control" type="password" name="password_confirmation" required>
              </div>
            </div>
            <button class="btn btn-primary btn-admin-soft" type="submit"><i class="mdi mdi-lock-reset me-1"></i> Update Password</button>
          </form>
        </div>
      </div>
    </div>
  </div>
@endsection
