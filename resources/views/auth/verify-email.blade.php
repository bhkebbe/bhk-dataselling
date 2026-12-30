<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('components.brand-meta')

    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Verify Your Email | BHK DataSelling</title>

    <style>
        * { box-sizing: border-box; }

        body {
            margin: 0;
            min-height: 100vh;
            font-family: Inter, -apple-system, BlinkMacSystemFont,
                "Segoe UI", sans-serif;
            color: #172554;
            background: #f4f7fc;
        }

        .page {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            position: relative;
            overflow: hidden;
        }

        .topbar {
            width: 100%;
            padding: 22px 6%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: relative;
            z-index: 2;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
            color: #14264a;
        }

        .brand img {
            width: 48px;
            height: 48px;
            object-fit: cover;
            border-radius: 13px;
        }

        .brand-name {
            font-size: 17px;
            font-weight: 900;
            letter-spacing: .4px;
        }

        .brand-subtitle {
            display: block;
            color: #71809c;
            font-size: 9px;
            font-weight: 800;
            letter-spacing: 2px;
            margin-top: 3px;
        }

        .secure-label {
            display: flex;
            align-items: center;
            gap: 7px;
            color: #526582;
            font-size: 12px;
            font-weight: 700;
        }

        .main {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 35px 20px 65px;
            position: relative;
        }

        .main::before,
        .main::after {
            content: "";
            position: absolute;
            border-radius: 50%;
            background: rgba(49, 91, 167, .055);
            pointer-events: none;
        }

        .main::before {
            width: 420px;
            height: 420px;
            top: -170px;
            left: -180px;
        }

        .main::after {
            width: 500px;
            height: 500px;
            bottom: -250px;
            right: -200px;
        }

        .card {
            width: 100%;
            max-width: 490px;
            background: #fff;
            border: 1px solid #e8edf5;
            border-radius: 23px;
            padding: 43px 42px 35px;
            box-shadow: 0 22px 65px rgba(22, 43, 83, .09);
            text-align: center;
            position: relative;
            z-index: 1;
            animation: appear .55s ease both;
        }

        @keyframes appear {
            from { opacity: 0; transform: translateY(16px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .icon-wrap {
            width: 88px;
            height: 88px;
            margin: 0 auto 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 25px;
            background: #edf3ff;
            color: #2855a0;
            position: relative;
        }

        .icon-wrap svg {
            width: 43px;
            height: 43px;
        }

        .icon-check {
            position: absolute;
            width: 27px;
            height: 27px;
            border-radius: 50%;
            right: -5px;
            bottom: -5px;
            background: #159568;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 3px solid white;
            font-size: 13px;
            font-weight: 900;
        }

        .eyebrow {
            color: #3865ae;
            font-size: 10px;
            font-weight: 900;
            letter-spacing: 2px;
            text-transform: uppercase;
            margin-bottom: 11px;
        }

        h1 {
            color: #172b50;
            font-size: 27px;
            line-height: 1.25;
            letter-spacing: -.7px;
            margin: 0 0 13px;
            font-weight: 850;
        }

        .description {
            color: #72809a;
            font-size: 14px;
            line-height: 1.8;
            margin: 0 auto 23px;
        }

        .email-box {
            display: flex;
            align-items: center;
            gap: 12px;
            text-align: left;
            padding: 15px;
            border: 1px solid #e3eaf5;
            border-radius: 13px;
            background: #f8faff;
            margin-bottom: 22px;
        }

        .email-icon {
            width: 39px;
            height: 39px;
            border-radius: 11px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #e8efff;
            color: #315da7;
            flex-shrink: 0;
        }

        .email-label {
            display: block;
            color: #8a97ad;
            font-size: 10px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 4px;
        }

        .email-value {
            display: block;
            color: #263b60;
            font-size: 13px;
            font-weight: 750;
            overflow-wrap: anywhere;
        }

        .notice {
            padding: 13px 15px;
            margin-bottom: 19px;
            border-radius: 11px;
            text-align: left;
            font-size: 12px;
            line-height: 1.6;
        }

        .notice.success {
            color: #08734e;
            background: #eaf9f2;
            border: 1px solid #c8eddb;
        }

        .notice.error {
            color: #a52c39;
            background: #fff0f1;
            border: 1px solid #f6d0d4;
        }

        .primary-button {
            width: 100%;
            min-height: 51px;
            border: 0;
            border-radius: 12px;
            background: #172b50;
            color: white;
            font-size: 12px;
            font-weight: 850;
            letter-spacing: .8px;
            text-transform: uppercase;
            cursor: pointer;
            transition: background .2s, transform .2s, box-shadow .2s;
            box-shadow: 0 7px 17px rgba(23, 43, 80, .15);
        }

        .primary-button:hover {
            background: #254a83;
            transform: translateY(-2px);
            box-shadow: 0 10px 22px rgba(23, 43, 80, .2);
        }

        .primary-button:disabled {
            opacity: .7;
            cursor: wait;
            transform: none;
        }

        .button-content {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .spinner {
            width: 15px;
            height: 15px;
            border: 2px solid rgba(255,255,255,.35);
            border-top-color: white;
            border-radius: 50%;
            display: none;
            animation: spin .7s linear infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        .helper {
            color: #8995a9;
            font-size: 12px;
            line-height: 1.7;
            margin: 18px 0 0;
        }

        .divider {
            height: 1px;
            background: #edf0f5;
            margin: 24px 0 19px;
        }

        .logout-button {
            background: none;
            border: 0;
            padding: 7px;
            color: #63738d;
            font-size: 13px;
            font-weight: 750;
            cursor: pointer;
            transition: color .2s;
        }

        .logout-button:hover { color: #c43c4b; }

        .footer {
            padding: 20px;
            text-align: center;
            color: #94a0b4;
            font-size: 11px;
            position: relative;
            z-index: 1;
        }

        @media (max-width: 560px) {
            .topbar { padding: 17px 20px; }
            .secure-label { font-size: 10px; }
            .brand img { width: 42px; height: 42px; }
            .brand-name { font-size: 15px; }
            .card { padding: 35px 23px 27px; border-radius: 19px; }
            h1 { font-size: 24px; }
            .main { padding: 20px 15px 45px; }
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                animation-duration: .01ms !important;
                transition-duration: .01ms !important;
            }
        }
    </style>
</head>

<body>
<div class="page">

    <header class="topbar">
        <a href="{{ url('/') }}" class="brand">
            <img src="{{ asset('images/sslogo.jpeg') }}" alt="BHK DataSelling Logo">
            <span>
                <span class="brand-name">BHK DataSelling</span>
                <span class="brand-subtitle">BUSINESS CENTRE</span>
            </span>
        </a>

        <div class="secure-label">
            <span aria-hidden="true">🔒</span>
            Secure account verification
        </div>
    </header>

    <main class="main">
        <section class="card">

            <div class="icon-wrap">
                <svg viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="1.5"
                     stroke-linecap="round" stroke-linejoin="round"
                     aria-hidden="true">
                    <rect x="3" y="5" width="18" height="14" rx="2"/>
                    <path d="m3 7 9 6 9-6"/>
                </svg>
                <span class="icon-check">✓</span>
            </div>

            <div class="eyebrow">One last step</div>

            <h1>Verify your email address</h1>

            <p class="description">
                Welcome to BHK DataSelling! Before getting started,
                please confirm your email address using the
                secure verification link we've sent you.
            </p>

            <div class="email-box">
                <div class="email-icon">
                    <svg width="21" height="21" viewBox="0 0 24 24"
                         fill="none" stroke="currentColor"
                         stroke-width="1.8" stroke-linecap="round"
                         stroke-linejoin="round" aria-hidden="true">
                        <rect x="3" y="5" width="18" height="14" rx="2"/>
                        <path d="m3 7 9 6 9-6"/>
                    </svg>
                </div>

                <div>
                    <span class="email-label">Registered email address</span>
                    <span class="email-value">
                        {{ auth()->user()->email }}
                    </span>
                </div>
            </div>

            @if (session('status') === 'verification-link-sent')
                <div class="notice success" role="status">
                    <strong>Verification email sent!</strong><br>
                    A new verification link has been sent.
                    Please check your inbox and spam folder.
                </div>
            @endif

            @if ($errors->any())
                <div class="notice error" role="alert">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST"
                  action="{{ route('verification.send') }}"
                  id="resendVerificationForm">
                @csrf

                <button type="submit" class="primary-button"
                        id="resendVerificationButton">
                    <span class="button-content">
                        <span class="spinner" id="resendSpinner"></span>
                        <span id="resendButtonText">
                            Resend verification email
                        </span>
                    </span>
                </button>
            </form>

            <p class="helper">
                Didn't receive the email? Check your spam folder
                or request another verification link above.
            </p>

            <div class="divider"></div>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="logout-button">
                    ← Log out of your account
                </button>
            </form>

        </section>
    </main>

    <footer class="footer">
        &copy; {{ date('Y') }} BHK DataSelling Business Centre.
        All rights reserved.
    </footer>

</div>

<script>
    document.getElementById('resendVerificationForm')
        ?.addEventListener('submit', function () {
            const button = document.getElementById('resendVerificationButton');
            const spinner = document.getElementById('resendSpinner');
            const text = document.getElementById('resendButtonText');

            button.disabled = true;
            spinner.style.display = 'inline-block';
            text.textContent = 'Sending verification email...';
        });
</script>
</body>
</html>
