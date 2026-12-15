<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log In | Al-Hayyu Munazzam App Panel</title>
    <link rel="shortcut icon" href="{{ asset('assets/images/al_hayyu.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Outfit:wght@500;600;700;800&display=swap"
        rel="stylesheet">
    <style>
        :root {
            --orange: #0284c7;
            --orange-hover: #0369a1;
            --card-bg: rgba(255, 255, 255, 0.95);
            --card-border: rgba(255, 255, 255, 0.9);
            --input-bg: #f5f8fa;
            --input-border: #d2e1e6;
            --text-main: #0c232a;
            --text-muted: #64828b;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #061114 url('https://images.unsplash.com/photo-1436491865332-7a61a109cc05?q=80&w=2074&auto=format&fit=crop') center center / cover no-repeat fixed;
            position: relative;
            padding: 20px;
        }

        .bg-overlay {
            position: fixed;
            inset: 0;
            background: linear-gradient(135deg, rgba(6, 24, 32, 0.65) 0%, rgba(3, 14, 18, 0.85) 100%);
            z-index: 1;
        }

        .login-card {
            position: relative;
            z-index: 2;
            width: 100%;
            max-width: 420px;
            background: var(--card-bg);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1.5px solid var(--card-border);
            border-radius: 26px;
            padding: 38px 34px 30px;
            box-shadow: 0 25px 60px rgba(0, 0, 0, 0.45), 0 0 0 1px rgba(255, 255, 255, 0.4);
            color: var(--text-main);
        }

        .logo-wrap {
            text-align: center;
            margin-bottom: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .logo-wrap img {
            max-height: 95px;
            width: auto;
            object-fit: contain;
            background: #ffffff;
            padding: 5px 12px;
            border-radius: 14px;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.18);
        }

        .title-wrap {
            text-align: center;
            margin-bottom: 22px;
        }

        .title-wrap h2 {
            font-family: 'Outfit', sans-serif;
            font-size: 22px;
            font-weight: 800;
            color: var(--text-main);
            margin-bottom: 3px;
            letter-spacing: -0.2px;
        }

        .title-wrap p {
            font-size: 12px;
            color: var(--text-muted);
            letter-spacing: 0.8px;
            text-transform: uppercase;
            font-weight: 700;
        }

        .alert-box {
            padding: 10px 14px;
            border-radius: 10px;
            font-size: 13px;
            margin-bottom: 18px;
        }

        .alert-danger {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #dc2626;
        }

        .alert-success {
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            color: #16a34a;
        }

        .form-group {
            margin-bottom: 18px;
        }

        .form-label {
            display: block;
            font-size: 11.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: var(--text-main);
            margin-bottom: 7px;
        }

        .input-wrap {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-icon {
            position: absolute;
            left: 14px;
            color: #7b99a2;
            display: flex;
            align-items: center;
        }

        .input-icon svg {
            width: 18px;
            height: 18px;
        }

        .form-control {
            width: 100%;
            padding: 12px 42px 12px 42px;
            background: var(--input-bg);
            border: 1.5px solid var(--input-border);
            border-radius: 12px;
            font-size: 14px;
            color: var(--text-main);
            outline: none;
            transition: all 0.2s ease;
        }

        .form-control:focus {
            border-color: var(--orange);
            background: #ffffff;
            box-shadow: 0 0 0 3.5px rgba(2, 132, 199, 0.15);
        }

        .toggle-btn {
            position: absolute;
            right: 12px;
            background: none;
            border: none;
            color: #7b99a2;
            cursor: pointer;
            padding: 4px;
            display: flex;
        }

        .toggle-btn svg {
            width: 18px;
            height: 18px;
        }

        .toggle-btn:hover {
            color: var(--text-main);
        }

        .field-error {
            color: #dc2626;
            font-size: 12px;
            margin-top: 5px;
            font-weight: 500;
        }

        .btn-submit {
            width: 100%;
            background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%);
            color: #fff;
            font-family: 'Outfit', sans-serif;
            font-size: 15px;
            font-weight: 700;
            border: none;
            padding: 13px;
            border-radius: 12px;
            cursor: pointer;
            box-shadow: 0 8px 20px rgba(2, 132, 199, 0.35);
            transition: all 0.25s ease;
            margin-top: 6px;
        }

        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(2, 132, 199, 0.5);
        }

        .footer-text {
            text-align: center;
            margin-top: 22px;
            font-size: 12px;
            color: var(--text-muted);
            line-height: 1.5;
            font-weight: 500;
        }
    </style>
</head>

<body>
    <div class="bg-overlay"></div>
    <div class="login-card">
        <div class="logo-wrap">
            <a href="{{ url('/') }}">
                <img src="{{ asset('assets/images/al_hayyu.png') }}" alt="Al-Hayyu Munazzam">
            </a>
        </div>
        <div class="title-wrap">
            <h2>App Admin Panel</h2>
            <p>Al-Hayyu Munazzam</p>
        </div>

        @if (session('success'))
            <div class="alert-box alert-success">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="alert-box alert-danger">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert-box alert-danger">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('app.login.post') }}">
            @csrf
            <div class="form-group">
                <label class="form-label" for="email">Email Address</label>
                <div class="input-wrap">
                    <span class="input-icon">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M16 12a4 4 0 10-8 0 4 4 0 008 0zm0 0v1.5a2.5 2.5 0 005 0V12a9 9 0 10-9 9m4.5-1.206a8.959 8.959 0 01-4.5 1.207">
                            </path>
                        </svg>
                    </span>
                    <input type="email" id="email" name="email" class="form-control" value="{{ old('email') }}"
                        placeholder="admin@alafuw.com" required autofocus>
                </div>
                @error('email')
                    <div class="field-error">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="password">Password</label>
                <div class="input-wrap">
                    <span class="input-icon">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z">
                            </path>
                        </svg>
                    </span>
                    <input type="password" id="password" name="password" class="form-control" placeholder="••••••••"
                        required>
                    <button type="button" class="toggle-btn" onclick="togglePassword()">
                        <svg id="eyeIcon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z">
                            </path>
                        </svg>
                    </button>
                </div>
                @error('password')
                    <div class="field-error">{{ $message }}</div>
                @enderror
            </div>

            <button type="submit" class="btn-submit">Log In</button>
        </form>

        <div class="footer-text">
            &copy; {{ date('Y') }} Al-Hayyu Munazzam.<br>All Rights Reserved.
        </div>
    </div>

    <script>
        function togglePassword() {
            const p = document.getElementById('password');
            const icon = document.getElementById('eyeIcon');
            if (p.type === 'password') {
                p.type = 'text';
                icon.innerHTML =
                    `<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18"></path>`;
            } else {
                p.type = 'password';
                icon.innerHTML =
                    `<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>`;
            }
        }
    </script>
</body>

</html>
