<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <title>Account Panel - Al-Hayyu Munazzam</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link rel="shortcut icon" href="{{ asset('assets/images/al_hayyu.png') }}">

    <!-- CSS -->
    <link href="{{ asset('assets/css/app.min.css') }}" rel="stylesheet" type="text/css" />
    <link href="{{ asset('assets/css/icons.min.css') }}" rel="stylesheet" type="text/css" />

    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        html, body {
            margin: 0;
            padding: 0;
            width: 100%;
            height: 100vh;
            overflow-x: hidden;
        }

        body {
            margin: 0;
            padding: 0;
            overflow: hidden;
            background-color: #fff;
        }

        .account-page {
            margin: 0;
            padding: 0;
            width: 100%;
            min-height: 100vh;
        }

        /* LEFT SIDE */
        .login-left-side {
            min-height: 100vh;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 30px;
            background: #fff;
        }

        .login-content {
            width: 100%;
            max-width: 420px;
        }

        /* LOGO */
        .login-logo {
            text-align: center;
        }

        .login-logo img {
            height: 140px;
            width: auto;
            object-fit: contain;
            filter: drop-shadow(0 4px 10px rgba(0, 0, 0, 0.12));
        }

        /* TITLE */
        .login-title {
            text-align: center;
            margin-bottom: 20px;
        }

        .login-title h3 {
            font-size: 26px;
            font-weight: 700;
            margin-bottom: 6px;
            color: #0f2544;
        }

        .login-title p {
            color: #777;
            margin-bottom: 0;
            font-size: 14px;
        }

        /* FORM */
        .form-label {
            font-weight: 500;
            margin-bottom: 7px;
        }

        .form-control {
            border-radius: 8px;
            height: 48px;
        }

        .login-btn {
            height: 48px;
            border-radius: 8px;
            font-weight: 600;
            border: none;
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: #fff;
            transition: 0.3s;
        }

        .login-btn:hover {
            background: linear-gradient(135deg, #059669 0%, #047857 100%);
            color: #fff;
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.35);
        }

        /* RIGHT SIDE BACKGROUND */
        .account-page-bg {
            min-height: 100vh;
            height: 100%;
            background: url("{{ asset('assets/images/logo/bg.jpg') }}") center center / cover no-repeat;
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* OVERLAY */
        .account-page-bg::before {
            content: "";
            position: absolute;
            inset: 0;
            background: rgba(0, 0, 0, 0.55);
        }

        /* TEXT */
        .overlay-content {
            position: relative;
            z-index: 2;
            text-align: center;
            color: #fff;
            padding: 20px;
        }

        .overlay-content h2 {
            font-size: 34px;
            font-weight: 700;
            margin-bottom: 12px;
        }

        .overlay-content p {
            font-size: 16px;
            margin-bottom: 0;
        }

        /* ALERT */
        .alert {
            border-radius: 8px;
            font-size: 14px;
        }

        /* MOBILE */
        @media (max-width: 1199px) {
            body {
                overflow: auto;
            }

            .login-left-side {
                min-height: 100vh;
                height: auto;
            }

            .account-page-bg {
                height: 350px;
            }
        }

        @media (max-width: 768px) {
            .login-left-side {
                padding: 25px 20px;
            }

            .login-logo img {
                height: 140px;
            }

            .overlay-content h2 {
                font-size: 26px;
            }

            .overlay-content p {
                font-size: 14px;
            }
        }

        .overlay-content h2 {
            margin-bottom: 8px;
        }

        .overlay-content .welcome-content p {
            margin-top: 0;
            margin-bottom: 35px;
        }
    </style>
</head>

<body>

    <div class="account-page">
        <div class="container-fluid p-0">
            <div class="row g-0">

                <!-- LEFT SIDE -->
                <div class="col-xl-4">

                    <div class="login-left-side">

                        <div class="login-content">

                            <div class="mb-2 d-flex justify-content-between align-items-center">
                                <a href="{{ route('dashboard') }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3" style="font-size: 12px;">
                                    <i class="mdi mdi-arrow-left me-1"></i> Main Dashboard
                                </a>
                                <span class="badge bg-success bg-opacity-10 text-success rounded-pill px-3 py-1 font-size-12 fw-semibold">
                                    <i class="mdi mdi-shield-check-outline me-1"></i> Finance & Accounts
                                </span>
                            </div>

                            <!-- LOGO -->
                            <div class="login-logo">
                                <img src="{{ asset('assets/images/al_hayyu.png') }}" alt="Al-Hayyu Munazzam">
                            </div>

                            <!-- TITLE -->
                            <div class="login-title">
                                <h3>Account Panel</h3>
                                <p>Sign in to continue to Financial & Accounting Portal</p>
                            </div>

                            <!-- ERROR MESSAGES -->
                            @if ($errors->any())
                                <div class="alert alert-danger">
                                    <ul class="mb-0">
                                        @foreach ($errors->all() as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif

                            <!-- SUCCESS MESSAGE -->
                            @if (session('success'))
                                <div class="alert alert-success">
                                    {{ session('success') }}
                                </div>
                            @endif

                            <!-- FORM -->
                            <form method="POST" action="{{ route('account.submit.login') }}">
                                @csrf

                                <!-- EMAIL -->
                                <div class="mb-3">
                                    <label class="form-label">Email</label>

                                    <input type="email" name="email"
                                        class="form-control @error('email') is-invalid @enderror"
                                        value="{{ old('email') }}" required placeholder="Enter your email">

                                    @error('email')
                                        <span class="invalid-feedback">
                                            {{ $message }}
                                        </span>
                                    @enderror
                                </div>

                                <!-- PASSWORD -->
                                <div class="mb-4">
                                    <label class="form-label" for="password">Password</label>

                                    <div class="position-relative">
                                        <input type="password" id="password" name="password"
                                            class="form-control @error('password') is-invalid @enderror" required
                                            placeholder="Enter your password" style="padding-right: 50px;">

                                        <button type="button" id="togglePassword" aria-label="Show password"
                                            style="
                                                position: absolute;
                                                right: 12px;
                                                top: 50%;
                                                transform: translateY(-50%);
                                                border: none;
                                                background: transparent;
                                                padding: 5px;
                                                color: #6c757d;
                                                cursor: pointer;
                                                z-index: 10;
                                            ">

                                            <!-- Eye Icon -->
                                            <svg id="eyeIcon" xmlns="http://www.w3.org/2000/svg" width="20"
                                                height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor"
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
                                        <span class="invalid-feedback d-block">
                                            {{ $message }}
                                        </span>
                                    @enderror
                                </div>

                                <script>
                                    document.getElementById('togglePassword').addEventListener('click', function() {

                                        const passwordInput = document.getElementById('password');
                                        const eyeIcon = document.getElementById('eyeIcon');

                                        if (passwordInput.type === 'password') {

                                            passwordInput.type = 'text';

                                            // Eye Off Icon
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

                                            // Eye Icon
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
                                </script>

                                <!-- LOGIN BUTTON -->
                                <button type="submit" class="btn login-btn w-100">
                                    <i class="mdi mdi-login me-1"></i> Log In to Account Panel
                                </button>

                            </form>

                        </div>

                    </div>

                </div>

                <!-- RIGHT SIDE -->
                <div class="col-xl-8">
                    <div class="account-page-bg">
                        <div class="overlay-content">

                            <div class="welcome-content">
                                <h2>
                                    Welcome to Al-Hayyu Munazzam
                                </h2>

                                <p>
                                    Your Journey. Our Commitment. Divine Trust
                                </p>
                            </div>
                            <h3>
                                Account & Finance Panel
                            </h3>

                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <!-- JS -->
    <script src="{{ asset('assets/libs/jquery/jquery.min.js') }}"></script>
    <script src="{{ asset('assets/libs/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('assets/js/app.js') }}"></script>

</body>

</html>
