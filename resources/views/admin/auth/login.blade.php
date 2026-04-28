<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8" />
  <title>Sign In | {{ config('app.name') }}</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta content="{{ config('app.name') }}" name="description" />
  <link rel="shortcut icon" href="{{ storage_url('backend/') }}/assets/images/favicon.ico" />
  <link rel="stylesheet" href="{{ storage_url('backend/') }}/assets/css/preloader.min.css" type="text/css" />
  <link href="{{ storage_url('backend/') }}/assets/css/bootstrap.min.css" id="bootstrap-style" rel="stylesheet"
    type="text/css" />
  <link href="{{ storage_url('backend/') }}/assets/css/icons.min.css" rel="stylesheet" type="text/css" />
  <link href="{{ storage_url('backend/') }}/assets/css/app.min.css" id="app-style" rel="stylesheet" type="text/css" />
  <style>
    :root {
      --login-surface: #ffffff;
      --login-border: rgba(203, 218, 232, 0.9);
      --login-text: #243244;
      --login-muted: #6a7d92;
      --login-primary: #3159cf;
      --login-primary-deep: #2448ad;
      --login-accent: #0f766e;
    }

    body {
      min-height: 100vh;
      background:
        radial-gradient(circle at top left, rgba(20, 184, 166, 0.08), transparent 20%),
        radial-gradient(circle at bottom right, rgba(49, 89, 207, 0.1), transparent 22%),
        linear-gradient(180deg, #eef4fb 0%, #f7fbff 100%);
      color: var(--login-text);
    }

    .auth-shell {
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 1.5rem;
    }

    .auth-frame {
      width: min(1180px, 100%);
      min-height: 720px;
      display: grid;
      grid-template-columns: minmax(320px, 0.95fr) minmax(420px, 0.85fr);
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
      font-size: clamp(2rem, 4vw, 3.05rem);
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

    .auth-feature-list {
      display: grid;
      gap: 0.9rem;
      max-width: 520px;
    }

    .auth-feature-item {
      display: grid;
      grid-template-columns: 42px 1fr;
      gap: 0.85rem;
      align-items: start;
      padding: 0.95rem 1rem;
      border-radius: 18px;
      background: rgba(255, 255, 255, 0.08);
      border: 1px solid rgba(255, 255, 255, 0.08);
    }

    .auth-feature-icon {
      width: 42px;
      height: 42px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      border-radius: 14px;
      background: rgba(255, 255, 255, 0.14);
      font-size: 1.1rem;
    }

    .auth-feature-title {
      color: #fff;
      font-size: 0.95rem;
      font-weight: 700;
      margin-bottom: 0.2rem;
    }

    .auth-feature-copy {
      color: rgba(255, 255, 255, 0.72);
      font-size: 0.86rem;
      line-height: 1.55;
    }

    .auth-panel {
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 2.25rem;
      background:
        linear-gradient(180deg, rgba(255, 255, 255, 0.92) 0%, rgba(247, 251, 255, 0.98) 100%);
    }

    .auth-card {
      width: min(430px, 100%);
      padding: 2rem 1.9rem;
      border-radius: 24px;
      background: rgba(255, 255, 255, 0.95);
      border: 1px solid var(--login-border);
      box-shadow: 0 18px 42px rgba(35, 62, 90, 0.08);
    }

    .auth-card-head {
      margin-bottom: 1.4rem;
    }

    .auth-card-title {
      font-size: 1.65rem;
      font-weight: 800;
      color: var(--login-text);
      margin-bottom: 0.35rem;
    }

    .auth-card-copy {
      color: var(--login-muted);
      font-size: 0.94rem;
      line-height: 1.6;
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
      color: #223345;
    }

    .auth-form-shell .form-control:focus {
      border-color: rgba(49, 89, 207, 0.45);
      box-shadow: 0 0 0 0.22rem rgba(49, 89, 207, 0.12);
    }

    .auth-pass-inputgroup {
      border-radius: 16px;
      overflow: hidden;
    }

    .auth-pass-inputgroup .form-control {
      border-top-right-radius: 0;
      border-bottom-right-radius: 0;
      border-right: 0;
    }

    .auth-pass-inputgroup .btn {
      border-color: #d9e4ef;
      background: linear-gradient(180deg, #ffffff 0%, #f8fbfe 100%);
      color: #5e7388;
      min-width: 56px;
      border-top-right-radius: 16px;
      border-bottom-right-radius: 16px;
    }

    .auth-form-shell .form-check-label {
      color: #607488;
      font-weight: 600;
    }

    .auth-submit-btn {
      min-height: 52px;
      border: 0;
      border-radius: 16px;
      background: linear-gradient(135deg, #3159cf 0%, #5f5de7 100%);
      box-shadow: 0 16px 30px rgba(95, 93, 231, 0.24);
      font-weight: 800;
      letter-spacing: 0.01em;
    }

    .auth-submit-btn:hover {
      background: linear-gradient(135deg, #284bb7 0%, #5351d6 100%);
    }

    .auth-secondary-link {
      color: var(--login-primary);
      font-weight: 700;
      text-decoration: none;
    }

    .auth-secondary-link:hover {
      color: var(--login-primary-deep);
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

        <div class="auth-kicker"><i class="mdi mdi-shield-lock-outline"></i> Secure Access</div>
        <h1>Welcome back to your clinical operations workspace.</h1>
        <p class="auth-side-copy">
          Sign in to manage studies, review site activity, monitor subject progress, or access sponsor reporting from one calm, focused workspace.
        </p>

        <div class="auth-feature-list">
          <div class="auth-feature-item">
            <span class="auth-feature-icon"><i class="mdi mdi-database-search-outline"></i></span>
            <div>
              <div class="auth-feature-title">Study-to-visit visibility</div>
              <div class="auth-feature-copy">Move cleanly from studies to sites, subjects, visits, and form-level activity without losing context.</div>
            </div>
          </div>
          <div class="auth-feature-item">
            <span class="auth-feature-icon"><i class="mdi mdi-clipboard-text-search-outline"></i></span>
            <div>
              <div class="auth-feature-title">Query and audit oversight</div>
              <div class="auth-feature-copy">Review query history, aging, and audit details with the same role-aware access controls used throughout the platform.</div>
            </div>
          </div>
          <div class="auth-feature-item">
            <span class="auth-feature-icon"><i class="mdi mdi-account-check-outline"></i></span>
            <div>
              <div class="auth-feature-title">Role-based access</div>
              <div class="auth-feature-copy">Admin, CRA, Hospital, PI, and Sponsor users each enter the workflow and data scope designed for their role.</div>
            </div>
          </div>
        </div>
      </section>

      <section class="auth-panel">
        <div class="auth-card">
          <div class="auth-card-head">
            <div class="auth-card-title">Sign In</div>
            <div class="auth-card-copy">Use your assigned credentials to continue into the operational or sponsor portal.</div>
          </div>

          <x-result-notification-field />

          <form action="{{ admin_url('login') }}" method="post" class="auth-form-shell">
            @csrf
            <div class="mb-3">
              <label class="form-label">Username</label>
              <input type="text" name="username" class="form-control" placeholder="Enter username"
                value="{{ old('username') }}">
            </div>

            <div class="mb-3">
              <label class="form-label">Password</label>
              <div class="input-group auth-pass-inputgroup">
                <input type="password" name="password" class="form-control" placeholder="Enter password"
                  aria-label="Password" aria-describedby="password-addon" />
                <button class="btn shadow-none ms-0" type="button" id="password-addon">
                  <i class="mdi mdi-eye-outline"></i>
                </button>
              </div>
            </div>

            <div class="row mb-4">
              <div class="col">
                <div class="form-check">
                  <input class="form-check-input" type="checkbox" id="remember-check" />
                  <label class="form-check-label" for="remember-check">Remember me</label>
                </div>
              </div>
            </div>

            <div class="mb-3">
              <button class="btn btn-primary w-100 auth-submit-btn waves-effect waves-light" type="submit">
                Sign In
              </button>
            </div>
          </form>

          <div class="mt-4 text-center">
            <a href="{{ admin_url('account/password/reset') }}" class="auth-secondary-link">Forgot Password?</a>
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
  <script src="{{ storage_url('backend/') }}/assets/js/pages/pass-addon.init.js"></script>
</body>

</html>
