<!DOCTYPE html>
<html lang="en">
<head>
    @include('components.brand-meta')
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <meta
        name="csrf-token"
        content="{{ csrf_token() }}"
    >

    <title>Agent Access | BHK DataSelling</title>

    <link
        rel="icon"
        type="image/jpeg"
        href="{{ asset('images/sslogo.jpeg') }}"
    >

    {{-- Google Font --}}
    <link
        rel="preconnect"
        href="https://fonts.googleapis.com"
    >

    <link
        rel="preconnect"
        href="https://fonts.gstatic.com"
        crossorigin
    >

    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"
        rel="stylesheet"
    >

    {{-- Lucide Icons --}}
    <script src="https://unpkg.com/lucide@latest"></script>


    <style>

        /* ============================================================
           RESET
        ============================================================ */

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }


        html {
            min-height: 100%;
        }


        body {
            min-height: 100vh;
            font-family: "Inter", sans-serif;
            overflow-x: hidden;
            color: #ffffff;
            background: #07113f;
        }


        button,
        input {
            font-family: inherit;
        }


        button {
            cursor: pointer;
        }


        a {
            text-decoration: none;
        }


        /* ============================================================
           BACKGROUND
        ============================================================ */

        .auth-page {
            position: relative;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 35px 20px;
            overflow: hidden;

            background:
                radial-gradient(
                    circle at 15% 20%,
                    rgba(57, 123, 255, 0.65),
                    transparent 28%
                ),
                radial-gradient(
                    circle at 85% 20%,
                    rgba(139, 52, 255, 0.55),
                    transparent 28%
                ),
                radial-gradient(
                    circle at 50% 100%,
                    rgba(0, 174, 255, 0.35),
                    transparent 35%
                ),
                linear-gradient(
                    135deg,
                    #061044 0%,
                    #112b91 48%,
                    #39127c 100%
                );
        }


        /* ============================================================
           ANIMATED BACKGROUND SHAPES
        ============================================================ */

        .background-shape {
            position: absolute;
            pointer-events: none;
            filter: blur(1px);
            opacity: 0.65;
        }


        .shape-one {
            width: 280px;
            height: 280px;
            top: -100px;
            left: -70px;

            background: linear-gradient(
                135deg,
                rgba(43, 131, 255, 0.9),
                rgba(115, 45, 255, 0.4)
            );

            border-radius: 80px;
            transform: rotate(35deg);

            animation: floatOne 8s ease-in-out infinite;
        }


        .shape-two {
            width: 230px;
            height: 230px;
            right: -70px;
            bottom: -70px;

            background: linear-gradient(
                135deg,
                rgba(21, 144, 255, 0.7),
                rgba(156, 45, 255, 0.65)
            );

            border-radius: 70px;
            transform: rotate(35deg);

            animation: floatTwo 10s ease-in-out infinite;
        }


        .shape-three {
            width: 90px;
            height: 90px;
            right: 5%;
            top: 12%;

            background: linear-gradient(
                135deg,
                rgba(255,255,255,.22),
                rgba(78,123,255,.08)
            );

            border-radius: 25px;
            transform: rotate(45deg);

            animation: rotateShape 14s linear infinite;
        }


        .shape-four {
            width: 70px;
            height: 70px;
            left: 8%;
            bottom: 15%;

            background: linear-gradient(
                135deg,
                rgba(168,82,255,.5),
                rgba(34,123,255,.25)
            );

            border-radius: 20px;
            transform: rotate(35deg);

            animation: floatTwo 7s ease-in-out infinite;
        }


        @keyframes floatOne {

            0%,
            100% {
                transform: translateY(0) rotate(35deg);
            }

            50% {
                transform: translateY(25px) rotate(43deg);
            }
        }


        @keyframes floatTwo {

            0%,
            100% {
                transform: translateY(0) rotate(35deg);
            }

            50% {
                transform: translateY(-25px) rotate(27deg);
            }
        }


        @keyframes rotateShape {

            from {
                transform: rotate(0deg);
            }

            to {
                transform: rotate(360deg);
            }
        }


        /* ============================================================
           AUTH WRAPPER
        ============================================================ */

        .auth-wrapper {
            position: relative;
            z-index: 5;

            width: min(1080px, 100%);

            min-height: 650px;

            display: grid;
            grid-template-columns: 1fr 1fr;

            border: 1px solid rgba(255,255,255,.25);

            border-radius: 30px;

            overflow: hidden;

            background: rgba(255,255,255,.10);

            backdrop-filter: blur(25px);
            -webkit-backdrop-filter: blur(25px);

            box-shadow:
                0 30px 80px rgba(0,0,0,.35),
                inset 0 1px 0 rgba(255,255,255,.2);

            transition:
                grid-template-columns .75s cubic-bezier(.77,0,.18,1);
        }


        /* ============================================================
           BRAND
        ============================================================ */

        .brand {
            position: absolute;
            top: 28px;
            left: 30px;

            z-index: 30;

            display: inline-flex;
            align-items: center;
            gap: 13px;

            color: white;
        }


        .brand-logo {
            width: 48px;
            height: 48px;

            object-fit: cover;

            border-radius: 14px;

            border: 2px solid rgba(255,255,255,.5);

            background: white;

            box-shadow:
                0 8px 25px rgba(0,0,0,.25);

            transition: transform .25s ease;
        }


        .brand:hover .brand-logo {
            transform: scale(1.06) rotate(-2deg);
        }


        .brand-text {
            display: flex;
            flex-direction: column;
            gap: 3px;
        }


        .brand-name {
            font-size: 16px;
            font-weight: 800;
            letter-spacing: -.02em;
        }


        .brand-subtitle {
            font-size: 9px;
            font-weight: 600;
            letter-spacing: .16em;
            text-transform: uppercase;
            color: rgba(255,255,255,.65);
        }


        /* ============================================================
           PANELS
        ============================================================ */

        .panel {
            position: relative;

            min-width: 0;

            padding: 100px 65px 45px;

            display: flex;
            flex-direction: column;
            justify-content: center;

            transition:
                transform .75s cubic-bezier(.77,0,.18,1),
                opacity .5s ease;
        }


        /* ============================================================
           FORM PANEL
        ============================================================ */

        .form-panel {
            background: rgba(6,18,70,.28);

            order: 1;
        }


        /* ============================================================
           VISUAL PANEL
        ============================================================ */

        .visual-panel {
            order: 2;

            display: flex;
            align-items: center;
            justify-content: center;

            text-align: center;

            background:
                radial-gradient(
                    circle at center,
                    rgba(76,133,255,.23),
                    transparent 55%
                );
        }


        /* ============================================================
           SIGN UP STATE
        ============================================================ */

        .auth-wrapper.signup-mode .form-panel {
            order: 2;
        }


        .auth-wrapper.signup-mode .visual-panel {
            order: 1;
        }


        /* ============================================================
           FORM CONTENT
        ============================================================ */

        .form-content {
            width: 100%;
            max-width: 420px;
            margin: 0 auto;
        }


        .eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 7px;

            width: fit-content;

            padding: 7px 12px;

            margin-bottom: 18px;

            border: 1px solid rgba(255,255,255,.16);

            border-radius: 999px;

            background: rgba(255,255,255,.08);

            color: #bcd3ff;

            font-size: 10px;
            font-weight: 700;
            letter-spacing: .13em;
            text-transform: uppercase;
        }


        .status-dot {
            width: 7px;
            height: 7px;

            border-radius: 50%;

            background: #34d399;

            box-shadow:
                0 0 12px rgba(52,211,153,.8);

            animation: pulseDot 2s infinite;
        }


        @keyframes pulseDot {

            0%,
            100% {
                opacity: 1;
            }

            50% {
                opacity: .45;
            }
        }


        .form-title {
            font-size: clamp(30px, 4vw, 42px);

            line-height: 1.05;

            font-weight: 800;

            letter-spacing: -.045em;

            margin-bottom: 10px;
        }


        .form-description {
            color: rgba(255,255,255,.65);

            font-size: 13px;

            line-height: 1.7;

            margin-bottom: 28px;
        }


        /* ============================================================
           ALERTS
        ============================================================ */

        .alert {
            display: flex;
            align-items: flex-start;
            gap: 10px;

            padding: 12px 14px;

            margin-bottom: 18px;

            border-radius: 13px;

            font-size: 12px;
            line-height: 1.5;
        }


        .alert-error {
            color: #ffd5dc;

            background: rgba(239,68,68,.13);

            border: 1px solid rgba(248,113,113,.2);
        }


        .alert-success {
            color: #c8ffe6;

            background: rgba(16,185,129,.12);

            border: 1px solid rgba(52,211,153,.2);
        }


        /* ============================================================
           INPUT GROUP
        ============================================================ */

        .input-group {
            margin-bottom: 15px;
        }


        .input-label {
            display: block;

            margin-bottom: 7px;

            color: rgba(255,255,255,.8);

            font-size: 11px;

            font-weight: 600;
        }


        .input-wrapper {
            position: relative;
        }


        .input-icon {
            position: absolute;

            left: 15px;
            top: 50%;

            width: 17px;
            height: 17px;

            transform: translateY(-50%);

            color: rgba(255,255,255,.42);

            pointer-events: none;
        }


        .auth-input {
            width: 100%;

            height: 49px;

            padding: 0 44px;

            border: 1px solid rgba(255,255,255,.13);

            border-radius: 13px;

            outline: none;

            color: white;

            background: rgba(255,255,255,.09);

            font-size: 13px;

            transition:
                border-color .2s ease,
                background .2s ease,
                box-shadow .2s ease;
        }


        .auth-input::placeholder {
            color: rgba(255,255,255,.38);
        }


        .auth-input:focus {
            border-color: rgba(113,164,255,.8);

            background: rgba(255,255,255,.13);

            box-shadow:
                0 0 0 4px rgba(66,133,255,.12);
        }


        .password-toggle {
            position: absolute;

            right: 13px;
            top: 50%;

            transform: translateY(-50%);

            border: 0;

            background: transparent;

            color: rgba(255,255,255,.5);

            display: flex;

            align-items: center;
            justify-content: center;

            padding: 5px;
        }


        .password-toggle:hover {
            color: white;
        }


        .auth-input.has-error {
            border-color: rgba(248,113,113,.85);
        }


        .auth-input.is-valid {
            border-color: rgba(52,211,153,.65);
        }


        .field-error {
            display: block;

            margin-top: 6px;

            color: #fda4af;

            font-size: 10px;
        }


        /* ============================================================
           TWO COLUMN INPUTS
        ============================================================ */

        .input-row {
            display: grid;

            grid-template-columns: 1fr 1fr;

            gap: 12px;
        }


        /* ============================================================
           PASSWORD REQUIREMENTS
        ============================================================ */

        .password-rules {
            margin-top: 8px;

            padding: 10px 12px;

            border-radius: 11px;

            background: rgba(255,255,255,.055);

            border: 1px solid rgba(255,255,255,.08);
        }


        .password-rules-title {
            margin-bottom: 7px;

            color: rgba(255,255,255,.58);

            font-size: 9px;

            font-weight: 700;

            text-transform: uppercase;

            letter-spacing: .1em;
        }


        .password-rule-list {
            display: grid;

            grid-template-columns: 1fr 1fr;

            gap: 5px;
        }


        .password-rule {
            display: flex;

            align-items: center;

            gap: 5px;

            color: rgba(255,255,255,.42);

            font-size: 9px;

            transition: color .2s ease;
        }


        .password-rule svg {
            width: 12px;
            height: 12px;
        }


        .password-rule.valid {
            color: #6ee7b7;
        }


        /* ============================================================
           OTP
        ============================================================ */

        .otp-row {
            display: flex;

            gap: 8px;
        }


        .otp-row .auth-input {
            letter-spacing: .22em;
            text-align: center;
        }


        .otp-button {
            flex: 0 0 115px;

            border: 1px solid rgba(255,255,255,.14);

            border-radius: 13px;

            color: #dbeafe;

            background: rgba(255,255,255,.08);

            font-size: 10px;

            font-weight: 700;

            transition: .2s ease;
        }


        .otp-button:hover:not(:disabled) {
            background: rgba(255,255,255,.15);
        }


        .otp-button:disabled {
            cursor: not-allowed;
            opacity: .5;
        }


        .otp-note {
            margin-top: 6px;

            color: rgba(255,255,255,.38);

            font-size: 9px;
        }


        /* ============================================================
           FORM OPTIONS
        ============================================================ */

        .form-options {
            display: flex;

            align-items: center;

            justify-content: space-between;

            gap: 10px;

            margin: 8px 0 18px;

            font-size: 10px;
        }


        .remember {
            display: inline-flex;

            align-items: center;

            gap: 7px;

            color: rgba(255,255,255,.55);
        }


        .remember input {
            accent-color: #4d8dff;
        }


        .forgot-link {
            color: #a9c8ff;

            font-weight: 600;
        }


        .forgot-link:hover {
            color: white;
        }


        /* ============================================================
           PRIMARY BUTTON
        ============================================================ */

        .primary-button {
            position: relative;

            width: 100%;

            height: 50px;

            border: 0;

            border-radius: 13px;

            color: white;

            background:
                linear-gradient(
                    135deg,
                    #2563eb,
                    #4f46e5,
                    #7c3aed
                );

            box-shadow:
                0 10px 25px rgba(37,99,235,.25);

            font-size: 12px;

            font-weight: 700;

            overflow: hidden;

            transition:
                transform .2s ease,
                box-shadow .2s ease;
        }


        .primary-button:hover {
            transform: translateY(-1px);

            box-shadow:
                0 14px 30px rgba(37,99,235,.35);
        }


        .primary-button:disabled {
            cursor: not-allowed;
            opacity: .65;
            transform: none;
        }


        .button-content {
            display: inline-flex;

            align-items: center;

            justify-content: center;

            gap: 8px;
        }


        .spinner {
            width: 15px;
            height: 15px;

            border: 2px solid rgba(255,255,255,.35);

            border-top-color: white;

            border-radius: 50%;

            animation: spin .7s linear infinite;
        }


        @keyframes spin {

            to {
                transform: rotate(360deg);
            }
        }


        /* ============================================================
           DIVIDER
        ============================================================ */

        .divider {
            display: flex;

            align-items: center;

            gap: 12px;

            margin: 21px 0;
        }


        .divider::before,
        .divider::after {
            content: "";

            flex: 1;

            height: 1px;

            background: rgba(255,255,255,.1);
        }


        .divider span {
            color: rgba(255,255,255,.38);

            font-size: 9px;

            font-weight: 600;

            text-transform: uppercase;

            letter-spacing: .1em;
        }


        /* ============================================================
           GOOGLE
        ============================================================ */

        .google-button {
            width: 100%;

            height: 47px;

            display: flex;

            align-items: center;

            justify-content: center;

            gap: 9px;

            border: 1px solid rgba(255,255,255,.13);

            border-radius: 13px;

            color: white;

            background: rgba(255,255,255,.07);

            font-size: 11px;

            font-weight: 600;

            transition: .2s ease;
        }


        .google-button:hover {
            background: rgba(255,255,255,.12);

            border-color: rgba(255,255,255,.23);
        }


        .google-icon {
            width: 18px;
            height: 18px;
        }


        /* ============================================================
           SWITCH
        ============================================================ */

        .switch-text {
            margin-top: 22px;

            text-align: center;

            color: rgba(255,255,255,.5);

            font-size: 10px;
        }


        .switch-button {
            border: 0;

            padding: 0;

            margin-left: 4px;

            color: #a9c8ff;

            background: transparent;

            font-weight: 700;
        }


        .switch-button:hover {
            color: white;
        }


        /* ============================================================
           VISUAL CONTENT
        ============================================================ */

        .visual-content {
            width: 100%;
            max-width: 390px;

            display: flex;

            flex-direction: column;

            align-items: center;

            justify-content: center;
        }


        .visual-orb {
            position: relative;

            width: 250px;
            height: 250px;

            display: flex;

            align-items: center;
            justify-content: center;

            margin-bottom: 25px;

            border-radius: 70px;

            background:
                linear-gradient(
                    145deg,
                    rgba(255,255,255,.20),
                    rgba(255,255,255,.06)
                );

            border: 1px solid rgba(255,255,255,.18);

            box-shadow:
                inset 0 1px 0 rgba(255,255,255,.2),
                0 25px 50px rgba(0,0,0,.18);

            transform: rotate(-3deg);

            animation: visualFloat 5s ease-in-out infinite;
        }


        @keyframes visualFloat {

            0%,
            100% {
                transform: translateY(0) rotate(-3deg);
            }

            50% {
                transform: translateY(-10px) rotate(2deg);
            }
        }


        .visual-orb-inner {
            width: 175px;
            height: 175px;

            display: flex;

            align-items: center;
            justify-content: center;

            border-radius: 50%;

            background:
                radial-gradient(
                    circle at 35% 30%,
                    rgba(255,255,255,.5),
                    rgba(66,125,255,.28) 35%,
                    rgba(62,35,155,.35)
                );

            box-shadow:
                0 15px 40px rgba(30,64,175,.35);

            transform: rotate(3deg);
        }


        .visual-logo {
            width: 90px;
            height: 90px;

            object-fit: cover;

            border-radius: 25px;

            border: 3px solid rgba(255,255,255,.65);

            background: white;

            box-shadow:
                0 15px 35px rgba(0,0,0,.3);
        }


        .floating-icon {
            position: absolute;

            width: 42px;
            height: 42px;

            display: flex;

            align-items: center;
            justify-content: center;

            border-radius: 13px;

            color: white;

            background: rgba(255,255,255,.12);

            border: 1px solid rgba(255,255,255,.2);

            backdrop-filter: blur(10px);

            box-shadow: 0 10px 25px rgba(0,0,0,.15);

            transform: rotate(3deg);
        }


        .floating-icon.one {
            top: 25px;
            right: 25px;

            animation: iconFloat 4s ease-in-out infinite;
        }


        .floating-icon.two {
            bottom: 30px;
            left: 20px;

            animation: iconFloat 5s ease-in-out infinite reverse;
        }


        @keyframes iconFloat {

            0%,
            100% {
                transform: translateY(0) rotate(3deg);
            }

            50% {
                transform: translateY(-8px) rotate(-3deg);
            }
        }


        .visual-title {
            font-size: 25px;

            line-height: 1.2;

            font-weight: 800;

            letter-spacing: -.035em;

            margin-bottom: 10px;
        }


        .visual-description {
            max-width: 330px;

            color: rgba(255,255,255,.62);

            font-size: 11px;

            line-height: 1.8;
        }


        .feature-list {
            display: flex;

            align-items: center;

            justify-content: center;

            flex-wrap: wrap;

            gap: 8px;

            margin-top: 20px;
        }


        .feature {
            display: inline-flex;

            align-items: center;

            gap: 5px;

            padding: 7px 10px;

            border-radius: 999px;

            color: rgba(255,255,255,.7);

            background: rgba(255,255,255,.06);

            border: 1px solid rgba(255,255,255,.09);

            font-size: 9px;

            font-weight: 600;
        }


        .feature svg {
            width: 12px;
            height: 12px;

            color: #93c5fd;
        }


        /* ============================================================
           MOBILE
        ============================================================ */

        @media (max-width: 850px) {

            .auth-page {
                padding: 20px 14px;
            }


            .auth-wrapper {
                display: flex;

                flex-direction: column;

                min-height: auto;

                max-width: 570px;

                border-radius: 25px;
            }


            .brand {
                position: relative;

                top: auto;
                left: auto;

                padding: 22px 22px 0;
            }


            .panel {
                order: initial !important;

                padding: 35px 25px 30px;
            }


            .visual-panel {
                padding-top: 15px;

                padding-bottom: 40px;
            }


            .visual-orb {
                width: 190px;
                height: 190px;

                border-radius: 50px;
            }


            .visual-orb-inner {
                width: 130px;
                height: 130px;
            }


            .visual-logo {
                width: 68px;
                height: 68px;
            }


            .form-title {
                font-size: 31px;
            }
        }


        @media (max-width: 500px) {

            .auth-page {
                padding: 0;
            }


            .auth-wrapper {
                min-height: 100vh;

                border: 0;

                border-radius: 0;

                background: rgba(6,18,70,.2);
            }


            .brand {
                padding: 20px;
            }


            .panel {
                padding: 30px 20px;
            }


            .input-row {
                grid-template-columns: 1fr;
            }


            .password-rule-list {
                grid-template-columns: 1fr;
            }


            .visual-panel {
                display: none;
            }
        }


        /* ============================================================
           ACCESSIBILITY
        ============================================================ */

        @media (prefers-reduced-motion: reduce) {

            *,
            *::before,
            *::after {
                animation-duration: .01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: .01ms !important;
            }
        }

    </style>
