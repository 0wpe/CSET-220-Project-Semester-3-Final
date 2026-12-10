@extends('layouts.app')

@section('title', 'Login | Tempo HR')

@section('content')

<style>
    * {
        box-sizing: border-box;
    }

    html,
    body {
        margin: 0;
        min-height: 100%;
    }

    /*
    |--------------------------------------------------------------------------
    | Login Automatic Theme
    |--------------------------------------------------------------------------
    | Login is public and must always follow the browser's preferred scheme.
    | It does not use an authenticated user's saved theme preference.
    */

    :root {
        --login-brand-bg: #176454;
        --login-brand-text: #FFFFFF;
        --login-brand-muted: #B9D9CB;
    }

    @media (prefers-color-scheme: dark) {
        :root {
            --color-primary: #35DDB4;
            --color-primary-dark: #20B994;
            --color-background: #071513;
            --color-surface: #102522;
            --color-surface-alt: #17332E;
            --color-text: #F0F7F4;
            --color-muted: #A5BBB3;
            --color-border: #28443D;
            --color-accent: #42E5BD;
            --color-shadow: rgba(0, 0, 0, 0.25);

            --login-brand-bg: #102522;
            --login-brand-text: #F0F7F4;
            --login-brand-muted: #A5BBB3;

            color-scheme: dark;
        }
    }

    @media (prefers-color-scheme: light) {
        :root {
            color-scheme: light;
        }
    }

    body {
        background: var(--color-background);
        font-family: 'Inter', sans-serif;
        color: var(--color-text);
    }

    .login-page {
        width: 100%;
        min-height: 100vh;
        min-height: 100svh;
        display: flex;
        flex-direction: column;
        padding: 18px 24px 35px;
        background: var(--color-background);
    }

    /* Mobile heading */

    .login-header {
        margin-bottom: 24px;
        text-align: center;
    }

    .brand-content {
        width: 100%;
    }

    .eyebrow {
        color: var(--color-primary);
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 1px;
        margin-bottom: 8px;
    }

    .page-title {
        color: var(--color-text);
        font-size: 28px;
        font-weight: 700;
        letter-spacing: -0.7px;
        line-height: 1.2;
        margin: 0 0 8px;
    }

    .page-subtitle {
        color: var(--color-muted);
        font-size: 13px;
        line-height: 1.6;
        margin: 0;
    }

    .welcome-decoration {
        display: none;
    }

    .welcome-footer {
        display: none;
    }

    /* Login area */

    .login-layout {
        width: 100%;
        display: flex;
        flex-direction: column;
        align-items: center;
    }

    .login-card {
        width: 100%;
        max-width: 440px;
        padding: 24px;
        background: var(--color-surface);
        border: 1px solid var(--color-border);
        border-radius: 18px;
        box-shadow: 0 8px 30px var(--color-shadow);
    }

    .card-title {
        color: var(--color-text);
        font-size: 18px;
        font-weight: 700;
        line-height: 1.35;
        margin: 0 0 6px;
        text-align: center;
    }

    .card-description {
        color: var(--color-muted);
        font-size: 12px;
        line-height: 1.5;
        margin: 0 0 25px;
        text-align: center;
    }

    /* Error alert */

    .error-alert {
        background: rgba(169, 68, 66, 0.09);
        border: 1px solid rgba(169, 68, 66, 0.25);
        color: #D97970;
        padding: 12px 14px;
        border-radius: 10px;
        font-size: 12px;
        margin-bottom: 20px;
        overflow-wrap: anywhere;
    }

    .error-alert ul {
        margin: 0;
        padding-left: 16px;
    }

    /* Form */

    .form-group {
        display: flex;
        flex-direction: column;
        gap: 8px;
        margin-bottom: 17px;
    }

    .form-label {
        color: var(--color-muted);
        font-size: 11px;
        font-weight: 600;
    }

    .form-input {
        width: 100%;
        min-width: 0;
        height: 49px;
        padding: 0 13px;
        background: var(--color-surface);
        border: 1px solid var(--color-border);
        border-radius: 10px;
        color: var(--color-text);
        font-family: inherit;
        font-size: 13px;
        outline: none;
        transition: border-color .2s, box-shadow .2s;
    }

    .form-input::placeholder {
        color: var(--color-muted);
        opacity: .75;
    }

    .form-input:focus {
        border-color: var(--color-primary);
        box-shadow: 0 0 0 3px var(--color-shadow);
    }

    .password-wrapper {
        position: relative;
        width: 100%;
    }

    .password-wrapper .form-input {
        padding-right: 65px;
    }

    .password-toggle {
        position: absolute;
        top: 50%;
        right: 13px;
        transform: translateY(-50%);
        background: none;
        border: none;
        color: var(--color-primary);
        font-family: inherit;
        font-size: 11px;
        font-weight: 700;
        cursor: pointer;
    }

    /* Remember me */

    .remember-row {
        display: flex;
        align-items: center;
        justify-content: flex-start;
        gap: 9px;
        margin: 22px 0 25px;
    }

    .remember-checkbox {
        width: 17px;
        height: 17px;
        accent-color: var(--color-primary);
        cursor: pointer;
    }

    .remember-label {
        color: var(--color-text);
        font-size: 12px;
        font-weight: 500;
        cursor: pointer;
    }

    /* Submit */

    .login-button {
        width: 100%;
        height: 49px;
        background: var(--color-primary);
        border: none;
        border-radius: 11px;
        color: var(--color-background);
        font-family: inherit;
        font-size: 14px;
        font-weight: 700;
        cursor: pointer;
        transition: background .2s, transform .2s;
    }

    .login-button:hover {
        background: var(--color-primary-dark);
        transform: translateY(-1px);
    }

    .login-footer {
        width: 100%;
        max-width: 440px;
        margin: 25px auto 0;
        color: var(--color-muted);
        font-size: 11px;
        line-height: 1.5;
        text-align: center;
    }

    /* Desktop split layout */

    @media (min-width: 900px) {

        html,
        body.login-layout {
            height: 100%;
            min-height: 0;
            overflow: hidden;
        }

        body.login-layout > main.login-page {
            width: 100%;
            height: 100vh;
            height: 100svh;
            min-height: 0;
            overflow: hidden;
        }

        .login-page {
            height: 100vh;
            height: 100svh;
            min-height: 0;
            padding: 0;
            display: grid;
            grid-template-rows: minmax(0, 1fr);
            grid-template-columns: minmax(0, 1.05fr) minmax(0, .95fr);
            background: var(--color-background);
        }

        /* Left welcome panel */

        .login-header {
            min-height: 0;
            height: 100%;
            margin: 0;
            padding: clamp(18px, 3vh, 42px) clamp(34px, 5vw, 88px);
            background: var(--login-brand-bg);
            color: var(--login-brand-text);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
            overflow: hidden;
            text-align: left;
        }

        .login-header::before {
            content: "";
            position: absolute;
            width: 540px;
            height: 540px;
            border: 1px solid rgba(255, 255, 255, .10);
            border-radius: 50%;
            right: -190px;
            bottom: -170px;
        }

        .login-header::after {
            content: "";
            position: absolute;
            width: 360px;
            height: 360px;
            border: 1px solid rgba(255, 255, 255, .10);
            border-radius: 50%;
            right: -100px;
            bottom: -80px;
        }

        .brand-content {
            position: relative;
            z-index: 1;
            margin: auto 0;
            max-width: 560px;
        }

        .login-header .eyebrow {
            color: var(--login-brand-muted);
            font-size: 12px;
            letter-spacing: 2px;
            margin-bottom: 24px;
        }

        .login-header .page-title {
            color: var(--login-brand-text);
            font-size: clamp(42px, 4.5vw, 66px);
            line-height: 1.12;
            letter-spacing: -2px;
            margin-bottom: 18px;
            text-align: left;
        }

        .login-header .page-subtitle {
            color: var(--login-brand-muted);
            font-size: clamp(15px, 1.2vw, 18px);
            line-height: 1.7;
            max-width: 420px;
            text-align: left;
        }

        .welcome-decoration {
            display: block;
            position: relative;
            z-index: 1;
            margin-top: clamp(16px, 3vh, 34px);
            max-width: 470px;
            padding: clamp(16px, 2vh, 25px);
            border: 1px solid rgba(255, 255, 255, .16);
            background: rgba(255, 255, 255, .08);
            border-radius: 16px;
            backdrop-filter: blur(8px);
            text-align: left;
        }

        .decoration-label {
            color: var(--login-brand-muted);
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 1.2px;
            margin-bottom: 10px;
        }

        .decoration-text {
            color: var(--login-brand-text);
            font-size: 15px;
            line-height: 1.6;
            font-weight: 500;
        }

        .welcome-footer {
            display: block;
            position: relative;
            z-index: 1;
            color: var(--login-brand-muted);
            font-size: 11px;
            margin-top: clamp(12px, 2vh, 24px);
        }

        /* Right login panel */

        .login-layout {
            min-height: 0;
            height: 100%;
            padding: clamp(12px, 2vh, 26px) clamp(28px, 4vw, 70px);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            background: var(--color-background);
        }

        .login-card {
            max-width: 480px;
            padding: clamp(20px, 2.2vh, 34px);
            border-radius: 20px;
            box-shadow: 0 12px 40px var(--color-shadow);
        }

        .card-title {
            font-size: 22px;
            text-align: left;
        }

        .card-description {
            font-size: 13px;
            margin-bottom: clamp(14px, 2.2vh, 25px);
            text-align: left;
        }

        .form-group {
            gap: 9px;
            margin-bottom: 21px;
        }

        .form-label {
            font-size: 12px;
        }

        .form-input {
            height: 54px;
            font-size: 14px;
            padding: 0 15px;
        }

        .password-wrapper .form-input {
            padding-right: 70px;
        }

        .password-toggle {
            font-size: 12px;
        }

        .remember-row {
            margin: clamp(14px, 2vh, 22px) 0 clamp(16px, 2.2vh, 24px);
        }

        .remember-label {
            font-size: 13px;
        }

        .login-button {
            height: 54px;
            font-size: 14px;
        }

        .login-footer {
            max-width: 480px;
            margin-top: clamp(12px, 2vh, 20px);
            text-align: left;
        }
    }

    @media (min-width: 900px) and (max-height: 760px) {
        .login-header .eyebrow { margin-bottom: 12px; }
        .login-header .page-title { font-size: clamp(36px, 4vw, 52px); margin-bottom: 10px; }
        .login-header .page-subtitle { font-size: 14px; }
        .welcome-decoration { margin-top: 12px; padding: 13px 15px; }
        .decoration-text { font-size: 13px; }
        .login-card { padding: 20px 24px; }
        .card-title { font-size: 19px; }
        .card-description { margin-bottom: 14px; }
        .form-group { margin-bottom: 12px; }
        .form-input { height: 45px; }
        .remember-row { margin: 13px 0 15px; }
        .login-button { height: 46px; }
        .login-footer { margin-top: 10px; }
        .welcome-footer { margin-top: 12px; }
    }

    /* Extra-wide desktop */

    @media (min-width: 1400px) {
        .login-page {
            grid-template-columns: 1.1fr .9fr;
        }

        .login-header {
            padding: clamp(28px, 4.2vh, 62px) clamp(45px, 6vw, 110px);
        }

        .login-layout {
            padding-left: 70px;
            padding-right: 70px;
        }
    }

    /* Smaller screens */

    @media (max-width: 480px) {
        .login-page {
            padding: 28px 20px 30px;
        }

        .login-header {
            margin-bottom: 22px;
        }

        .login-card {
            max-width: none;
            padding: 23px 20px;
        }

        .login-footer {
            max-width: none;
        }

        .page-title {
            font-size: 27px;
        }
    }
    @media (min-width: 900px) and (max-height: 850px) {
        .login-page { height: 100svh; min-height: 0; }
        .login-header { padding: 22px 34px; }
        .login-header .eyebrow { margin-bottom: 13px; }
        .login-header .page-title { font-size: clamp(36px, 3.5vw, 48px); margin-bottom: 10px; }
        .login-header .page-subtitle { font-size: 14px; line-height: 1.5; }
        .welcome-decoration { margin-top: 18px; padding: 17px; }
        .welcome-footer { margin-top: 18px; }
        .login-layout { padding: 18px 28px; }
        .login-card { padding: 22px; }
        .card-description { margin-bottom: 17px; }
    }
