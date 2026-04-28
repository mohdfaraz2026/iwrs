@extends('admin.layouts.main')
@push('title')
  <title>{{ $profileHeading }} - {{ config('app.name') }}</title>
  <style>
    .profile-shell {
      display: grid;
      gap: 1.5rem;
    }

    .card.profile-cover-card {
      position: relative;
      overflow: hidden;
      border: 0 !important;
      background:
        radial-gradient(circle at top right, rgba(20, 184, 166, 0.2), transparent 28%),
        radial-gradient(circle at bottom left, rgba(59, 130, 246, 0.22), transparent 30%),
        linear-gradient(135deg, #182f49 0%, #214866 54%, #0f766e 100%) !important;
      color: #fff;
      border-radius: 1.25rem;
      box-shadow: 0 26px 56px rgba(15, 23, 42, 0.16);
    }

    .profile-cover-card::before {
      content: "";
      position: absolute;
      right: -70px;
      top: -70px;
      width: 240px;
      height: 240px;
      border-radius: 50%;
      background: rgba(255, 255, 255, 0.07);
    }

    .profile-cover-card::after {
      content: "";
      position: absolute;
      left: -50px;
      bottom: -80px;
      width: 220px;
      height: 220px;
      border-radius: 50%;
      background: rgba(255, 255, 255, 0.04);
    }

    .card.profile-cover-card .card-body {
      position: relative;
      z-index: 1;
      padding: 2rem !important;
      background: transparent !important;
    }

    .profile-kicker {
      display: inline-flex;
      align-items: center;
      gap: 0.45rem;
      padding: 0.42rem 0.72rem;
      border-radius: 999px;
      background: rgba(255, 255, 255, 0.12);
      color: rgba(255, 255, 255, 0.94);
      font-size: 0.78rem;
      font-weight: 700;
      letter-spacing: 0.06em;
      text-transform: uppercase;
      margin-bottom: 0.85rem;
    }

    .profile-headline {
      font-size: clamp(1.8rem, 2vw, 2.3rem);
      font-weight: 800;
      color: #fff;
      margin-bottom: 0.45rem;
    }

    .profile-intro {
      max-width: 640px;
      color: rgba(255, 255, 255, 0.78);
      font-size: 0.98rem;
      line-height: 1.65;
      margin-bottom: 1.25rem;
    }

    .profile-identity {
      display: flex;
      align-items: center;
      gap: 1.35rem;
      flex-wrap: wrap;
    }

    .profile-avatar-wrap {
      width: 118px;
      height: 118px;
      border-radius: 1.75rem;
      overflow: hidden;
      border: 4px solid rgba(255, 255, 255, 0.18);
      background: rgba(255, 255, 255, 0.08);
      box-shadow: 0 18px 40px rgba(15, 23, 42, 0.2);
    }

    .profile-avatar-wrap img {
      width: 100%;
      height: 100%;
      object-fit: cover;
    }

    .profile-name {
      color: #fff;
      font-size: 1.55rem;
      font-weight: 800;
      margin-bottom: 0.2rem;
    }

    .profile-email {
      color: rgba(255, 255, 255, 0.74);
      margin-bottom: 0.85rem;
      font-size: 0.98rem;
    }

    .profile-pill-stack {
      display: flex;
      align-items: center;
      gap: 0.55rem;
      flex-wrap: wrap;
    }

    .profile-stat {
      height: 100%;
      padding: 1rem 1.05rem;
      border-radius: 1rem;
      background: rgba(255, 255, 255, 0.12);
      border: 1px solid rgba(255, 255, 255, 0.12);
      backdrop-filter: blur(10px);
      box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.06);
    }

    .profile-stat-label {
      color: rgba(255, 255, 255, 0.7);
      font-size: 0.84rem;
      font-weight: 600;
      margin-bottom: 0.45rem;
      text-transform: uppercase;
      letter-spacing: 0.03em;
    }

    .profile-stat-subtext {
      color: rgba(255, 255, 255, 0.62);
      font-size: 0.78rem;
      margin-top: 0.45rem;
    }

    .profile-stat-grid {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 1rem;
      height: 100%;
    }

    .profile-stat-grid .profile-stat {
      height: 100%;
    }

    .profile-stat-value {
      font-size: 1.9rem;
      font-weight: 800;
      color: #fff;
      line-height: 1;
    }

    .profile-pill {
      display: inline-flex;
      align-items: center;
      padding: 0.42rem 0.8rem;
      border-radius: 999px;
      background: rgba(255, 255, 255, 0.12);
      color: #fff;
      font-size: 0.74rem;
      font-weight: 700;
      letter-spacing: 0.02em;
      text-transform: uppercase;
    }

    .password-help {
      color: #6c7a89;
      font-size: 12px;
    }

    .card.profile-panel {
      border: 0 !important;
      overflow: hidden;
    }

    .card.profile-panel .card-header {
      background: linear-gradient(135deg, #26384a 0%, #2c4359 100%);
      color: #fff;
      border-bottom: 0;
      padding: 1rem 1.25rem;
    }

    .card.profile-panel .card-title {
      color: #fff;
      margin-bottom: 0;
    }

    .card.profile-panel .card-body {
      background: rgba(255, 255, 255, 0.96);
      padding: 1.4rem;
    }

    .profile-form-grid {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 1rem 1.25rem;
    }

    .profile-form-grid .full-width {
      grid-column: 1 / -1;
    }

    .profile-field {
      padding: 0.95rem;
      border: 1px solid #dbe6f1;
      border-radius: 1rem;
      background: linear-gradient(180deg, #fbfdff, #f6faff);
    }

    .profile-field .form-label {
      font-size: 0.8rem;
      font-weight: 700;
      letter-spacing: 0.02em;
      color: #4e647c;
      text-transform: uppercase;
      margin-bottom: 0.45rem;
    }

    .profile-field .form-control {
      border-radius: 0.85rem;
      min-height: 46px;
      border-color: #d4deea;
      background: #fff;
    }

    .profile-password-grid {
      display: grid;
      gap: 1rem;
    }

    .profile-summary-list {
      display: grid;
      gap: 0.9rem;
    }

    .profile-summary-item {
      padding: 1rem 1.05rem;
      border-radius: 1rem;
      border: 1px solid #dbe6f1;
      background: linear-gradient(180deg, #fbfdff, #f6faff);
    }

    .profile-summary-label {
      font-size: 0.76rem;
      font-weight: 800;
      text-transform: uppercase;
      letter-spacing: 0.04em;
      color: #607286;
      margin-bottom: 0.3rem;
    }

    .profile-summary-value {
      font-size: 1rem;
      font-weight: 700;
      color: #23364a;
    }

    .profile-actions {
      display: flex;
      gap: 0.75rem;
      flex-wrap: wrap;
    }

    .profile-actions .btn {
      border-radius: 999px;
      padding-inline: 1.1rem;
      font-weight: 700;
    }

    @media (max-width: 991px) {
      .profile-cover-card .card-body {
        padding: 1.45rem !important;
      }

      .profile-stat-grid,
      .profile-form-grid {
        grid-template-columns: 1fr;
      }
    }
  </style>
@endpush
@section('main-section')
  <div class="page-content">
    <div class="container-fluid">
      @include('admin.layouts.breadcrumbs', [
          'pageTitle' => $profileHeading,
          'breadcrumbs' => [['label' => 'Admin', 'url' => admin_url('dashboard')], ['label' => $profileHeading]],
      ])

      <x-result-notification-field />

      <div class="profile-shell">
        <div class="card profile-cover-card">
          <div class="card-body">
            <div class="row align-items-center g-4">
              <div class="col-lg-8">
                <div class="profile-kicker">Account Center</div>
                <div class="profile-headline">{{ $profileHeading }}</div>
                <div class="profile-intro">{{ $profileIntro }}</div>
                <div class="profile-identity">
                  <div class="profile-avatar-wrap">
                    <img src="{{ userIcon($profile->profile_picture) }}" alt="{{ $profile->name }}">
                  </div>
                  <div>
                    <div class="profile-name">{{ $profile->name }}</div>
                    <div class="profile-email">{{ $profile->email }}</div>
                    <div class="profile-pill-stack">
                      <span class="profile-pill">{{ $roleLabel }}</span>
                      <span class="profile-pill">{{ $profile->status ? 'Active Account' : 'Inactive Account' }}</span>
                    </div>
                  </div>
                </div>
              </div>
              <div class="col-lg-4">
                <div class="profile-stat-grid">
                  <div class="profile-stat">
                    <div class="profile-stat-label">Assigned Studies</div>
                    <div class="profile-stat-value">{{ $assignedStudiesCount }}</div>
                    <div class="profile-stat-subtext">Accessible study scope</div>
                  </div>
                  <div class="profile-stat">
                    <div class="profile-stat-label">Last Login</div>
                    <div class="profile-stat-value" style="font-size:1.05rem;">
                      {{ $profile->last_login ? \Carbon\Carbon::parse($profile->last_login)->format('d M Y') : 'N/A' }}
                    </div>
                    <div class="profile-stat-subtext">Recent account activity</div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="row">
          <div class="col-lg-7">
            <div class="card profile-panel">
              <div class="card-header">
                <h4 class="card-title mb-0">Edit Profile Details</h4>
              </div>
              <div class="card-body">
                <form method="POST" action="{{ admin_url('profile/update-details') }}" enctype="multipart/form-data">
                  @csrf
                  <div class="profile-form-grid">
                    <div class="profile-field">
                      <label class="form-label">Full Name</label>
                      <input type="text" name="name" class="form-control"
                        value="{{ old('name', $profile->name) }}">
                    </div>
                    <div class="profile-field">
                      <label class="form-label">Email Address</label>
                      <input type="email" name="email" class="form-control"
                        value="{{ old('email', $profile->email) }}">
                    </div>
                    <div class="profile-field">
                      <label class="form-label">Mobile Number</label>
                      <input type="text" name="mobile" class="form-control"
                        value="{{ old('mobile', $profile->mobile) }}">
                    </div>
                    <div class="profile-field">
                      <label class="form-label">Profile Picture</label>
                      <input type="file" name="profile_picture" class="form-control">
                    </div>
                  </div>
                  <div class="profile-actions mt-3">
                    <button type="submit" class="btn btn-primary">Save Profile</button>
                    <a href="{{ admin_url('profile') }}" class="btn btn-light">Reset</a>
                  </div>
                </form>
              </div>
            </div>
          </div>

          <div class="col-lg-5">
            <div class="card profile-panel mb-4">
              <div class="card-header">
                <h4 class="card-title mb-0">Change Password</h4>
              </div>
              <div class="card-body">
                <form method="POST" action="{{ admin_url('profile/update-password') }}">
                  @csrf
                  <div class="profile-password-grid">
                    <div class="profile-field">
                      <label class="form-label">Current Password</label>
                      <input type="password" name="current_password" class="form-control">
                    </div>
                    <div class="profile-field">
                      <label class="form-label">New Password</label>
                      <input type="password" name="password" class="form-control">
                    </div>
                    <div class="profile-field">
                      <label class="form-label">Confirm New Password</label>
                      <input type="password" name="password_confirmation" class="form-control">
                    </div>
                  </div>
                  <div class="password-help mb-3">Use at least 8 characters and choose a password different from your
                    current one.</div>
                  <div class="profile-actions">
                    <button type="submit" class="btn btn-primary">Update Password</button>
                  </div>
                </form>
              </div>
            </div>

            <div class="card profile-panel">
              <div class="card-header">
                <h4 class="card-title mb-0">Account Summary</h4>
              </div>
              <div class="card-body">
                <div class="profile-summary-list">
                  <div class="profile-summary-item">
                    <div class="profile-summary-label">Role</div>
                    <div class="profile-summary-value">{{ $roleLabel }}</div>
                  </div>
                  <div class="profile-summary-item">
                    <div class="profile-summary-label">Status</div>
                    <div class="profile-summary-value">{{ $profile->status ? 'Active' : 'Inactive' }}</div>
                  </div>
                  <div class="profile-summary-item">
                    <div class="profile-summary-label">Last Login</div>
                    <div class="profile-summary-value">
                      {{ $profile->last_login ? \Carbon\Carbon::parse($profile->last_login)->format('d M Y h:i A') : 'Not available' }}
                    </div>
                  </div>
                  <div class="profile-summary-item">
                    <div class="profile-summary-label">Member Since</div>
                    <div class="profile-summary-value">{{ $profile->created_at?->format('d M Y') }}</div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
@endsection