</head>


<body>


<div class="auth-page">

    {{-- Animated background --}}
    <div class="background-shape shape-one"></div>
    <div class="background-shape shape-two"></div>
    <div class="background-shape shape-three"></div>
    <div class="background-shape shape-four"></div>


    <div
        class="auth-wrapper"
        id="authWrapper"
    >


        {{-- ========================================================
             BRAND
        ========================================================= --}}

        <a
            href="{{ url('/') }}"
            class="brand"
        >

            <img
                src="{{ asset('images/sslogo.jpeg') }}"
                alt="BHK DataSelling"
                class="brand-logo"
            >

            <span class="brand-text">

                <span class="brand-name">
                    BHK DataSelling
                </span>

                <span class="brand-subtitle">
                    Agent Services
                </span>

            </span>

        </a>


        {{-- ========================================================
             FORM PANEL
        ========================================================= --}}

        <section class="panel form-panel">


            <div class="form-content">


                {{-- ==================================================
                     LOGIN FORM
                ================================================== --}}

                <div id="loginContent">

                    <div class="eyebrow">

                        <span class="status-dot"></span>

                        Agent Portal

                    </div>


                    <h1 class="form-title">
                        Agent Sign In
                    </h1>


                    <p class="form-description">
                        Access your BHK DataSelling agent account and manage
                        airtime, data, electricity, cable TV and
                        other digital services.
                    </p>


                    @if ($errors->any())

                        <div class="alert alert-error">

                            <i
                                data-lucide="circle-alert"
                                width="16"
                                height="16"
                            ></i>

                            <div>

                                @foreach ($errors->all() as $error)

                                    <div>
                                        {{ $error }}
                                    </div>

                                @endforeach

                            </div>

                        </div>

                    @endif


                    @if (session('success'))

                        <div class="alert alert-success">

                            <i
                                data-lucide="circle-check"
                                width="16"
                                height="16"
                            ></i>

                            <span>
                                {{ session('success') }}
                            </span>

                        </div>

                    @endif


                    <form
                        method="POST"
                        action="{{ route('agent.login.store') }}"
                        class="auth-form"
                        data-loading-form
                    >

                        @csrf


                        {{-- Email --}}
                        <div class="input-group">

                            <label
                                for="login_email"
                                class="input-label"
                            >
                                Email address
                            </label>

                            <div class="input-wrapper">

                                <i
                                    data-lucide="mail"
                                    class="input-icon"
                                ></i>

                                <input
                                    type="email"
                                    id="login_email"
                                    name="email"
                                    class="auth-input"
                                    value="{{ old('email') }}"
                                    placeholder="agent@example.com"
                                    autocomplete="email"
                                    required
                                >

                            </div>

                        </div>


                        {{-- Password --}}
                        <div class="input-group">

                            <label
                                for="login_password"
                                class="input-label"
                            >
                                Password
                            </label>

                            <div class="input-wrapper">

                                <i
                                    data-lucide="lock-keyhole"
                                    class="input-icon"
                                ></i>

                                <input
                                    type="password"
                                    id="login_password"
                                    name="password"
                                    class="auth-input"
                                    placeholder="Enter your password"
                                    autocomplete="current-password"
                                    required
                                >

                                <button
                                    type="button"
                                    class="password-toggle"
                                    data-password-toggle="login_password"
                                    aria-label="Show password"
                                >

                                    <i
                                        data-lucide="eye"
                                    ></i>

                                </button>

                            </div>

                        </div>


                        <div class="form-options">

                            <label class="remember">

                                <input
                                    type="checkbox"
                                    name="remember"
                                >

                                Remember me

                            </label>


                           <a href="{{ route('agent.password.request') }}" class="forgot-link">
    Forgot password?
