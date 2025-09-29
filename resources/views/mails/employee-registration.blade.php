<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Registration - Welcome</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            line-height: 1.6;
            color: #333;
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
            background-color: #f8f9fa;
        }
        .container {
            background-color: #ffffff;
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }
        .header {
            background: #000;
            color: white;
            padding: 30px 20px;
            text-align: center;
        }
        .header h1 {
            margin: 0;
            font-size: 28px;
            font-weight: 600;
        }
        .header p {
            color: #fff;
        }
        .content {
            padding: 30px 20px;
        }
        .welcome-message {
            font-size: 18px;
            color: #2d3748;
            margin-bottom: 25px;
        }
        .credentials-box {
            background-color: #f7fafc;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            padding: 20px;
            margin: 20px 0;
        }
        .credential-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 10px 0;
            padding: 8px 0;
            border-bottom: 1px solid #e2e8f0;
        }
        .credential-item:last-child {
            border-bottom: none;
        }
        .credential-label {
            font-weight: 600;
            color: #4a5568;
        }
        .credential-value {
            color: #2d3748;
            font-weight: bold;
            padding-left: 10px;
        }
        .warning-box {
            background-color: #fff5f5;
            border-left: 4px solid #f56565;
            padding: 15px;
            margin: 20px 0;
            border-radius: 4px;
        }
        .warning-box p {
            margin: 0;
            color: #c53030;
            font-weight: 500;
        }
        .next-steps {
            background-color: #f0fff4;
            border-left: 4px solid #48bb78;
            padding: 15px;
            margin: 20px 0;
            border-radius: 4px;
        }
        .next-steps h3 {
            margin-top: 0;
            color: #2f855a;
        }
        .footer {
            background-color: #f8f9fa;
            padding: 20px;
            text-align: center;
            color: #718096;
            font-size: 14px;
        }
        .button {
            display: inline-block;
            background: #000;
            color: white !important;
            padding: 12px 24px;
            text-decoration: none;
            border-radius: 6px;
            font-weight: 600;
            margin: 10px 0;
        }
        @media (max-width: 600px) {
            .credential-item {
                flex-direction: column;
                align-items: flex-start;
            }
            .credential-value {
                margin-top: 5px;
                word-break: break-all;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Welcome to Voyager!</h1>
            <p>Your employee account has been successfully created</p>
        </div>

        <div class="content">
            <div class="welcome-message">
                <p>Hello <strong>{{ $name }}</strong>,</p>
                <p>We're excited to welcome you to our team! Your employee account has been created and you can now access our system using the credentials below.</p>
            </div>

            <div class="credentials-box">
                <h3 style="margin-top: 0; color: #2d3748;">🔐 Your Login Credentials</h3>

                <div class="credential-item">
                    <span class="credential-label">Email Address:</span>
                    <span class="credential-value">{{ $email }}</span>
                </div>

                <div class="credential-item">
                    <span class="credential-label">Password:</span>
                    <span class="credential-value">{{ $password }}</span>
                </div>
            </div>

            {{-- <div class="warning-box">
                <p>⚠️ <strong>Important:</strong> Please change your password after your first login for security purposes.</p>
            </div> --}}

            {{-- <div class="next-steps">
                <h3>🚀 Next Steps</h3>
                <ol>
                    <li>Click the login button below or visit our website</li>
                    <li>Use your email and temporary password to sign in</li>
                    <li>Update your password in your profile settings</li>
                    <li>Complete your profile information</li>
                </ol>
            </div> --}}

            <div style="text-align: center; margin: 30px 0;">
                <a href="{{ config('app.url') }}:8000/login" class="button">
                    Login to Your Account
                </a>
            </div>

            <p>If you have any questions or need assistance, please don't hesitate to contact our support team.</p>

            <p>Welcome aboard!</p>
            <p><strong>The Voyager Team</strong></p>
        </div>

        <div class="footer">
            <p>This email was sent from Voyager</p>
            <p>If you did not expect this email, please contact our support team immediately.</p>
        </div>
    </div>
</body>
</html>
