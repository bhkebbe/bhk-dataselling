
<!DOCTYPE html>
<html lang="en">
<head>
    @include('components.brand-meta')
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password | BHK DataSelling Agent Portal</title>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 25px;
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #102c75, #342080, #6735c8);
            color: white;
        }

        .auth-card {
            width: 100%;
            max-width: 470px;
            padding: 42px;
            border: 1px solid rgba(255,255,255,.25);
            border-radius: 24px;
            background: rgba(255,255,255,.10);
            box-shadow: 0 25px 70px rgba(0,0,0,.25);
            backdrop-filter: blur(18px);
        }

        .logo {
            width: 75px;
            height: 75px;
            object-fit: contain;
            border-radius: 18px;
            margin-bottom: 25px;
        }

        h1 {
            font-size: 29px;
            margin-bottom: 12px;
        }

        .description {
            color: #d5ddff;
            font-size: 14px;
            line-height: 1.7;
            margin-bottom: 28px;
        }

        label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 9px;
        }

        input {
            width: 100%;
            padding: 16px;
            border: 1px solid transparent;
            border-radius: 12px;
            background: #eaf0ff;
            color: #172554;
            font-size: 14px;
            outline: none;
            margin-bottom: 18px;
        }

        input:focus {
            border-color: #a5b4fc;
        }

        button {
            width: 100%;
            padding: 16px;
            border: none;
            border-radius: 12px;
            color: white;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            background: linear-gradient(100deg, #2563eb, #7c3aed);
        }

        button:hover {
            opacity: .92;
        }

        .message {
            padding: 13px;
            border-radius: 10px;
            margin-bottom: 18px;
            font-size: 13px;
        }

        .success {
            background: rgba(34,197,94,.15);
            color: #bbf7d0;
        }

        .error {
            background: rgba(239,68,68,.15);
            color: #fecaca;
        }

        .back-link {
            display: block;
            margin-top: 25px;
            text-align: center;
            color: #dbeafe;
            font-size: 13px;
            text-decoration: none;
        }

        .back-link:hover {
            color: white;
        }

        @media(max-width: 480px) {
            .auth-card {
                padding: 28px 22px;
            }
        }
    </style>
</head>

<body>

<div class="auth-card">

    <img
        src="{{ asset('images/sslogo.jpeg') }}"
        alt="BHK DataSelling Logo"
        class="logo"
    >

    <h1>Forgot Password?</h1>

    <p class="description">
        Don't worry. Enter the email address associated with your
        BHK DataSelling agent account and we'll send you a password reset link.
    </p>

    @if (session('status'))
        <div class="message success">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="message error">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <form method="POST" action="{{ route('agent.password.email') }}">
        @csrf

        <label for="email">Agent email address</label>

        <input
            type="email"
            id="email"
            name="email"
            value="{{ old('email') }}"
            placeholder="Enter your registered email"
            required
            autofocus
        >

        <button type="submit">
            Send Password Reset Link
        </button>
    </form>

    <a href="{{ route('agent.register') }}" class="back-link">
        ← Back to Agent Sign In
    </a>

</div>

</body>
</html>