</a>

                        </div>


                        <button
                            type="submit"
                            class="primary-button"
                        >

                            <span class="button-content">

                                <span data-button-text>
                                    Sign In
                                </span>

                                <i data-lucide="arrow-right"></i>

                            </span>

                        </button>

                    </form>


                    <div class="divider">
                        <span>or continue with</span>
                    </div>


                    {{-- Google --}}
                    <a
                        href="{{ route('google.redirect', ['portal' => 'agent']) }}"
                        class="google-button"
                    >

                        <svg
                            class="google-icon"
                            viewBox="0 0 24 24"
                            aria-hidden="true"
                        >

                            <path
                                fill="#4285F4"
                                d="M21.35 12.27c0-.79-.07-1.55-.23-2.27H12v4.3h5.24a4.48 4.48 0 0 1-1.95 2.94v2.45h3.15c1.85-1.7 2.91-4.2 2.91-7.42Z"
                            />

                            <path
                                fill="#34A853"
                                d="M12 21.99c2.65 0 4.87-.88 6.49-2.4l-3.15-2.45c-.88.59-2 .94-3.34.94-2.56 0-4.73-1.73-5.51-4.06H3.23v2.53A9.8 9.8 0 0 0 12 21.99Z"
                            />

                            <path
                                fill="#FBBC05"
                                d="M6.49 14.02A5.9 5.9 0 0 1 6.18 12c0-.7.12-1.38.31-2.02V7.45H3.23A9.96 9.96 0 0 0 2 12c0 1.6.38 3.12 1.23 4.55l3.26-2.53Z"
                            />

                            <path
                                fill="#EA4335"
                                d="M12 5.92c1.45 0 2.75.5 3.77 1.49l2.82-2.82C16.86 2.93 14.64 2.01 12 2.01a9.8 9.8 0 0 0-8.77 5.44l3.26 2.53C7.27 7.65 9.44 5.92 12 5.92Z"
                            />

                        </svg>

                        Continue with Google

                    </a>


                    <div class="switch-text">

                        Don't have an agent account?

                        <button
                            type="button"
                            class="switch-button"
                            id="showRegister"
                        >
                            Create Agent Account
                        </button>

                    </div>

                </div>


                {{-- ==================================================
                     REGISTER FORM
                ================================================== --}}

                <div
                    id="registerContent"
                    style="display:none;"
                >

                    <div class="eyebrow">

                        <span class="status-dot"></span>

                        Become an Agent

                    </div>


                    <h1 class="form-title">
                        Agent Sign Up
                    </h1>


                    <p class="form-description">
                        Create your agent account and access
                        BHK DataSelling's digital service platform.
                    </p>


                    <form
                        method="POST"
                        action="{{ route('agent.register.store') }}"
                        class="auth-form"
                        id="registerForm"
                        data-loading-form
                    >

                        @csrf


                        {{-- Name --}}
                        <div class="input-group">

                            <label
                                for="register_name"
                                class="input-label"
                            >
                                Full name
                            </label>

                            <div class="input-wrapper">

                                <i
                                    data-lucide="user-round"
                                    class="input-icon"
                                ></i>

                                <input
                                    type="text"
                                    id="register_name"
                                    name="name"
                                    class="auth-input"
                                    value="{{ old('name') }}"
                                    placeholder="Enter your full name"
                                    autocomplete="name"
                                    required
                                >

                            </div>

                        </div>


                        {{-- Phone + Email --}}
                        <div class="input-row">

                            <div class="input-group">

                                <label
                                    for="register_phone"
                                    class="input-label"
                                >
                                    Phone number
                                </label>

                                <div class="input-wrapper">

                                    <i
                                        data-lucide="phone"
                                        class="input-icon"
                                    ></i>

                                    <input
                                        type="tel"
                                        id="register_phone"
                                        name="phone"
                                        class="auth-input"
                                        value="{{ old('phone') }}"
                                        placeholder="08012345678"
                                        autocomplete="tel"
                                        inputmode="numeric"
                                        required
                                    >

                                </div>

                            </div>


                            <div class="input-group">

                                <label
                                    for="register_email"
                                    class="input-label"
                                >
                                    Email address
                                </label>

                                <div class="input-wrapper">

                                    <i
                                        data-lucide="mail"
                                        class="input-icon"
                                    ></i>

                                    <input
                                        type="email"
                                        id="register_email"
                                        name="email"
                                        class="auth-input"
                                        value="{{ old('email') }}"
                                        placeholder="agent@example.com"
                                        autocomplete="email"
                                        required
                                    >

                                </div>

                            </div>

                        </div>


                  

                        {{-- Password --}}
                        <div class="input-group">

                            <label
                                for="register_password"
                                class="input-label"
                            >
                                Password
                            </label>

                            <div class="input-wrapper">

                                <i
                                    data-lucide="lock-keyhole"
                                    class="input-icon"
                                ></i>

                                <input
                                    type="password"
                                    id="register_password"
                                    name="password"
                                    class="auth-input"
                                    placeholder="Create a strong password"
                                    autocomplete="new-password"
                                    required
                                >

                                <button
                                    type="button"
                                    class="password-toggle"
                                    data-password-toggle="register_password"
                                    aria-label="Show password"
                                >

                                    <i data-lucide="eye"></i>

                                </button>

                            </div>


                            <div class="password-rules">

                                <div class="password-rules-title">
                                    Password requirements
                                </div>


                                <div class="password-rule-list">

                                    <div
                                        class="password-rule"
                                        data-rule="length"
                                    >

                                        <i data-lucide="circle"></i>

                                        8+ characters

                                    </div>


                                    <div
                                        class="password-rule"
                                        data-rule="letter"
                                    >

                                        <i data-lucide="circle"></i>

                                        One letter

                                    </div>


                                    <div
                                        class="password-rule"
                                        data-rule="number"
                                    >

                                        <i data-lucide="circle"></i>

                                        One number

                                    </div>


                                    <div
                                        class="password-rule"
                                        data-rule="special"
                                    >

                                        <i data-lucide="circle"></i>

                                        One special character

                                    </div>

                                </div>

                            </div>

                        </div>


                        {{-- Confirm Password --}}
                        <div class="input-group">

                            <label
                                for="register_password_confirmation"
                                class="input-label"
                            >
                                Confirm password
                            </label>

                            <div class="input-wrapper">

                                <i
                                    data-lucide="lock"
                                    class="input-icon"
                                ></i>

                                <input
                                    type="password"
                                    id="register_password_confirmation"
                                    name="password_confirmation"
                                    class="auth-input"
                                    placeholder="Repeat your password"
                                    autocomplete="new-password"
                                    required
                                >

                                <button
                                    type="button"
                                    class="password-toggle"
                                    data-password-toggle="register_password_confirmation"
                                    aria-label="Show password"
                                >

                                    <i data-lucide="eye"></i>

                                </button>

                            </div>


                            <span
                                id="passwordMatchMessage"
                                class="field-error"
                                style="display:none;"
                            ></span>

                        </div>


                        {{-- Terms --}}
                        <div class="form-options">

                            <label class="remember">

                                <input
                                    type="checkbox"
                                    name="terms"
                                    required
                                >

                                <span>
                                    I agree to the agent terms.
                                </span>

                            </label>

                        </div>


                        <button
                            type="submit"
                            class="primary-button"
                            id="registerButton"
                            disabled
                        >

                            <span class="button-content">

                                <span data-button-text>
                                    Create Agent Account
                                </span>

                                <i data-lucide="user-plus"></i>

                            </span>

                        </button>

                    </form>


                    <div class="divider">
                        <span>or continue with</span>
                    </div>


                    <a
                        href="{{ route('google.redirect', ['portal' => 'agent']) }}"
                        class="google-button"
                    >

                        <svg
                            class="google-icon"
                            viewBox="0 0 24 24"
                            aria-hidden="true"
                        >

                            <path
                                fill="#4285F4"
                                d="M21.35 12.27c0-.79-.07-1.55-.23-2.27H12v4.3h5.24a4.48 4.48 0 0 1-1.95 2.94v2.45h3.15c1.85-1.7 2.91-4.2 2.91-7.42Z"
                            />

                            <path
                                fill="#34A853"
                                d="M12 21.99c2.65 0 4.87-.88 6.49-2.4l-3.15-2.45c-.88.59-2 .94-3.34.94-2.56 0-4.73-1.73-5.51-4.06H3.23v2.53A9.8 9.8 0 0 0 12 21.99Z"
                            />

                            <path
                                fill="#FBBC05"
                                d="M6.49 14.02A5.9 5.9 0 0 1 6.18 12c0-.7.12-1.38.31-2.02V7.45H3.23A9.96 9.96 0 0 0 2 12c0 1.6.38 3.12 1.23 4.55l3.26-2.53Z"
                            />

                            <path
                                fill="#EA4335"
                                d="M12 5.92c1.45 0 2.75.5 3.77 1.49l2.82-2.82C16.86 2.93 14.64 2.01 12 2.01a9.8 9.8 0 0 0-8.77 5.44l3.26 2.53C7.27 7.65 9.44 5.92 12 5.92Z"
                            />

                        </svg>

                        Continue with Google

                    </a>


                    <div class="switch-text">

                        Already have an agent account?

                        <button
                            type="button"
                            class="switch-button"
                            id="showLogin"
                        >
                            Sign In

                        </button>

                    </div>

                </div>

            </div>

        </section>


        {{-- ========================================================
             VISUAL PANEL
        ========================================================= --}}

        <section class="panel visual-panel">


            <div class="visual-content">


                <div class="visual-orb">

                    <div class="visual-orb-inner">

                        <img
                            src="{{ asset('images/sslogo.jpeg') }}"
                            alt="BHK DataSelling"
                            class="visual-logo"
                        >

                    </div>


                    <div class="floating-icon one">

                        <i
                            data-lucide="smartphone"
                            width="20"
                            height="20"
                        ></i>

                    </div>


                    <div class="floating-icon two">

                        <i
                            data-lucide="wallet-cards"
                            width="20"
                            height="20"
                        ></i>

                    </div>

                </div>


                <h2 class="visual-title">
                    Power your business<br>
                    with BHK DataSelling
                </h2>


                <p class="visual-description">
                    Your dedicated agent platform for selling
                    airtime, data, cable TV, electricity,
                    ePINs and other digital services.
                </p>


                <div class="feature-list">

                    <span class="feature">

                        <i data-lucide="zap"></i>

                        Fast Transactions

                    </span>


                    <span class="feature">

                        <i data-lucide="wallet"></i>

                        Agent Wallet

                    </span>


                    <span class="feature">

                        <i data-lucide="shield-check"></i>

                        Secure Access

                    </span>

                </div>

            </div>

        </section>

    </div>

