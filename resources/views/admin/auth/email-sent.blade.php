<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8" />
  <title>Email Sent | {{ config('app.name') }}</title>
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

    .status-card {
      width: min(620px, 100%);
      padding: 2.2rem 2rem;
      border-radius: 28px;
      background: rgba(255, 255, 255, 0.95);
      border: 1px solid rgba(203, 218, 232, 0.9);
      box-shadow: 0 26px 60px rgba(24, 49, 75, 0.12);
      text-align: center;
    }

    .status-icon {
      width: 86px;
      height: 86px;
      margin: 0 auto 1.2rem;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      border-radius: 24px;
      background: linear-gradient(135deg, #dcfce7 0%, #ecfdf5 100%);
      color: #0f766e;
      font-size: 2.15rem;
      box-shadow: 0 18px 34px rgba(15, 118, 110, 0.14);
    }

    .status-title {
      font-size: 1.95rem;
      font-weight: 800;
      color: #243244;
      margin-bottom: 0.55rem;
    }

    .status-copy {
      max-width: 470px;
      margin: 0 auto 1.2rem;
      color: #6a7d92;
      font-size: 0.98rem;
      line-height: 1.7;
    }

    .status-email-chip {
      display: inline-flex;
      align-items: center;
      gap: 0.55rem;
      padding: 0.72rem 1rem;
      margin-bottom: 1.3rem;
      border-radius: 999px;
      background: linear-gradient(180deg, #ffffff 0%, #f4f8fc 100%);
      border: 1px solid #d8e4ef;
      color: #35506c;
      font-weight: 700;
      box-shadow: 0 10px 20px rgba(15, 23, 42, 0.04);
      word-break: break-all;
      max-width: 100%;
    }

    .status-email-chip i {
      color: #3159cf;
      font-size: 1rem;
    }

    .status-note {
      max-width: 460px;
      margin: 0 auto 1.45rem;
      padding: 0.95rem 1rem;
      border-radius: 18px;
      background: linear-gradient(180deg, #fbfdff 0%, #f4f8fc 100%);
      border: 1px solid #e1eaf2;
      color: #62778d;
      font-size: 0.9rem;
      line-height: 1.65;
    }

    .status-link-btn {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      min-height: 50px;
      padding: 0.9rem 1.35rem;
      border-radius: 16px;
      background: linear-gradient(135deg, #3159cf 0%, #5f5de7 100%);
      color: #fff;
      text-decoration: none;
      font-weight: 800;
      box-shadow: 0 16px 30px rgba(95, 93, 231, 0.24);
    }

    .status-link-btn:hover {
      color: #fff;
      background: linear-gradient(135deg, #284bb7 0%, #5351d6 100%);
    }

    .status-footer {
      margin-top: 1.5rem;
      color: #7b8ea2;
      font-size: 0.86rem;
    }
  </style>
</head>

<body>
  <div class="auth-shell">
    <div class="status-card">
      <div class="status-icon"><i class="mdi mdi-email-check-outline"></i></div>
      <div class="status-title">Email Sent</div>
      <div class="status-copy">
        We’ve sent password reset instructions to the email address below. Open the message and follow the link to continue.
      </div>

      <x-result-notification-field />

      <div class="status-email-chip">
        <i class="mdi mdi-email-outline"></i>
        <span>{{ session()->get('forget_password_email') }}</span>
      </div>

      <div class="status-note">
        If you don’t see the email in a few minutes, check spam or promotions first, then request another reset if needed.
      </div>

      <a href="{{ aurl('account/password/reset') }}/" class="status-link-btn">Back to Password Reset</a>

      <div class="status-footer">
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
