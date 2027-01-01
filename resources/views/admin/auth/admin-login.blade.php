<!DOCTYPE html>
<html lang="en">
<head>
    @include('components.brand-meta')
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Admin Sign In | BHK DataSelling</title>

    <meta
        name="description"
        content="Secure administrator sign in for BHK DataSelling."
    >

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --bg: #07111f;
            --bg-2: #0b1728;
            --panel: #101d30;
            --panel-light: #14243a;
            --border: rgba(255, 255, 255, 0.09);
            --text: #f8fafc;
            --muted: #94a3b8;
            --primary: #38bdf8;
            --primary-dark: #0284c7;
            --danger: #fb7185;
            --success: #34d399;
        }

        html,
        body {
            width: 100%;
            min-height: 100%;
        }

        body {
            min-height: 100vh;
            font-family:
                Inter,
                ui-sans-serif,
                system-ui,
                -apple-system,
                BlinkMacSystemFont,
                "Segoe UI",
                sans-serif;

            background:
                radial-gradient(
                    circle at 15% 15%,
                    rgba(14, 165, 233, 0.14),
                    transparent 30%
                ),
                radial-gradient(
                    circle at 85% 80%,
                    rgba(59, 130, 246, 0.12),
                    transparent 32%
                ),
                linear-gradient(
                    135deg,
                    var(--bg),
                    var(--bg-2)
                );

            color: var(--text);

            overflow-x: hidden;
        }

        /* =========================================================
           BACKGROUND
        ========================================================= */

        .background-grid {
            position: fixed;
            inset: 0;
            pointer-events: none;
            opacity: 0.35;

            background-image:
                linear-gradient(
                    rgba(255, 255, 255, 0.025) 1px,
                    transparent 1px
                ),
                linear-gradient(
                    90deg,
                    rgba(255, 255, 255, 0.025) 1px,
                    transparent 1px
                );

            background-size: 48px 48px;
        }

        .orb {
            position: fixed;
            border-radius: 50%;
            pointer-events: none;
            filter: blur(2px);
            animation: float 8s ease-in-out infinite;
        }

        .orb-one {
            width: 280px;
            height: 280px;

            top: -100px;
            right: -80px;

            background:
                radial-gradient(
                    circle,
                    rgba(14, 165, 233, 0.18),
                    transparent 70%
                );
        }

        .orb-two {
            width: 320px;
            height: 320px;

            bottom: -130px;
            left: -120px;

            background:
                radial-gradient(
                    circle,
                    rgba(37, 99, 235, 0.15),
                    transparent 70%
                );

            animation-delay: 2s;
        }

        @keyframes float {
            0%,
            100% {
                transform: translate3d(0, 0, 0);
            }

            50% {
                transform: translate3d(0, -18px, 0);
            }
        }

        /* =========================================================
           PAGE
        ========================================================= */

        .page {
            position: relative;
            z-index: 2;

            min-height: 100vh;

            display: flex;
            align-items: center;
            justify-content: center;

            padding: 32px 20px;
        }

        .auth-wrapper {
            width: 100%;
            max-width: 1120px;

            display: grid;
            grid-template-columns: 1.05fr 0.95fr;

            min-height: 650px;

            border: 1px solid var(--border);
            border-radius: 30px;

            overflow: hidden;

            background:
                linear-gradient(
                    145deg,
                    rgba(20, 36, 58, 0.96),
                    rgba(7, 17, 31, 0.97)
                );

            box-shadow:
                0 35px 100px rgba(0, 0, 0, 0.45),
                inset 0 1px 0 rgba(255, 255, 255, 0.04);

            backdrop-filter: blur(20px);

            animation: pageIn 0.7s ease both;
        }

        @keyframes pageIn {
            from {
                opacity: 0;
                transform: translateY(20px) scale(0.985);
            }

            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        /* =========================================================
           LEFT BRAND PANEL
        ========================================================= */

        .brand-panel {
            position: relative;

            padding: 58px;

            display: flex;
            flex-direction: column;
            justify-content: space-between;

            background:
                radial-gradient(
                    circle at 20% 20%,
                    rgba(56, 189, 248, 0.15),
                    transparent 30%
                ),
                linear-gradient(
                    145deg,
                    #0e2238,
                    #081421
                );

            border-right: 1px solid var(--border);

            overflow: hidden;
        }

        .brand-panel::before {
            content: "";

            position: absolute;

            width: 400px;
            height: 400px;

            top: -200px;
            right: -200px;

            border-radius: 50%;

            border: 1px solid rgba(56, 189, 248, 0.08);
        }

        .brand-panel::after {
            content: "";

            position: absolute;

            width: 250px;
            height: 250px;

            bottom: -130px;
            left: -100px;

            border-radius: 50%;

            background:
                radial-gradient(
                    circle,
                    rgba(37, 99, 235, 0.16),
                    transparent 70%
                );
        }

        .brand-content {
            position: relative;
            z-index: 2;
        }

        .logo-link {
            display: inline-flex;

            align-items: center;
            gap: 15px;

            text-decoration: none;
            color: white;

            margin-bottom: 60px;
        }

        .logo {
            width: 58px;
            height: 58px;

            object-fit: cover;

            border-radius: 16px;

            border: 1px solid rgba(255, 255, 255, 0.12);

            box-shadow:
                0 12px 35px rgba(0, 0, 0, 0.3);

            background: white;
        }

        .brand-name {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .brand-name strong {
            font-size: 19px;
            font-weight: 800;

            letter-spacing: -0.03em;
        }

        .brand-name span {
            font-size: 10px;

            text-transform: uppercase;
            letter-spacing: 0.18em;

            color: #7dd3fc;
            font-weight: 700;
        }

        .admin-badge {
            display: inline-flex;

            align-items: center;
            gap: 8px;

            padding: 8px 12px;

            border-radius: 999px;

            background: rgba(56, 189, 248, 0.08);

            border: 1px solid rgba(56, 189, 248, 0.16);

            color: #7dd3fc;

            font-size: 10px;
            font-weight: 800;

            letter-spacing: 0.14em;
            text-transform: uppercase;

            margin-bottom: 22px;
        }

        .status-dot {
            width: 7px;
            height: 7px;

            border-radius: 50%;

            background: var(--success);

            box-shadow:
                0 0 0 4px rgba(52, 211, 153, 0.08);

            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0%,
            100% {
                opacity: 1;
            }

            50% {
                opacity: 0.45;
            }
        }

        .brand-panel h1 {
            max-width: 480px;

            font-size: clamp(
                38px,
                4vw,
                62px
            );

            line-height: 1.03;

            letter-spacing: -0.055em;

            margin-bottom: 22px;
        }

        .brand-panel h1 span {
            color: #38bdf8;
        }

        .brand-description {
            max-width: 470px;

            color: var(--muted);

            font-size: 15px;
            line-height: 1.8;
        }

        .security-items {
            position: relative;
            z-index: 2;

            display: grid;
            gap: 12px;

            margin-top: 45px;
        }

        .security-item {
            display: flex;
            align-items: center;
            gap: 12px;

            color: #cbd5e1;

            font-size: 13px;
        }

        .security-icon {
            width: 34px;
            height: 34px;

            display: flex;
            align-items: center;
            justify-content: center;

            border-radius: 10px;

            background: rgba(255, 255, 255, 0.04);

            border: 1px solid var(--border);

            color: #7dd3fc;
        }

        /* =========================================================
           LOGIN PANEL
        ========================================================= */

        .login-panel {
            padding: 58px;

            display: flex;
            align-items: center;
            justify-content: center;
        }

        .login-container {
            width: 100%;
            max-width: 420px;
        }

        .mobile-logo {
            display: none;
        }

        .login-header {
            margin-bottom: 34px;
        }

        .login-header .eyebrow {
            color: #38bdf8;

            font-size: 11px;
            font-weight: 800;

            text-transform: uppercase;
            letter-spacing: 0.18em;

            margin-bottom: 12px;
        }

        .login-header h2 {
            font-size: 32px;

            line-height: 1.15;

            letter-spacing: -0.04em;

            margin-bottom: 10px;
        }

        .login-header p {
            color: var(--muted);

            font-size: 14px;
            line-height: 1.6;
        }

        /* =========================================================
           ERRORS
        ========================================================= */

        .alert {
            padding: 13px 15px;

            border-radius: 12px;

            margin-bottom: 20px;

            font-size: 13px;
            line-height: 1.5;
        }

        .alert-error {
            color: #fecdd3;

            background: rgba(244, 63, 94, 0.08);

            border: 1px solid rgba(244, 63, 94, 0.18);
        }

        .alert-success {
            color: #a7f3d0;

            background: rgba(16, 185, 129, 0.08);

            border: 1px solid rgba(16, 185, 129, 0.18);
        }

        /* =========================================================
           FORM
        ========================================================= */

        .form-group {
            margin-bottom: 20px;
        }

        .form-label {
            display: flex;

            justify-content: space-between;

            margin-bottom: 8px;

            font-size: 12px;

            color: #cbd5e1;

            font-weight: 700;
        }

        .field-wrapper {
            position: relative;
        }

        .field-icon {
            position: absolute;

            left: 15px;
            top: 50%;

            width: 18px;
            height: 18px;

            transform: translateY(-50%);

            color: #64748b;

            pointer-events: none;
        }

        .form-input {
            width: 100%;

            height: 54px;

            padding: 0 46px;

            border-radius: 14px;

            border: 1px solid rgba(255, 255, 255, 0.09);

            background: rgba(255, 255, 255, 0.035);

            color: white;

            outline: none;

            font-size: 14px;

            transition:
                border-color 0.2s ease,
                background 0.2s ease,
                box-shadow 0.2s ease;
        }

        .form-input::placeholder {
            color: #64748b;
        }

        .form-input:hover {
            background: rgba(255, 255, 255, 0.05);
        }

        .form-input:focus {
            border-color: rgba(56, 189, 248, 0.55);

            background: rgba(56, 189, 248, 0.035);

            box-shadow:
                0 0 0 4px rgba(56, 189, 248, 0.07);
        }

        .password-toggle {
            position: absolute;

            right: 13px;
            top: 50%;

            transform: translateY(-50%);

            width: 30px;
            height: 30px;

            border: 0;

            background: transparent;

            color: #64748b;

            cursor: pointer;

            border-radius: 8px;

            display: flex;
            align-items: center;
            justify-content: center;

            transition:
                color 0.2s ease,
                background 0.2s ease;
        }

        .password-toggle:hover {
            color: #bae6fd;

            background: rgba(255, 255, 255, 0.05);
        }

        .password-toggle svg {
            width: 17px;
            height: 17px;
        }

        .form-options {
            display: flex;

            align-items: center;
            justify-content: space-between;

            margin-top: -4px;
            margin-bottom: 24px;
        }

        .remember {
            display: flex;
            align-items: center;
            gap: 8px;

            color: #94a3b8;

            font-size: 12px;

            cursor: pointer;
        }

        .remember input {
            accent-color: #38bdf8;
        }

        .forgot {
            color: #7dd3fc;

            text-decoration: none;

            font-size: 12px;
            font-weight: 600;
        }

        .forgot:hover {
            text-decoration: underline;
        }

        /* =========================================================
           BUTTON
        ========================================================= */

        .login-button {
            width: 100%;

            height: 54px;

            border: 0;

            border-radius: 14px;

            cursor: pointer;

            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;

            color: #03111d;

            background:
                linear-gradient(
                    135deg,
                    #7dd3fc,
                    #38bdf8
                );

            font-size: 14px;
            font-weight: 800;

            box-shadow:
                0 12px 30px rgba(14, 165, 233, 0.18);

            transition:
                transform 0.2s ease,
                box-shadow 0.2s ease,
                opacity 0.2s ease;
        }

        .login-button:hover {
            transform: translateY(-2px);

            box-shadow:
                0 17px 35px rgba(14, 165, 233, 0.25);
        }

        .login-button:active {
            transform: translateY(0);
        }

        .login-button:disabled {
            cursor: not-allowed;
            opacity: 0.7;
            transform: none;
        }

        .button-spinner {
            width: 18px;
            height: 18px;

            border: 2px solid rgba(3, 17, 29, 0.25);

            border-top-color: #03111d;

            border-radius: 50%;

            animation: spin 0.7s linear infinite;
        }

        @keyframes spin {
            to {
                transform: rotate(360deg);
            }
        }

        /* =========================================================
           SECURITY NOTICE
        ========================================================= */

        .security-notice {
            margin-top: 24px;

            padding: 14px;

            display: flex;
            gap: 10px;

            border-radius: 13px;

            background: rgba(255, 255, 255, 0.025);

            border: 1px solid var(--border);

            color: #64748b;

            font-size: 11px;

            line-height: 1.6;
        }

        .security-notice svg {
            flex-shrink: 0;

            width: 16px;
            height: 16px;

            color: #38bdf8;

            margin-top: 1px;
        }

        .footer-text {
            margin-top: 30px;

            text-align: center;

            color: #475569;

            font-size: 11px;
        }

        /* =========================================================
           RESPONSIVE
        ========================================================= */

        @media (max-width: 900px) {

            .auth-wrapper {
                grid-template-columns: 1fr;

                max-width: 560px;

                min-height: auto;
            }

            .brand-panel {
                display: none;
            }

            .login-panel {
                padding: 45px 28px;
            }

            .mobile-logo {
                display: flex;

                align-items: center;
                justify-content: center;

                margin-bottom: 35px;
            }

            .mobile-logo a {
                display: inline-flex;

                align-items: center;
                gap: 12px;

                color: white;

                text-decoration: none;
            }

            .mobile-logo img {
                width: 48px;
                height: 48px;

                border-radius: 13px;

                object-fit: cover;
            }

            .mobile-logo strong {
                font-size: 17px;
            }

            .mobile-logo span {
                display: block;

                color: #7dd3fc;

                font-size: 9px;

                text-transform: uppercase;

                letter-spacing: 0.15em;
            }
        }

        @media (max-width: 480px) {

            .page {
                padding: 15px;
            }

            .auth-wrapper {
                border-radius: 22px;
            }

            .login-panel {
                padding: 35px 20px;
            }

            .login-header h2 {
                font-size: 28px;
            }

            .form-options {
                align-items: flex-start;

                gap: 12px;

                flex-direction: column;
            }
        }
    </style>
</head>

<body>

    <div class="background-grid"></div>

    <div class="orb orb-one"></div>
    <div class="orb orb-two"></div>


    <main class="page">

        <section class="auth-wrapper">


            {{-- =====================================================
                 ADMIN BRAND PANEL
            ====================================================== --}}

            <aside class="brand-panel">

                <div class="brand-content">

                    <a
                        href="{{ url('/') }}"
                        class="logo-link"
                    >

                        <img
                            src="{{ asset('images/bhklogo.jpg') }}"
                            alt="BHK DataSelling Logo"
                            class="logo"
                        >

                        <div class="brand-name">

                            <strong>
                                BHK DataSelling
                            </strong>

                            <span>
                                Digital Services
                            </span>

                        </div>

                    </a>


                    <div class="admin-badge">

                        <span class="status-dot"></span>

                        Administration Portal

                    </div>


                    <h1>
                        Manage your
                        <span>digital platform.</span>
                    </h1>


                    <p class="brand-description">

                        Secure access to the BHK DataSelling administration
                        environment. Manage users, transactions,
                        providers, services, wallet operations and
                        platform configuration from one place.

                    </p>


                    <div class="security-items">

                        <div class="security-item">

                            <span class="security-icon">

                                <svg
                                    width="17"
                                    height="17"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2"
                                >
                                    <rect
                                        x="3"
                                        y="11"
                                        width="18"
                                        height="10"
                                        rx="2"
                                    />

                                    <path
                                        d="M7 11V7a5 5 0 0 1 10 0v4"
                                    />
                                </svg>

                            </span>

                            Protected administrator access

                        </div>


                        <div class="security-item">

                            <span class="security-icon">

                                <svg
                                    width="17"
                                    height="17"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2"
                                >
                                    <path
                                        d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"
                                    />

                                    <path
                                        d="m9 12 2 2 4-4"
                                    />

                                </svg>

                            </span>

                            Role-based platform security

                        </div>


                        <div class="security-item">

                            <span class="security-icon">

                                <svg
                                    width="17"
                                    height="17"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2"
                                >
                                    <path
                                        d="M12 2v20"
                                    />

                                    <path
                                        d="M17 5H9.5a3.5 3.5 0 0 0 0 7H14a3.5 3.5 0 0 1 0 7H6"
                                    />

                                </svg>

                            </span>

                            Monitor platform financial activity

                        </div>

                    </div>

                </div>


                <div
                    style="
                        position:relative;
                        z-index:2;
                        color:#475569;
                        font-size:11px;
                    "
                >
                    © {{ date('Y') }} BHK DataSelling
                </div>

            </aside>



            {{-- =====================================================
                 LOGIN PANEL
            ====================================================== --}}

            <section class="login-panel">

                <div class="login-container">


                    {{-- Mobile logo --}}

                    <div class="mobile-logo">

                        <a href="{{ url('/') }}">

                            <img
                                src="{{ asset('images/bhklogo.jpg') }}"
                                alt="BHK DataSelling Logo"
                            >

                            <div>

                                <strong>
                                    BHK DataSelling
                                </strong>

                                <span>
                                    Administration
                                </span>

                            </div>

                        </a>

                    </div>


                    {{-- Header --}}

                    <div class="login-header">

                        <div class="eyebrow">
                            Secure administrator access
                        </div>

                        <h2>
                            Welcome back
                        </h2>

                        <p>
                            Sign in to continue to your
                            BHK DataSelling administration dashboard.
                        </p>

                    </div>


                    {{-- Validation errors --}}

                    @if ($errors->any())

                        <div class="alert alert-error">

                            @foreach ($errors->all() as $error)

                                <div>
                                    {{ $error }}
                                </div>

                            @endforeach

                        </div>

                    @endif


                    {{-- Session error --}}

                    @if (session('error'))

                        <div class="alert alert-error">

                            {{ session('error') }}

                        </div>

                    @endif


                    {{-- Session success --}}

                    @if (session('success'))

                        <div class="alert alert-success">

                            {{ session('success') }}

                        </div>

                    @endif


                    {{-- =================================================
                         LOGIN FORM
                    ================================================== --}}

                    <form
                        method="POST"
                        action="{{ url('/admin/login') }}"
                        id="adminLoginForm"
                    >

                        @csrf


                        {{-- Email --}}

                        <div class="form-group">

                            <label
                                for="email"
                                class="form-label"
                            >
                                Administrator Email
                            </label>

                            <div class="field-wrapper">

                                <svg
                                    class="field-icon"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2"
                                >

                                    <rect
                                        x="3"
                                        y="5"
                                        width="18"
                                        height="14"
                                        rx="2"
                                    />

                                    <path
                                        d="m3 7 9 6 9-6"
                                    />

                                </svg>

                                <input
                                    type="email"
                                    id="email"
                                    name="email"
                                    class="form-input"
                                    value="{{ old('email') }}"
                                    placeholder="admin@example.com"
                                    autocomplete="email"
                                    required
                                    autofocus
                                >

                            </div>

                        </div>


                        {{-- Password --}}

                        <div class="form-group">

                            <label
                                for="password"
                                class="form-label"
                            >
                                Password
                            </label>

                            <div class="field-wrapper">

                                <svg
                                    class="field-icon"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2"
                                >

                                    <rect
                                        x="3"
                                        y="11"
                                        width="18"
                                        height="10"
                                        rx="2"
                                    />

                                    <path
                                        d="M7 11V7a5 5 0 0 1 10 0v4"
                                    />

                                </svg>


                                <input
                                    type="password"
                                    id="password"
                                    name="password"
                                    class="form-input"
                                    placeholder="Enter your password"
                                    autocomplete="current-password"
                                    required
                                >


                                <button
                                    type="button"
                                    class="password-toggle"
                                    id="passwordToggle"
                                    aria-label="Show password"
                                >

                                    <svg
                                        id="eyeOpen"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="2"
                                    >

                                        <path
                                            d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"
                                        />

                                        <circle
                                            cx="12"
                                            cy="12"
                                            r="3"
                                        />

                                    </svg>


                                    <svg
                                        id="eyeClosed"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="2"
                                        style="display:none;"
                                    >

                                        <path
                                            d="M3 3l18 18"
                                        />

                                        <path
                                            d="M10.6 10.6a2 2 0 0 0 2.8 2.8"
                                        />

                                        <path
                                            d="M9.9 4.2A10.8 10.8 0 0 1 12 4c6.5 0 10 8 10 8a17.3 17.3 0 0 1-3.1 4.3"
                                        />

                                        <path
                                            d="M6.6 6.6C3.7 8.5 2 12 2 12s3.5 8 10 8a10.8 10.8 0 0 0 4.1-.8"
                                        />

                                    </svg>

                                </button>

                            </div>

                        </div>


                        {{-- Options --}}

                        <div class="form-options">

                            <label class="remember">

                                <input
                                    type="checkbox"
                                    name="remember"
                                >

                                <span>
                                    Keep me signed in
                                </span>

                            </label>


                            <a
                                href="{{ url('/forgot-password') }}"
                                class="forgot"
                            >
                                Forgot password?
                            </a>

                        </div>


                        {{-- Login button --}}

                        <button
                            type="submit"
                            class="login-button"
                            id="loginButton"
                        >

                            <span id="loginText">
                                Sign in securely
                            </span>

                            <svg
                                id="loginArrow"
                                width="17"
                                height="17"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2"
                            >

                                <path
                                    d="M5 12h14"
                                />

                                <path
                                    d="m13 6 6 6-6 6"
                                />

                            </svg>

                        </button>

                    </form>


                    {{-- Security notice --}}

                    <div class="security-notice">

                        <svg
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                        >

                            <path
                                d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"
                            />

                            <path
                                d="M12 8v4"
                            />

                            <path
                                d="M12 16h.01"
                            />

                        </svg>

                        <span>
                            This area is restricted to authorized
                            BHK DataSelling administrators. Unauthorized access
                            attempts may be logged for security purposes.
                        </span>

                    </div>


                    <div class="footer-text">

                        BHK DataSelling Administration Portal

                    </div>

                </div>

            </section>

        </section>

    </main>



    <script>

        /*
        |--------------------------------------------------------------------------
        | Password visibility
        |--------------------------------------------------------------------------
        */

        const password =
            document.getElementById('password');

        const passwordToggle =
            document.getElementById('passwordToggle');

        const eyeOpen =
            document.getElementById('eyeOpen');

        const eyeClosed =
            document.getElementById('eyeClosed');


        passwordToggle.addEventListener(
            'click',
            function () {

                const isPassword =
                    password.type === 'password';

                password.type =
                    isPassword
                        ? 'text'
                        : 'password';

                eyeOpen.style.display =
                    isPassword
                        ? 'none'
                        : 'block';

                eyeClosed.style.display =
                    isPassword
                        ? 'block'
                        : 'none';

                passwordToggle.setAttribute(
                    'aria-label',
                    isPassword
                        ? 'Hide password'
                        : 'Show password'
                );

            }
        );


        /*
        |--------------------------------------------------------------------------
        | Login loading / SPA-style feedback
        |--------------------------------------------------------------------------
        */

        const loginForm =
            document.getElementById('adminLoginForm');

        const loginButton =
            document.getElementById('loginButton');

        const loginText =
            document.getElementById('loginText');

        const loginArrow =
            document.getElementById('loginArrow');


        loginForm.addEventListener(
            'submit',
            function () {

                loginButton.disabled = true;

                loginText.textContent =
                    'Signing in...';

                loginArrow.style.display =
                    'none';


                const spinner =
                    document.createElement('span');

                spinner.className =
                    'button-spinner';

                spinner.id =
                    'loginSpinner';

                loginButton.appendChild(
                    spinner
                );

            }
        );

    </script>

</body>
</html>