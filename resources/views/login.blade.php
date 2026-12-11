<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <title>Al-Hayyu Munazzam - Login</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link rel="shortcut icon" href="{{ asset('assets/images/al_hayyu.png') }}">

    <!-- Google Font -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- CSS -->
    <link href="{{ asset('assets/css/app.min.css') }}" rel="stylesheet" type="text/css" />
    <link href="{{ asset('assets/css/icons.min.css') }}" rel="stylesheet" type="text/css" />

    <style>
        :root {
            --brand-green: #5E9E47;
            --brand-blue: #005293;
            --brand-blue-dark: #003566;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        html,
        body {
            width: 100%;
            min-height: 100vh;
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: #FFFFFF;
            color: #0F172A;
            overflow-x: hidden;
        }

        .split-login {
            display: flex;
            min-height: 100vh;
            width: 100%;
            background: #FFFFFF;
        }

        /* LEFT: ANIMATED KAABA / HAJJ VISUAL */
        .split-left {
            flex: 1.15;
            position: relative;
            margin: 14px 0 14px 14px;
            border-radius: 22px;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: 32px 36px;
            background: #061326;
        }

        .kaaba-bg-motion {
            position: absolute;
            inset: 0;
            background: url("{{ asset('assets/images/logo/bg.jpg') }}") center center / cover no-repeat;
            animation: kaabaWalk 26s ease-in-out infinite alternate;
            transform-origin: center center;
            z-index: 1;
        }

        @keyframes kaabaWalk {
            0% {
                transform: scale(1) translate(0, 0);
            }
            100% {
                transform: scale(1.14) translate(0, -1.5%);
            }
        }

        .split-left::after {
            content: "";
            position: absolute;
            inset: 0;
            background: linear-gradient(
                180deg,
                rgba(0, 42, 84, 0.42) 0%,
                rgba(0, 0, 0, 0.15) 45%,
                rgba(0, 35, 65, 0.72) 100%
            );
            z-index: 2;
        }

        .left-top,
        .left-bottom {
            position: relative;
            z-index: 3;
            color: #FFFFFF;
        }

        .left-brand-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 16px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.16);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.25);
            font-size: 13px;
            font-weight: 600;
            color: #FFFFFF;
        }

        .left-brand-pill .dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #76B852;
        }

        .left-bottom h2 {
            font-size: 28px;
            font-weight: 700;
            color: #FFFFFF;
            margin-bottom: 6px;
            letter-spacing: -0.4px;
        }

        .left-bottom p {
            font-size: 14px;
            color: rgba(255, 255, 255, 0.85);
            margin-bottom: 0;
        }

        /* RIGHT: ULTRA-CLEAN MINIMALIST FORM */
        .split-right {
            flex: 0.85;
            min-width: 420px;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 36px;
            background: #FFFFFF;
        }

        .form-container {
            width: 100%;
            max-width: 360px;
        }

        .alhayyu-brand-logo {
            display: block;
            position: static;
            text-align: center;
            margin-bottom: 22px;
            width: 100%;
            height: auto;
        }

        .alhayyu-brand-logo img {
            height: 84px;
            width: auto;
            max-width: 220px;
            object-fit: contain;
            display: inline-block;
        }

        .form-heading {
            text-align: center;
            margin-bottom: 28px;
        }

        .form-heading h1 {
            font-size: 28px;
            font-weight: 800;
            color: #0F172A;
            letter-spacing: -0.5px;
            margin-bottom: 6px;
        }

        .form-heading p {
            font-size: 13.5px;
            color: #64748B;
            margin-bottom: 0;
        }

        /* PILL INPUTS LIKE REFERENCE */
        .pill-input {
            width: 100%;
            height: 52px;
            border-radius: 999px;
            border: 1.5px solid transparent;
            background-color: #F1F4F9;
            padding: 0 22px;
            font-size: 14.5px;
            font-weight: 500;
            color: #0F172A;
            transition: all 0.2s ease;
        }

        .pill-input::placeholder {
            color: #64748B;
            font-weight: 500;
        }

        .pill-input:focus {
            background-color: #FFFFFF;
            border-color: var(--brand-blue);
            box-shadow: 0 0 0 4px rgba(0, 82, 147, 0.10);
            outline: none;
        }

        .pill-input.is-invalid {
            border-color: #DC3545;
        }

        /* PILL BUTTON */
        .pill-btn {
            width: 100%;
            height: 52px;
            border-radius: 999px;
            border: none;
            background: linear-gradient(135deg, var(--brand-blue) 0%, var(--brand-green) 100%);
            color: #FFFFFF;
            font-size: 15px;
            font-weight: 700;
            letter-spacing: 0.2px;
            cursor: pointer;
            box-shadow: 0 10px 24px rgba(0, 82, 147, 0.22);
            transition: all 0.25s ease;
        }

        .pill-btn:hover {
            background: linear-gradient(135deg, var(--brand-blue-dark) 0%, #4E8A39 100%);
            color: #FFFFFF;
            transform: translateY(-1.5px);
            box-shadow: 0 14px 28px rgba(0, 82, 147, 0.30);
        }

        .pill-btn:active {
            transform: translateY(0);
        }

        .alert {
            border-radius: 14px;
            font-size: 13px;
            margin-bottom: 18px;
        }

        .copyright-text {
            text-align: center;
            margin-top: 26px;
            font-size: 12px;
            color: #94A3B8;
        }

        /* RESPONSIVE */
        @media (max-width: 960px) {
            .split-login {
                flex-direction: column;
            }

            .split-left {
                margin: 12px 12px 0 12px;
                min-height: 240px;
                flex: none;
            }

            .split-right {
                min-width: 100%;
                padding: 36px 24px;
            }
        }
    </style>
</head>

<body>

    <div class="split-login">

        <!-- LEFT: ANIMATED HAJJ / KAABA VISUAL -->
        <div class="split-left">
            <div class="kaaba-bg-motion"></div>

            <div class="left-top">
                <span class="left-brand-pill">
                    <span class="dot"></span>
                    Al-Hayyu Munazzam (Pvt) Ltd
                </span>
            </div>

            <div class="left-bottom">
                <h2>Your Journey. Our Commitment.</h2>
                <p>Divine Trust &bull; Hajj Operations &amp; ERP Portal</p>
            </div>
        </div>

        <!-- RIGHT: CLEAN MINIMALIST FORM -->
        <div class="split-right">
            <div class="form-container">

                <div class="alhayyu-brand-logo">
                    <img src="{{ asset('assets/images/al_hayyu.png') }}" alt="Al-Hayyu Munazzam">
                </div>

                <div class="form-heading">
                    <h1>Log in</h1>
                    <p>Sign in to Al-Hayyu Munazzam ERP</p>
                </div>

                @if (session('error'))
                    <div class="alert alert-danger">
                        {{ session('error') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if (session('success'))
                    <div class="alert alert-success">
                        {{ session('success') }}
                    </div>
                @endif

                <form method="POST" action="{{ route('login.post') }}" id="loginForm">
                    @csrf

                    <!-- EMAIL -->
                    <div class="mb-3">
                        <input type="text" id="email" name="email"
                            class="pill-input @error('email') is-invalid @enderror"
                            value="{{ old('email') }}" required placeholder="Email">

                        @error('email')
                            <span class="invalid-feedback d-block ps-3">
                                {{ $message }}
                            </span>
                        @enderror
                    </div>

                    <!-- PASSWORD -->
                    <div class="mb-4">
                        <div class="position-relative">
                            <input type="password" id="password" name="password"
                                class="pill-input @error('password') is-invalid @enderror" required
                                placeholder="Password" style="padding-right: 52px;">

                            <button type="button" id="togglePassword" aria-label="Show password"
                                style="
                                    position: absolute;
                                    right: 16px;
                                    top: 50%;
                                    transform: translateY(-50%);
                                    border: none;
                                    background: transparent;
                                    padding: 5px;
                                    color: #64748B;
                                    cursor: pointer;
                                    z-index: 10;
                                ">
                                <svg id="eyeIcon" xmlns="http://www.w3.org/2000/svg" width="19"
                                    height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M2.062 12.348a1 1 0 0 1 0-.696
                                        10.75 10.75 0 0 1 19.876 0
                                        1 1 0 0 1 0 .696
                                        10.75 10.75 0 0 1-19.876 0" />
                                    <circle cx="12" cy="12" r="3" />
                                </svg>
                            </button>
                        </div>

                        @error('password')
                            <span class="invalid-feedback d-block ps-3">
                                {{ $message }}
                            </span>
                        @enderror
                    </div>

                    <!-- LOGIN BUTTON -->
                    <button type="submit" class="pill-btn" id="submitBtn">
                        <span id="btnText">Log in</span>
                    </button>
                </form>

                <div class="copyright-text">
                    &copy; {{ date('Y') }} Al-Hayyu Munazzam (Pvt) Ltd.
                </div>

            </div>
        </div>

    </div>

    <script>
        document.getElementById('togglePassword').addEventListener('click', function() {
            const passwordInput = document.getElementById('password');
            const eyeIcon = document.getElementById('eyeIcon');

            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                eyeIcon.innerHTML = `
                    <path d="M9.88 9.88a3 3 0 1 0 4.24 4.24" />
                    <path d="M10.73 5.08A10.43 10.43 0 0 1 12 5
                        c5 0 8.73 3.11 10 7
                        a10.78 10.78 0 0 1-2.17 3.68" />
                    <path d="M6.61 6.61A10.78 10.78 0 0 0 2 12
                        c1.27 3.89 5 7 10 7
                        a10.43 10.43 0 0 0 5.39-1.48" />
                    <line x1="2" y1="2" x2="22" y2="22" />
                `;
                this.setAttribute('aria-label', 'Hide password');
            } else {
                passwordInput.type = 'password';
                eyeIcon.innerHTML = `
                    <path d="M2.062 12.348a1 1 0 0 1 0-.696
                        10.75 10.75 0 0 1 19.876 0
                        1 1 0 0 1 0 .696
                        10.75 10.75 0 0 1-19.876 0" />
                    <circle cx="12" cy="12" r="3" />
                `;
                this.setAttribute('aria-label', 'Show password');
            }
        });

        document.getElementById('loginForm').addEventListener('submit', function() {
            const btn = document.getElementById('submitBtn');
            const btnText = document.getElementById('btnText');
            btn.disabled = true;
            btnText.textContent = 'Signing in...';
        });
    </script>

    <!-- JS -->
    <script src="{{ asset('assets/libs/jquery/jquery.min.js') }}"></script>
    <script src="{{ asset('assets/libs/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('assets/js/app.js') }}"></script>

</body>

</html>