</div>


<script>

    /* ================================================================
       LUCIDE
    ================================================================= */

    lucide.createIcons();


    /* ================================================================
       ELEMENTS
    ================================================================= */

    const authWrapper = document.getElementById('authWrapper');

    const loginContent = document.getElementById('loginContent');

    const registerContent = document.getElementById('registerContent');

    const showRegister = document.getElementById('showRegister');

    const showLogin = document.getElementById('showLogin');


    /* ================================================================
       SWITCH LOGIN / REGISTER
    ================================================================= */

    function showRegisterPanel() {

        authWrapper.classList.add('signup-mode');

        loginContent.style.display = 'none';

        registerContent.style.display = 'block';

        window.scrollTo({
            top: 0,
            behavior: 'smooth'
        });

        setTimeout(() => {
            lucide.createIcons();
        }, 50);
    }


    function showLoginPanel() {

        authWrapper.classList.remove('signup-mode');

        registerContent.style.display = 'none';

        loginContent.style.display = 'block';

        window.scrollTo({
            top: 0,
            behavior: 'smooth'
        });

        setTimeout(() => {
            lucide.createIcons();
        }, 50);
    }


    showRegister?.addEventListener(
        'click',
        showRegisterPanel
    );


    showLogin?.addEventListener(
        'click',
        showLoginPanel
    );


    /* ================================================================
       PASSWORD SHOW / HIDE
    ================================================================= */

    document
        .querySelectorAll('[data-password-toggle]')
        .forEach(button => {

            button.addEventListener('click', () => {

                const inputId =
                    button.getAttribute(
                        'data-password-toggle'
                    );

                const input =
                    document.getElementById(inputId);

                if (!input) {
                    return;
                }

                const isPassword =
                    input.type === 'password';

                input.type =
                    isPassword
                        ? 'text'
                        : 'password';

                button.setAttribute(
                    'aria-label',
                    isPassword
                        ? 'Hide password'
                        : 'Show password'
                );

                button.innerHTML = isPassword
                    ? '<i data-lucide="eye-off"></i>'
                    : '<i data-lucide="eye"></i>';

                lucide.createIcons();
            });

        });


    /* ================================================================
       PASSWORD VALIDATION
    ================================================================= */

    const passwordInput =
        document.getElementById(
            'register_password'
        );

    const confirmPasswordInput =
        document.getElementById(
            'register_password_confirmation'
        );

    const registerButton =
        document.getElementById(
            'registerButton'
        );

    const passwordMatchMessage =
        document.getElementById(
            'passwordMatchMessage'
        );


    function checkPasswordRules() {

        if (!passwordInput) {
            return false;
        }

        const password =
            passwordInput.value;


        const rules = {

            length:
                password.length >= 8,

            letter:
                /[A-Za-z]/.test(password),

            number:
                /[0-9]/.test(password),

            special:
                /[^A-Za-z0-9]/.test(password)

        };


        Object.keys(rules).forEach(rule => {

            const element =
                document.querySelector(
                    `[data-rule="${rule}"]`
                );

            if (!element) {
                return;
            }


            const icon =
                element.querySelector('svg');


            if (rules[rule]) {

                element.classList.add('valid');

                if (icon) {

                    icon.outerHTML =
                        '<i data-lucide="circle-check"></i>';

                }

            } else {

                element.classList.remove('valid');

                if (icon) {

                    icon.outerHTML =
                        '<i data-lucide="circle"></i>';

                }

            }

        });


        lucide.createIcons();

        return Object.values(rules)
            .every(Boolean);
    }


    function checkPasswordMatch() {

        if (
            !passwordInput ||
            !confirmPasswordInput
        ) {
            return false;
        }


        const password =
            passwordInput.value;

        const confirmation =
            confirmPasswordInput.value;


        if (!confirmation) {

            passwordMatchMessage.style.display =
                'none';

            confirmPasswordInput.classList.remove(
                'has-error',
                'is-valid'
            );

            return false;
        }


        if (password !== confirmation) {

            passwordMatchMessage.textContent =
                'Passwords do not match.';

            passwordMatchMessage.style.display =
                'block';

            confirmPasswordInput.classList.add(
                'has-error'
            );

            confirmPasswordInput.classList.remove(
                'is-valid'
            );

            return false;
        }


        passwordMatchMessage.textContent =
            'Passwords match.';

        passwordMatchMessage.style.color =
            '#6ee7b7';

        passwordMatchMessage.style.display =
            'block';

        confirmPasswordInput.classList.remove(
            'has-error'
        );

        confirmPasswordInput.classList.add(
            'is-valid'
        );

        return true;
    }


    function validateRegistration() {

        const passwordValid =
            checkPasswordRules();

        const passwordMatch =
            checkPasswordMatch();

        if (
            registerButton &&
            passwordValid &&
            passwordMatch
        ) {

            registerButton.disabled = false;

        } else if (registerButton) {

            registerButton.disabled = true;

        }

    }


    passwordInput?.addEventListener(
        'input',
        validateRegistration
    );


    confirmPasswordInput?.addEventListener(
        'input',
        validateRegistration
    );


    /* ================================================================
       OTP
    ================================================================= */

    const sendOtpButton =
        document.getElementById(
            'sendOtpButton'
        );

    const phoneInput =
        document.getElementById(
            'register_phone'
        );


    let otpTimer = null;


    sendOtpButton?.addEventListener(
        'click',
        function () {

            const phone =
                phoneInput?.value.trim();


            if (!phone) {

                phoneInput?.focus();

                phoneInput?.classList.add(
                    'has-error'
                );

                return;
            }


            phoneInput.classList.remove(
                'has-error'
            );


            /*
             * IMPORTANT:
             *
             * This currently provides the frontend
             * countdown behavior.
             *
             * The actual SMS OTP endpoint will be
             * connected when we implement the OTP
             * service/provider.
             */


            let seconds = 60;

            sendOtpButton.disabled = true;

            sendOtpButton.textContent =
                `Resend in ${seconds}s`;


            clearInterval(otpTimer);


            otpTimer = setInterval(() => {

                seconds--;

                sendOtpButton.textContent =
                    `Resend in ${seconds}s`;


                if (seconds <= 0) {

                    clearInterval(otpTimer);

                    sendOtpButton.disabled =
                        false;

                    sendOtpButton.textContent =
                        'Send OTP';

                }

            }, 1000);

        }
    );


    /* ================================================================
       PHONE NUMBER
    ================================================================= */

    phoneInput?.addEventListener(
        'input',
        function () {

            this.value =
                this.value.replace(
                    /[^0-9+]/g,
                    ''
                );

        }
    );


    /* ================================================================
       FORM LOADING / SPINNER
    ================================================================= */

    document
        .querySelectorAll('[data-loading-form]')
        .forEach(form => {

            form.addEventListener(
                'submit',
                function (event) {

                    /*
                     * Registration validation happens
                     * before submitting.
                     */

                    if (
                        form.id === 'registerForm'
                    ) {

                        const passwordValid =
                            checkPasswordRules();

                        const passwordMatch =
                            checkPasswordMatch();


                        if (
                            !passwordValid ||
                            !passwordMatch
                        ) {

                            event.preventDefault();

                            return;
                        }

                    }


                    const button =
                        form.querySelector(
                            '.primary-button'
                        );


                    if (!button) {
                        return;
                    }


                    button.disabled = true;


                    const text =
                        button.querySelector(
                            '[data-button-text]'
                        );


                    if (text) {

                        text.textContent =
                            form.id === 'registerForm'
                                ? 'Creating account...'
                                : 'Signing in...';

                    }


                    const icon =
                        button.querySelector(
                            '[data-lucide]'
                        );


                    if (icon) {

                        icon.outerHTML =
                            '<span class="spinner"></span>';

                    }

                }
            );

        });


    /* ================================================================
       INITIALIZE
    ================================================================= */

    validateRegistration();

    lucide.createIcons();

</script>

</body>
</html>