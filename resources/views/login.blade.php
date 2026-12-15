<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <title>Al-Hayyu Munazzam - Hajj &amp; Umrah ERP Login</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link rel="shortcut icon" href="{{ asset('assets/images/al_hayyu.png') }}">

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Amiri:wght@400;700&family=Cormorant+Garamond:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- CSS -->
    <link href="{{ asset('assets/css/app.min.css') }}" rel="stylesheet" type="text/css" />
    <link href="{{ asset('assets/css/icons.min.css') }}" rel="stylesheet" type="text/css" />

    <style>
        :root {
            --emerald-deep: #041D15;
            --emerald-rich: #0A3D2E;
            --emerald-accent: #136B4D;
            --gold-primary: #D4AF37;
            --gold-light: #F5E3A8;
            --gold-dark: #9C7618;
            --ink-dark: #0F172A;
            --ink-muted: #64748B;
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
            background: var(--emerald-deep);
            color: var(--ink-dark);
            overflow-x: hidden;
        }

        /* ============================================
           FULL-SCREEN IMMERSIVE KAABA BACKGROUND
        ============================================ */
        .hajj-stage {
            position: relative;
            min-height: 100vh;
            width: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 32px 18px;
            overflow: hidden;
        }

        .kaaba-backdrop {
            position: fixed;
            inset: 0;
            background: url("{{ asset('assets/images/logo/bg.jpg') }}") center center / cover no-repeat;
            animation: slowZoom 30s ease-in-out infinite alternate;
            z-index: 0;
        }

        @keyframes slowZoom {
            0% {
                transform: scale(1);
            }
            100% {
                transform: scale(1.1);
            }
        }

        .backdrop-overlay {
            position: fixed;
            inset: 0;
            background: radial-gradient(circle at center, rgba(4, 29, 21, 0.58) 0%, rgba(3, 18, 13, 0.88) 75%, rgba(2, 12, 9, 0.96) 100%);
            z-index: 1;
        }

        .islamic-lattice {
            position: fixed;
            inset: 0;
            z-index: 2;
            opacity: 0.09;
            background-image: url("data:image/svg+xml,%3Csvg width='72' height='72' viewBox='0 0 72 72' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' stroke='%23D4AF37' stroke-width='1'%3E%3Cpath d='M36 0L45 27L72 36L45 45L36 72L27 45L0 36L27 27Z'/%3E%3Ccircle cx='36' cy='36' r='10'/%3E%3C/g%3E%3C/svg%3E");
            animation: latticeDrift 45s linear infinite;
            pointer-events: none;
        }

        @keyframes latticeDrift {
            0% {
                background-position: 0 0;
            }
            100% {
                background-position: 144px 144px;
            }
        }

        /* Ambient Breathing Golden Aura */
        .ambient-aura {
            position: fixed;
            top: 50%;
            left: 50%;
            width: 680px;
            height: 680px;
            transform: translate(-50%, -50%);
            background: radial-gradient(circle, rgba(212, 175, 55, 0.22) 0%, rgba(19, 107, 77, 0.12) 45%, transparent 70%);
            z-index: 2;
            pointer-events: none;
            animation: auraPulse 7s ease-in-out infinite alternate;
        }

        @keyframes auraPulse {
            0% {
                transform: translate(-50%, -50%) scale(0.92);
                opacity: 0.65;
            }
            100% {
                transform: translate(-50%, -50%) scale(1.12);
                opacity: 1;
            }
        }

        /* Floating Golden Noor Particles */
        .golden-particles {
            position: fixed;
            inset: 0;
            z-index: 3;
            pointer-events: none;
            overflow: hidden;
        }

        .golden-particles span {
            position: absolute;
            bottom: -20px;
            border-radius: 50%;
            background: radial-gradient(circle, #FFF4C8 0%, #D4AF37 60%, transparent 100%);
            box-shadow: 0 0 12px rgba(212, 175, 55, 0.8);
            opacity: 0;
            animation: floatNoor linear infinite;
        }

        @keyframes floatNoor {
            0% {
                transform: translateY(0) translateX(0) scale(0.6);
                opacity: 0;
            }
            15% {
                opacity: 0.75;
            }
            85% {
                opacity: 0.55;
            }
            100% {
                transform: translateY(-105vh) translateX(25px) scale(1.15);
                opacity: 0;
            }
        }

        .golden-particles span:nth-child(1)  { left: 8%;  width: 5px; height: 5px; animation-duration: 14s; animation-delay: 0s; }
        .golden-particles span:nth-child(2)  { left: 18%; width: 7px; height: 7px; animation-duration: 19s; animation-delay: 2s; }
        .golden-particles span:nth-child(3)  { left: 27%; width: 4px; height: 4px; animation-duration: 12s; animation-delay: 4s; }
        .golden-particles span:nth-child(4)  { left: 38%; width: 6px; height: 6px; animation-duration: 17s; animation-delay: 1s; }
        .golden-particles span:nth-child(5)  { left: 49%; width: 8px; height: 8px; animation-duration: 21s; animation-delay: 3s; }
        .golden-particles span:nth-child(6)  { left: 60%; width: 5px; height: 5px; animation-duration: 15s; animation-delay: 5s; }
        .golden-particles span:nth-child(7)  { left: 71%; width: 7px; height: 7px; animation-duration: 18s; animation-delay: 2.5s; }
        .golden-particles span:nth-child(8)  { left: 82%; width: 4px; height: 4px; animation-duration: 13s; animation-delay: 6s; }
        .golden-particles span:nth-child(9)  { left: 91%; width: 6px; height: 6px; animation-duration: 16s; animation-delay: 1.5s; }
        .golden-particles span:nth-child(10) { left: 14%; width: 6px; height: 6px; animation-duration: 20s; animation-delay: 7s; }
        .golden-particles span:nth-child(11) { left: 55%; width: 4px; height: 4px; animation-duration: 14s; animation-delay: 8s; }
        .golden-particles span:nth-child(12) { left: 76%; width: 6px; height: 6px; animation-duration: 22s; animation-delay: 4.5s; }

        /* ============================================
           CENTERED FLOATING GLASS + ARCH CARD
        ============================================ */
        .login-container {
            position: relative;
            z-index: 5;
            width: 100%;
            max-width: 440px;
            display: flex;
            flex-direction: column;
            align-items: center;
            animation: cardReveal 0.85s cubic-bezier(0.22, 1, 0.36, 1) both;
        }

        @keyframes cardReveal {
            0% {
                opacity: 0;
                transform: translateY(24px) scale(0.97);
            }
            100% {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        .top-bismillah {
            font-family: 'Amiri', serif;
            font-size: 1.35rem;
            color: var(--gold-light);
            text-align: center;
            margin-bottom: 16px;
            text-shadow: 0 2px 14px rgba(0, 0, 0, 0.6);
            letter-spacing: 0.03em;
        }

        .auth-card {
            width: 100%;
            background: rgba(255, 255, 255, 0.96);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border-radius: 28px;
            border: 1.5px solid rgba(212, 175, 55, 0.45);
            box-shadow: 0 30px 80px rgba(0, 0, 0, 0.55),
                        0 0 40px rgba(212, 175, 55, 0.12);
            overflow: hidden;
        }

        /* Islamic Arch / Mihrab Header */
        .arch-header {
            background: linear-gradient(160deg, var(--emerald-deep) 0%, var(--emerald-rich) 65%, var(--emerald-accent) 100%);
            padding: 30px 28px 26px;
            text-align: center;
            position: relative;
            border-bottom: 2px solid var(--gold-primary);
        }

        .arch-header::after {
            content: "";
            position: absolute;
            inset: 0;
            opacity: 0.1;
            background-image: url("data:image/svg+xml,%3Csvg width='48' height='48' viewBox='0 0 48 48' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath d='M24 0L30 18L48 24L30 30L24 48L18 30L0 24L18 18Z' fill='none' stroke='%23F5E3A8' stroke-width='1'/%3E%3C/svg%3E");
            pointer-events: none;
        }

        .logo-ring {
            width: 210px;
            height: 112px;
            margin: 0 auto 16px;
            border-radius: 22px;
            background: #FFFFFF;
            padding: 10px 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px solid var(--gold-primary);
            box-shadow: 0 12px 34px rgba(212, 175, 55, 0.42),
                        0 0 0 4px rgba(212, 175, 55, 0.14);
            position: relative;
            z-index: 2;
        }

        .logo-ring img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        .arch-header h1 {
            font-family: 'Cormorant Garamond', Georgia, serif;
            font-size: 1.85rem;
            font-weight: 700;
            color: #FFFFFF;
            margin-bottom: 4px;
            position: relative;
            z-index: 2;
        }

        .arch-header p {
            font-size: 0.82rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.14em;
            color: var(--gold-light);
            margin: 0;
            position: relative;
            z-index: 2;
        }

        /* Form Body */
        .card-body-inner {
            padding: 30px 30px 26px;
        }

        .input-label {
            display: block;
            font-size: 0.78rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #475569;
            margin-bottom: 7px;
            padding-left: 2px;
        }

        .input-wrapper {
            position: relative;
        }

        .input-icon {
            position: absolute;
            left: 16px;
            top: 50%;
            transform: translateY(-50%);
            color: #94A3B8;
            pointer-events: none;
            transition: color 0.2s ease;
        }

        .pill-input {
            width: 100%;
            height: 50px;
            border-radius: 14px;
            border: 1.5px solid #E2E8F0;
            background: #F8FAFC;
            padding: 0 18px 0 46px;
            font-size: 0.94rem;
            font-weight: 500;
            color: var(--ink-dark);
            transition: all 0.22s ease;
            outline: none;
        }

        .pill-input::placeholder {
            color: #94A3B8;
            font-weight: 400;
        }

        .pill-input:focus {
            background: #FFFFFF;
            border-color: var(--gold-primary);
            box-shadow: 0 0 0 4px rgba(212, 175, 55, 0.16);
        }

        .input-wrapper:focus-within .input-icon {
            color: var(--emerald-rich);
        }

        .pill-input.is-invalid {
            border-color: #EF4444;
            background: #FEF2F2;
        }

        .toggle-pw-btn {
            position: absolute;
            right: 14px;
            top: 50%;
            transform: translateY(-50%);
            border: none;
            background: transparent;
            padding: 6px;
            color: #64748B;
            cursor: pointer;
            z-index: 10;
            border-radius: 8px;
            transition: color 0.2s ease, background 0.2s ease;
        }

        .toggle-pw-btn:hover {
            color: var(--emerald-rich);
            background: rgba(10, 61, 46, 0.06);
        }

        .pill-btn {
            width: 100%;
            height: 52px;
            border: none;
            border-radius: 14px;
            background: linear-gradient(135deg, var(--gold-dark) 0%, var(--gold-primary) 50%, #E5C158 100%);
            color: var(--emerald-deep);
            font-size: 0.98rem;
            font-weight: 800;
            letter-spacing: 0.03em;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            box-shadow: 0 10px 24px rgba(212, 175, 55, 0.35);
            transition: transform 0.18s ease, box-shadow 0.22s ease, filter 0.22s ease;
            position: relative;
            overflow: hidden;
        }

        .pill-btn::after {
            content: "";
            position: absolute;
            top: 0;
            left: -100%;
            width: 60%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.45), transparent);
            transform: skewX(-22deg);
            animation: btnShimmer 4.5s ease-in-out infinite;
        }

        @keyframes btnShimmer {
            0%, 65% {
                left: -100%;
            }
            100% {
                left: 160%;
            }
        }

        .pill-btn:hover:not(:disabled) {
            transform: translateY(-1px);
            box-shadow: 0 14px 30px rgba(212, 175, 55, 0.48);
            filter: brightness(1.04);
        }

        .pill-btn:active:not(:disabled) {
            transform: translateY(0);
        }

        .pill-btn:disabled {
            opacity: 0.75;
            cursor: not-allowed;
        }

        .alert {
            border-radius: 12px;
            font-size: 0.85rem;
            padding: 11px 14px;
            margin-bottom: 18px;
        }

        .card-strip {
            margin-top: 20px;
            padding-top: 14px;
            border-top: 1px solid #F1F5F9;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            font-size: 0.72rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.1em;
            color: var(--emerald-rich);
        }

        .card-strip .sep {
            width: 5px;
            height: 5px;
            background: var(--gold-primary);
            transform: rotate(45deg);
            display: inline-block;
        }

        .bottom-footer {
            margin-top: 18px;
            text-align: center;
            font-size: 0.78rem;
            color: rgba(255, 255, 255, 0.72);
        }

        .bottom-footer strong {
            color: var(--gold-light);
            font-weight: 600;
        }

        @media (max-width: 480px) {
            .card-body-inner {
                padding: 24px 20px 22px;
            }
        }
    </style>
</head>

<body>
    <div class="hajj-stage">
        <div class="kaaba-backdrop"></div>
        <div class="backdrop-overlay"></div>
        <div class="islamic-lattice"></div>
        <div class="ambient-aura"></div>
        <div class="golden-particles" aria-hidden="true">
            <span></span><span></span><span></span><span></span>
            <span></span><span></span><span></span><span></span>
            <span></span><span></span><span></span><span></span>
        </div>

        <div class="login-container">
            <div class="top-bismillah">بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ</div>

            <div class="auth-card">
                <div class="arch-header">
                    <div class="logo-ring">
                        <img src="{{ asset('assets/images/al_hayyu.png') }}" alt="Al-Hayyu Munazzam Logo">
                    </div>
                    <h1>Al-Hayyu Munazzam</h1>
                    <p>Hajj &amp; Umrah ERP Portal</p>
                </div>

                <div class="card-body-inner">
                    @if (session('error'))
                        <div class="alert alert-danger">
                            {{ session('error') }}
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0 ps-3">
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
                            <label for="email" class="input-label">Email Address</label>
                            <div class="input-wrapper">
                                <svg class="input-icon" xmlns="http://www.w3.org/2000/svg" width="18" height="18"
                                    viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                    stroke-linecap="round" stroke-linejoin="round">
                                    <rect width="20" height="16" x="2" y="4" rx="2" />
                                    <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7" />
                                </svg>
                                <input type="text" id="email" name="email"
                                    class="pill-input @error('email') is-invalid @enderror"
                                    value="{{ old('email') }}" required placeholder="Enter your email">
                            </div>

                            @error('email')
                                <span class="invalid-feedback d-block ps-2 mt-1">
                                    {{ $message }}
                                </span>
                            @enderror
                        </div>

                        <!-- PASSWORD -->
                        <div class="mb-4">
                            <label for="password" class="input-label">Password</label>
                            <div class="input-wrapper">
                                <svg class="input-icon" xmlns="http://www.w3.org/2000/svg" width="18" height="18"
                                    viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                    stroke-linecap="round" stroke-linejoin="round">
                                    <rect width="18" height="11" x="3" y="11" rx="2" ry="2" />
                                    <path d="M7 11V7a5 5 0 0 1 10 0v4" />
                                </svg>
                                <input type="password" id="password" name="password"
                                    class="pill-input @error('password') is-invalid @enderror" required
                                    placeholder="Enter your password" style="padding-right: 48px;">

                                <button type="button" id="togglePassword" class="toggle-pw-btn" aria-label="Show password">
                                    <svg id="eyeIcon" xmlns="http://www.w3.org/2000/svg" width="18"
                                        height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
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
                                <span class="invalid-feedback d-block ps-2 mt-1">
                                    {{ $message }}
                                </span>
                            @enderror
                        </div>

                        <!-- LOGIN BUTTON -->
                        <button type="submit" class="pill-btn" id="submitBtn">
                            <span id="btnText">Sign In to Portal</span>
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24"
                                fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"
                                stroke-linejoin="round">
                                <path d="M5 12h14" />
                                <path d="m12 5 7 7-7 7" />
                            </svg>
                        </button>
                    </form>

                    <div class="card-strip">
                        <span>Makkah</span>
                        <span class="sep"></span>
                        <span>Madinah</span>
                        <span class="sep"></span>
                        <span>Hajj</span>
                        <span class="sep"></span>
                        <span>Umrah</span>
                    </div>
                </div>
            </div>

            <div class="bottom-footer">
                &copy; {{ date('Y') }} <strong>Al-Hayyu Munazzam (Pvt) Ltd.</strong> All rights reserved.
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
