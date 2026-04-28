<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8" />
  <title>Invalid Link | {{ config('app.name') }}</title>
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

    .invalid-card {
      width: min(560px, 100%);
      padding: 2.1rem 1.9rem;
      border-radius: 26px;
      background: rgba(255, 255, 255, 0.94);
      border: 1px solid rgba(203, 218, 232, 0.9);
      box-shadow: 0 26px 60px rgba(24, 49, 75, 0.12);
      text-align: center;
    }

    .invalid-icon {
      width: 78px;
      height: 78px;
      margin: 0 auto 1.15rem;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      border-radius: 22px;
      background: linear-gradient(135deg, #fee2e2 0%, #fff1f1 100%);
      color: #c2410c;
      font-size: 2rem;
      box-shadow: 0 16px 30px rgba(194, 65, 12, 0.12);
    }

    .invalid-title {
      font-size: 1.9rem;
      font-weight: 800;
      color: #243244;
      margin-bottom: 0.5rem;
    }

    .invalid-copy {
      max-width: 420px;
      margin: 0 auto 1.4rem;
      color: #6a7d92;
      font-size: 0.96rem;
      line-height: 1.7;
    }

    .invalid-link-btn {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      min-height: 48px;
      padding: 0.85rem 1.35rem;
      border-radius: 16px;
      background: linear-gradient(135deg, #3159cf 0%, #5f5de7 100%);
      color: #fff;
      text-decoration: none;
      font-weight: 800;
      box-shadow: 0 16px 30px rgba(95, 93, 231, 0.24);
    }

    .invalid-link-btn:hover {
      color: #fff;
      background: linear-gradient(135deg, #284bb7 0%, #5351d6 100%);
    }

    .invalid-footer {
      margin-top: 1.5rem;
      color: #7b8ea2;
      font-size: 0.86rem;
    }
  </style>
</head>

<body>
  <div class="auth-shell">
    <div class="invalid-card">
      <div class="invalid-icon"><i class="mdi mdi-link-variant-off"></i></div>
      <div class="invalid-title">This link is no longer valid</div>
      <div class="invalid-copy">
        The password reset link may have expired or already been used. Please request a new one and try again.
      </div>

      <x-result-notification-field />

      <a href="{{ aurl('login') }}/" class="invalid-link-btn">Back to Login</a>

      <div class="invalid-footer">
        &copy;
        <script>
          document.write(new Date().getFullYear());
        </script>
        {{ config('app.name') }}
      </div>
    </div>
  </div>

  <script src="{{ storage_url('backend/') }}/assets/libs/jquery/jquery.min.js"></script>
  <script src="{{ storage_url('backend/') }}/assets/libs/bootstrap/js/bootstrap.bundle.min.js"></script>
</body>

</html>