</style>

<main class="login-page">

    <!-- Welcome Panel -->
    <header class="login-header">

        <div class="brand-content">

            <div class="eyebrow">
                SMART HR · TEMPO
            </div>

            <h1 class="page-title">
                Welcome back.
            </h1>

            <p class="page-subtitle">
                A little clarity for your workday.
            </p>

            <div class="welcome-decoration">

                <div class="decoration-label">
                    YOUR WORKSPACE
                </div>

                <div class="decoration-text">
                    Your people, schedules, attendance, and payroll information, all in one place.
                </div>

            </div>

        </div>

        <div class="welcome-footer">
            Your people. Your time. In one place.
        </div>

    </header>

    <!-- Login Panel -->
    <section class="login-layout">

        <section class="login-card">

            <h2 class="card-title">
                Log in to your workspace
            </h2>

            <p class="card-description">
                Use your company-provided account.
            </p>

            @if (session('error'))
                <div class="error-alert" role="alert">
                    {{ session('error') }}
                </div>
            @endif

            <!-- Display Validation Errors if login fails -->
            @if ($errors->any())

                <div class="error-alert">
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>

            @endif

            <form method="POST" action="{{ url('/login') }}">

                @csrf

                <div class="form-group">

                    <label class="form-label" for="email">
                        Work email
                    </label>

                    <input
                        class="form-input"
                        type="email"
                        id="email"
                        name="email"
                        placeholder="name@company.com"
                        value="{{ old('email') }}"
                        required
                    >

                </div>

                <div class="form-group">

                    <label class="form-label" for="password">
                        Password
                    </label>

                    <div class="password-wrapper">

                        <input
                            class="form-input"
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Enter your password"
                            required
                        >

                        <button
                            type="button"
                            class="password-toggle"
                            id="password-toggle"
                        >
                            Show
                        </button>

                    </div>

                </div>

                <div class="remember-row">

                    <input
                        class="remember-checkbox"
                        type="checkbox"
                        id="remember"
                        name="remember"
                        {{ old('remember') ? 'checked' : '' }}
                    >

                    <label class="remember-label" for="remember">
                        Remember me
                    </label>

                </div>

                <button type="submit" class="login-button">
                    Log in
                </button>

            </form>

        </section>

        <footer class="login-footer">
            Your people. Your time. In one place.
        </footer>

    </section>

</main>

<script>
    const passwordInput = document.getElementById('password');
    const passwordToggle = document.getElementById('password-toggle');

    if (passwordInput && passwordToggle) {
        passwordToggle.addEventListener('click', function () {
            const isPassword = passwordInput.type === 'password';

            passwordInput.type = isPassword ? 'text' : 'password';
            passwordToggle.textContent = isPassword ? 'Hide' : 'Show';
        });
    }
</script>

@endsection