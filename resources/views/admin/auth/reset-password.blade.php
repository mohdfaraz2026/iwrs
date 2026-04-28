<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8" />
  <title>Reset Password | {{ config('app.name') }}</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta content="{{ config('app.name') }}" name="description" />
  <link rel="shortcut icon" href="{{ storage_url('backend/') }}/assets/images/favicon.ico" />
  <link rel="stylesheet" href="{{ storage_url('backend/') }}/assets/css/preloader.min.css" type="text/css" />
  <link href="{{ storage_url('backend/') }}/assets/css/bootstrap.min.css" id="bootstrap-style" rel="stylesheet"
    type="text/css" />
  <link href="{{ storage_url('backend/') }}/assets/css/icons.min.css" rel="stylesheet" type="text/css" />
  <link href="{{ storage_url('backend/') }}/assets/css/app.min.css" id="app-style" rel="stylesheet" type="text/css" />
  <style>
    body {
      min-height: 100vh;
      background:
        radial-gradient(circle at top left, rgba(20, 184, 166, 0.08), transparent 20%),
        radial-gradient(circle at bottom right, rgba(49, 89, 207, 0.1), transparent 22%),
        linear-gradient(180deg, #eef4fb 0%, #f7fbff 100%);
      color: #243244;
    }

    .auth-shell {
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 1.5rem;
    }

    .auth-frame {
      width: min(1120px, 100%);
      min-height: 690px;
      display: grid;
      grid-template-columns: minmax(320px, 0.95fr) minmax(420px, 0.82fr);
      background: rgba(255, 255, 255, 0.78);
      border: 1px solid rgba(214, 226, 237, 0.85);
      border-radius: 28px;
      overflow: hidden;
      box-shadow: 0 28px 70px rgba(24, 49, 75, 0.14);
      backdrop-filter: blur(12px);
    }

    .auth-side {
      position: relative;
      overflow: hidden;
      padding: 2.5rem 2.3rem;
      background:
        radial-gradient(circle at top right, rgba(20, 184, 166, 0.18), transparent 28%),
        radial-gradient(circle at bottom left, rgba(96, 165, 250, 0.18), transparent 30%),
        linear-gradient(145deg, #18314b 0%, #214866 58%, #0f766e 100%);
      color: #f8fbff;
    }

    .auth-side::before,
    .auth-side::after {
      content: "";
      position: absolute;
      border-radius: 999px;
      background: rgba(255, 255, 255, 0.05);
    }

    .auth-side::before {
      width: 230px;
      height: 230px;
      top: -70px;
      right: -70px;
    }

    .auth-side::after {
      width: 160px;
      height: 160px;
      bottom: -45px;
      left: -45px;
    }

    .auth-side > * {
      position: relative;
      z-index: 1;
    }

    .auth-brand {
      display: inline-flex;
      align-items: center;
      gap: 0.85rem;
      margin-bottom: 2rem;
      text-decoration: none;
      color: #fff;
      font-weight: 800;
      font-size: 1.35rem;
    }

    .auth-brand-icon {
      width: 54px;
      height: 54px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      border-radius: 18px;
      background: rgba(255, 255, 255, 0.12);
      box-shadow: 0 16px 30px rgba(15, 23, 42, 0.18);
      font-size: 1.4rem;
    }

    .auth-kicker {
      display: inline-flex;
      align-items: center;
      gap: 0.45rem;
      padding: 0.45rem 0.78rem;
      border-radius: 999px;
      margin-bottom: 1rem;
      background: rgba(255, 255, 255, 0.12);
      font-size: 0.78rem;
      font-weight: 700;
      letter-spacing: 0.06em;
      text-transform: uppercase;
      color: rgba(255, 255, 255, 0.94);
    }

    .auth-side h1 {
      color: #fff;
      font-size: clamp(2rem, 4vw, 2.9rem);
      line-height: 1.08;
      margin-bottom: 0.9rem;
      max-width: 520px;
    }

    .auth-side-copy {
      max-width: 520px;
      color: rgba(255, 255, 255, 0.8);
      font-size: 1rem;
      line-height: 1.75;
      margin-bottom: 2rem;
    }

    .auth-requirement-list {
      display: grid;
      gap: 0.85rem;
      max-width: 520px;
    }

    .auth-requirement {
      padding: 0.95rem 1rem;
      border-radius: 18px;
      background: rgba(255, 255, 255, 0.08);
      border: 1px solid rgba(255, 255, 255, 0.08);
      color: rgba(255, 255, 255, 0.82);
      line-height: 1.6;
      font-size: 0.9rem;
    }

    .auth-panel {
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 2.25rem;
      background: linear-gradient(180deg, rgba(255, 255, 255, 0.92) 0%, rgba(247, 251, 255, 0.98) 100%);
    }

    .auth-card {
      width: min(430px, 100%);
      padding: 2rem 1.9rem;
      border-radius: 24px;
      background: rgba(255, 255, 255, 0.95);
      border: 1px solid rgba(203, 218, 232, 0.9);
      box-shadow: 0 18px 42px rgba(35, 62, 90, 0.08);
    }

    .auth-card-title {
      font-size: 1.65rem;
      font-weight: 800;
      color: #243244;
      margin-bottom: 0.35rem;
    }

    .auth-card-copy {
      color: #6a7d92;
      font-size: 0.94rem;
      line-height: 1.6;
      margin-bottom: 1.3rem;
    }

    .auth-form-shell .form-label {
      font-size: 0.82rem;
      font-weight: 700;
      color: #566d84;
      text-transform: uppercase;
      letter-spacing: 0.04em;
      margin-bottom: 0.45rem;
    }

    .auth-form-shell .form-control {
      min-height: 50px;
      border-radius: 16px;
      border: 1px solid #d9e4ef;
      padding-inline: 0.95rem;
      background: linear-gradient(180deg, #ffffff 0%, #f8fbfe 100%);
    }

    .auth-form-shell .form-control:focus {
      border-color: rgba(49, 89, 207, 0.45);
      box-shadow: 0 0 0 0.22rem rgba(49, 89, 207, 0.12);
    }

    .auth-submit-btn {
      min-height: 52px;
      border: 0;
      border-radius: 16px;
      background: linear-gradient(135deg, #3159cf 0%, #5f5de7 100%);
      box-shadow: 0 16px 30px rgba(95, 93, 231, 0.24);
      font-weight: 800;
    }

    .auth-submit-btn:hover {
      background: linear-gradient(135deg, #284bb7 0%, #5351d6 100%);
    }

    .auth-secondary-link {
      color: #3159cf;
      font-weight: 700;
      text-decoration: none;
    }

    .auth-footer {
      margin-top: 1.45rem;
      color: #7b8ea2;
      font-size: 0.86rem;
      text-align: center;
    }

    @media (max-width: 991px) {
      .auth-frame {
        grid-template-columns: 1fr;
        min-height: auto;
      }

      .auth-side {
        padding: 2rem 1.5rem;
      }

      .auth-panel {
        padding: 1.5rem;
      }
    }

    @media (max-width: 575px) {
      .auth-shell {
        padding: 0.85rem;
      }

      .auth-card {
        padding: 1.5rem 1.1rem;
        border-radius: 20px;
      }
    }
  </style>
</head>

<body>
  <div class="auth-shell">
    <div class="auth-frame">
      <section class="auth-side">
        <a href="{{ url('/') }}" class="auth-brand">
          <span class="auth-brand-icon"><i class="mdi mdi-flask-outline"></i></span>
          <span>{{ config('app.name') }}</span>
        </a>

        <div class="auth-kicker"><i class="mdi mdi-shield-sync-outline"></i> New Password</div>
        <h1>Create a fresh password and get back to work.</h1>
        <p class="auth-side-copy">
          Choose a strong new password to secure your account and restore access to the clinical workspace.
        </p>

        <div class="auth-requirement-list">
          <div class="auth-requirement">
            Use at least 8 characters with uppercase and lowercase letters.
          </div>
          <div class="auth-requirement">
            Include at least one number and one special character such as <strong>@</strong>, <strong>#</strong>, or <strong>$</strong>.
          </div>
        </div>
      </section>

      <section class="auth-panel">
        <div class="auth-card">
          <div class="auth-card-title">Reset Password</div>
          <div class="auth-card-copy">Set your new password below, then return to login with the updated credentials.</div>

          <x-result-notification-field />

          <form method="post" action="{{ aurl('reset-password') }}" class="auth-form-shell">
            @csrf
            <input type="hidden" name="id" value="{{ $_GET['uid'] }}">
            <input type="hidden" name="remember_token" value="{{ $_GET['token'] }}">

            <div class="mb-3">
              <label class="form-label">New Password</label>
              <input type="password" name="new_password" class="form-control" placeholder="Enter new password">
              @error('new_password')
                <small class="text-danger d-block mt-2">{{ $message }}</small>
              @enderror
            </div>

            <div class="mb-3">
              <label class="form-label">Confirm New Password</label>
              <input type="password" name="confirm_new_password" class="form-control" placeholder="Confirm new password">
              @error('confirm_new_password')
                <small class="text-danger d-block mt-2">{{ $message }}</small>
              @enderror
            </div>

            <div class="mb-3">
              <button class="btn btn-primary w-100 auth-submit-btn waves-effect waves-light" type="submit">
                Update Password
              </button>
            </div>
          </form>

          <div class="mt-4 text-center">
            <a href="{{ aurl('login') }}/" class="auth-secondary-link">Back to Login</a>
          </div>

          <div class="auth-footer">
            &copy;
            <script>
              document.write(new Date().getFullYear());
            </script>
            {{ config('app.name') }}
          </div>
        </div>
      </section>
    </div>
  </div>

  <script src="{{ storage_url('backend/') }}/assets/libs/jquery/jquery.min.js"></script>
  <script src="{{ storage_url('backend/') }}/assets/libs/bootstrap/js/bootstrap.bundle.min.js"></script>
  <script src="{{ storage_url('backend/') }}/assets/libs/metismenu/metisMenu.min.js"></script>
  <script src="{{ storage_url('backend/') }}/assets/libs/simplebar/simplebar.min.js"></script>
  <script src="{{ storage_url('backend/') }}/assets/libs/node-waves/waves.min.js"></script>
  <script src="{{ storage_url('backend/') }}/assets/libs/feather-icons/feather.min.js"></script>
  <script src="{{ storage_url('backend/') }}/assets/libs/pace-js/pace.min.js"></script>
</body>

</html>
