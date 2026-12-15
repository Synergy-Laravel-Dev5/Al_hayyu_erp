<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verification Code - Al-Hayyu Munazzam</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f4f6f9;
            margin: 0;
            padding: 0;
            color: #333333;
        }
        .email-container {
            max-width: 580px;
            margin: 40px auto;
            background-color: #ffffff;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.06);
            border: 1px solid #eef2f6;
        }
        .header {
            background-color: #0d6efd;
            background: linear-gradient(135deg, #0d6efd 0%, #0a4ebd 100%);
            color: #ffffff;
            text-align: center;
            padding: 32px 20px;
        }
        .header h1 {
            margin: 0;
            font-size: 24px;
            font-weight: 700;
            letter-spacing: 0.5px;
        }
        .header p {
            margin: 6px 0 0 0;
            font-size: 13px;
            opacity: 0.9;
        }
        .content {
            padding: 36px 30px;
            text-align: center;
        }
        .greeting {
            font-size: 18px;
            font-weight: 600;
            color: #1e293b;
            margin-bottom: 16px;
        }
        .message {
            font-size: 15px;
            line-height: 1.6;
            margin-bottom: 28px;
            color: #4b5563;
        }
        .otp-box-wrapper {
            margin: 25px 0;
        }
        .otp-code {
            display: inline-block;
            font-size: 36px;
            font-weight: 800;
            letter-spacing: 8px;
            color: #0d6efd;
            background-color: #f0f6ff;
            padding: 16px 32px;
            border-radius: 10px;
            border: 2px dashed #93c5fd;
        }
        .expiry-note {
            font-size: 13px;
            color: #6b7280;
            margin-top: 24px;
            line-height: 1.5;
        }
        .footer {
            background-color: #fafbfc;
            text-align: center;
            padding: 20px;
            font-size: 12px;
            color: #9ca3af;
            border-top: 1px solid #f1f5f9;
        }
    </style>
</head>
<body>
    <div class="email-container">
        <div class="header">
            <h1>Al-Hayyu Munazzam</h1>
            <p>Hajj & Umrah Management System</p>
        </div>
        <div class="content">
            <div class="greeting">Assalam-o-Alaikum, {{ $name ?? 'Valued User' }}</div>
            <div class="message">
                {{ $message_text ?? 'Please use the 6-digit verification code below to verify your account:' }}
            </div>
            <div class="otp-box-wrapper">
                <span class="otp-code">{{ $otp }}</span>
            </div>
            <div class="expiry-note">
                This verification code is valid for 10 minutes.<br>
                If you did not request this code, please ignore this email.
            </div>
        </div>
        <div class="footer">
            &copy; {{ date('Y') }} Al-Hayyu Munazzam. All rights reserved.
        </div>
    </div>
</body>
</html>
