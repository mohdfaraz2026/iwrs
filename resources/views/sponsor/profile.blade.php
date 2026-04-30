@extends('sponsor.layouts.main')

@section('title', 'Profile')

@section('breadcrumb')
  <li class="breadcrumb-item"><a href="{{ sponsor_url('dashboard') }}">Study List</a></li>
  <li class="breadcrumb-item active" aria-current="page">Profile</li>
@endsection

@push('styles')
  <style>
    .profile-cover-card {
      position: relative;
      overflow: hidden;
      background:
        radial-gradient(circle at top right, rgba(20, 184, 166, 0.16), transparent 30%),
        radial-gradient(circle at bottom left, rgba(59, 130, 246, 0.18), transparent 28%),
        linear-gradient(135deg, #18314b 0%, #214866 56%, #0f766e 100%);
      color: #fff;
      border-radius: 18px;
      margin-bottom: 24px;
      box-shadow: 0 20px 44px rgba(15, 23, 42, 0.14);
    }

    .profile-cover-card::after {
      content: "";
      position: absolute;
      right: -80px;
      top: -80px;
      width: 220px;
      height: 220px;
      border-radius: 50%;
      background: rgba(255, 255, 255, 0.06);
    }

    .profile-cover-card > * {
      position: relative;
      z-index: 1;
    }

    .profile-avatar-wrap {
      width: 118px;
      height: 118px;
      border-radius: 50%;
      overflow: hidden;
      border: 3px solid rgba(255, 255, 255, 0.78);
      background: rgba(255, 255, 255, 0.12);
      box-shadow: 0 16px 32px rgba(15, 23, 42, 0.22);
    }

    .profile-avatar-wrap img {
      width: 100%;
      height: 100%;
      object-fit: cover;
    }

    .profile-kicker {
      display: inline-flex;
      align-items: center;
      gap: 0.45rem;
      padding: 0.42rem 0.72rem;
      border-radius: 999px;
      background: rgba(255, 255, 255, 0.12);
      color: rgba(255, 255, 255, 0.95);
      font-size: 0.78rem;
      font-weight: 700;
      letter-spacing: 0.06em;
      text-transform: uppercase;
      margin-bottom: 0.8rem;
    }

    .profile-cover-copy h3 {
      font-size: clamp(1.55rem, 2vw, 2rem);
      margin-bottom: 0.35rem;
    }

    .profile-email {
      color: rgba(255, 255, 255, 0.78);
      margin-bottom: 1rem;
      font-size: 0.96rem;
    }

    .profile-stat {
      background: rgba(255, 255, 255, 0.14);
      border: 1px solid rgba(255, 255, 255, 0.18);
      border-radius: 16px;
      padding: 16px 18px;
      height: 100%;
      color: #fff;
      backdrop-filter: blur(10px);
    }

    .profile-stat-value {
      font-size: 1.35rem;
      font-weight: 700;
      color: #fff;
    }

    .profile-pill {
      display: inline-flex;
      align-items: center;
      padding: 0.42rem 0.8rem;
      border-radius: 999px;
      background: rgba(255, 255, 255, 0.14);
      color: #fff;
      font-size: 0.74rem;
      font-weight: 700;
      letter-spacing: 0.04em;
      text-transform: uppercase;
      margin-right: 8px;
      margin-bottom: 8px;
    }

    .profile-field-shell,
    .profile-summary-item {
      padding: 0.9rem 0.95rem;
      border-radius: 14px;
      border: 1px solid #e2eaf2;
      background: linear-gradient(180deg, #fcfdff 0%, #f6f9fc 100%);
      height: 100%;
    }

    .profile-field-shell .form-label {
      font-size: 0.85rem;
      font-weight: 700;
      color: #55708c;
      margin-bottom: 0.45rem;
    }

    .profile-summary-item {
      margin-bottom: 0.75rem;
      height: auto;
    }

    .profile-summary-item:last-child {
      margin-bottom: 0;
    }

    .password-help {
      color: #6c7a89;
      font-size: 12px;
    }
  </style>
@endpush

@section('content')
  <div class="profile-cover-card">
    <div class="p-4 p-lg-5">
      <div class="row align-items-center g-4">
        <div class="col-lg-8">
          <div class="d-flex align-items-center gap-4 flex-wrap">
            <div class="profile-avatar-wrap">
              <img src="{{ userIcon($profile->profile_picture) }}" alt="{{ $profile->name }}">
            </div>
            <div class="profile-cover-copy">
              <div class="profile-kicker"><i class="mdi mdi-shield-account-outline"></i> Sponsor Workspace</div>
              <h3 class="mb-2 text-white">{{ $profile->name }}</h3>
              <div class="profile-email">{{ $profile->email }}</div>
              <span class="profile-pill">{{ $roleLabel }}</span>
              <span class="profile-pill">{{ $profile->status ? 'Active Account' : 'Inactive Account' }}</span>
            </div>
          </div>
        </div>
        <div class="col-lg-4">
          <div class="row g-3">
            <div class="col-6">
              <div class="profile-stat">
                <div class="small mb-1" style="color: rgba(255,255,255,.76);">Assigned Studies</div>
                <div class="profile-stat-value">{{ $assignedStudiesCount }}</div>
              </div>
            </div>
            <div class="col-6">
              <div class="profile-stat">
                <div class="small mb-1" style="color: rgba(255,255,255,.76);">Last Login</div>
                <div class="profile-stat-value" style="font-size:1rem;">{{ $profile->last_login ? \Carbon\Carbon::parse($profile->last_login)->format('d M Y') : 'N/A' }}</div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="row g-4">
    <div class="col-lg-7">
      <div class="panel">
        <div class="panel-title">Edit Profile Details</div>
        <div class="p-4">
          <form method="POST" action="{{ sponsor_url('profile/update-details') }}">
            @csrf
            <div class="row g-3">
              <div class="col-md-6">
                <div class="profile-field-shell">
                  <label class="form-label">Full Name</label>
                  <input type="text" name="name" class="form-control" value="{{ old('name', $profile->name) }}">
                </div>
              </div>
              <div class="col-md-6">
                <div class="profile-field-shell">
                  <label class="form-label">Email Address</label>
                  <input type="email" name="email" class="form-control" value="{{ old('email', $profile->email) }}">
                </div>
              </div>
              <div class="col-md-6">
                <div class="profile-field-shell">
                  <label class="form-label">Mobile Number</label>
                  <input type="text" name="mobile" class="form-control" value="{{ old('mobile', $profile->mobile) }}">
                </div>
              </div>
            </div>
            <div class="d-flex gap-2 mt-3">
              <button type="submit" class="btn btn-primary">Save Profile</button>
              <a href="{{ sponsor_url('profile') }}" class="btn btn-light">Reset</a>
            </div>
          </form>
        </div>
      </div>
    </div>

    <div class="col-lg-5">
      <div class="panel mb-4">
        <div class="panel-title">Change Password</div>
        <div class="p-4">
          <form method="POST" action="{{ sponsor_url('profile/update-password') }}">
            @csrf
            <div class="mb-3">
              <div class="profile-field-shell">
                <label class="form-label">Current Password</label>
                <input type="password" name="current_password" class="form-control">
              </div>
            </div>
            <div class="mb-3">
              <div class="profile-field-shell">
                <label class="form-label">New Password</label>
                <input type="password" name="password" class="form-control">
              </div>
            </div>
            <div class="mb-3">
              <div class="profile-field-shell">
                <label class="form-label">Confirm New Password</label>
                <input type="password" name="password_confirmation" class="form-control">
              </div>
            </div>
            <div class="password-help mb-3">Use at least 8 characters and choose a password different from your current one.</div>
            <button type="submit" class="btn btn-primary">Update Password</button>
          </form>
        </div>
      </div>

      <div class="panel">
        <div class="panel-title">Account Summary</div>
        <div class="p-4">
          <div class="profile-summary-item">
            <div class="text-muted small">Role</div>
            <div class="fw-semibold">{{ $roleLabel }}</div>
          </div>
          <div class="profile-summary-item">
            <div class="text-muted small">Status</div>
            <div class="fw-semibold">{{ $profile->status ? 'Active' : 'Inactive' }}</div>
          </div>
          <div class="profile-summary-item">
            <div class="text-muted small">Last Login</div>
            <div class="fw-semibold">{{ $profile->last_login ? \Carbon\Carbon::parse($profile->last_login)->format('d M Y h:i A') : 'Not available' }}</div>
          </div>
          <div class="profile-summary-item">
            <div class="text-muted small">Member Since</div>
            <div class="fw-semibold">{{ $profile->created_at?->format('d M Y') }}</div>
          </div>
        </div>
      </div>
    </div>
  </div>
@endsection
