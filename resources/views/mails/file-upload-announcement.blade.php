<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document Upload Notification</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            color: #333333;
            background-color: #f5f5f5;
        }

        .email-container {
            max-width: 600px;
            margin: 0 auto;
            background-color: #ffffff;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px 20px;
            text-align: center;
        }

        .header h1 {
            font-size: 24px;
            margin-bottom: 10px;
            font-weight: 600;
        }

        .header p {
            font-size: 16px;
            opacity: 0.9;
        }

        .content {
            padding: 40px 30px;
        }

        .greeting {
            font-size: 18px;
            margin-bottom: 20px;
            color: #2c3e50;
        }

        .notice-box {
            background-color: #f8f9fa;
            border-left: 4px solid #007bff;
            padding: 20px;
            margin: 25px 0;
            border-radius: 4px;
        }

        .notice-title {
            font-size: 16px;
            font-weight: 600;
            color: #007bff;
            margin-bottom: 10px;
        }

        .notice-text {
            font-size: 14px;
            color: #6c757d;
            line-height: 1.5;
        }

        .file-info {
            background-color: #ffffff;
            border: 1px solid #e9ecef;
            border-radius: 8px;
            padding: 20px;
            margin: 25px 0;
        }

        .file-info h3 {
            color: #495057;
            margin-bottom: 15px;
            font-size: 16px;
        }

        .file-details {
            display: table;
            width: 100%;
        }

        .file-row {
            display: table-row;
        }

        .file-label, .file-value {
            display: table-cell;
            padding: 8px 0;
            vertical-align: top;
        }

        .file-label {
            font-weight: 600;
            color: #6c757d;
            width: 30%;
        }

        .file-value {
            color: #495057;
        }

        .cta-section {
            text-align: center;
            margin: 40px 0;
        }

        .cta-button {
            display: inline-block;
            background: linear-gradient(135deg, #000 0%, #000 100%);
            color: white !important;
            text-decoration: none;
            padding: 15px 35px;
            border-radius: 50px;
            font-size: 16px;
            font-weight: 600;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
            transition: all 0.3s ease;
        }

        .cta-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.6);
        }

        .footer {
            background-color: #f8f9fa;
            padding: 30px 20px;
            text-align: center;
            border-top: 1px solid #e9ecef;
        }

        .footer p {
            font-size: 14px;
            color: #6c757d;
            margin-bottom: 10px;
        }

        .footer .company-name {
            font-weight: 600;
            color: #495057;
        }

        @media (max-width: 600px) {
            .email-container {
                margin: 0;
                box-shadow: none;
            }

            .content {
                padding: 30px 20px;
            }

            .header {
                padding: 25px 20px;
            }

            .header h1 {
                font-size: 22px;
            }

            .cta-button {
                padding: 12px 30px;
                font-size: 15px;
            }
        }
    </style>
</head>
<body>
    <div class="email-container">
        <!-- Header -->
        <div class="header">
            <h1>📄 Document Upload Notification</h1>
            <p>A new document has been uploaded to your account</p>
        </div>

        <!-- Content -->
        <div class="content">
            <div class="greeting">
                Hello {{ $employee->name }},
            </div>

            <!-- Notice Box -->
            {{-- <div class="notice-box">
                <div class="notice-title">📋 Important Notice</div>
                <div class="notice-text">
                    We are pleased to inform you that your {{ ucfirst($slip->slip_type) }} slip for
                    <strong>{{ DateTime::createFromFormat('!m', $slip->month)->format('F') }} {{ $slip->year }}</strong>
                    has been successfully uploaded to your account. Please review this document at your earliest convenience.
                </div>
            </div> --}}

            <!-- File Information -->
            <div class="file-info">
                <h3>📁 Document Details</h3>
                <div class="file-details">
                    <div class="file-row">
                        <div class="file-label">File Name:</div>
                        <div class="file-value">{{ $slip->file_name }}</div>
                    </div>
                    {{-- <div class="file-row">
                        <div class="file-label">Document Type:</div>
                        <div class="file-value">{{ ucfirst($slip->slip_type) }} Slip</div>
                    </div> --}}
                    <div class="file-row">
                        <div class="file-label">Period:</div>
                        <div class="file-value">{{ DateTime::createFromFormat('!m', $slip->month)->format('F') }} {{ $slip->year }}</div>
                    </div>
                    <div class="file-row">
                        <div class="file-label">File Size:</div>
                        <div class="file-value">{{ $slip->file_size }}</div>
                    </div>
                    <div class="file-row">
                        <div class="file-label">Upload Date:</div>
                        <div class="file-value">{{ $slip->created_at->format('F j, Y \a\t g:i A') }}</div>
                    </div>
                </div>
            </div>

            <p style="font-size: 15px; color: #495057; margin-bottom: 30px;">
                To access and download your document, please click the button below to visit your accounting portal.
            </p>

            <!-- Call to Action Button -->
            <div class="cta-section">
                <a href="http://localhost:8000/accountings" class="cta-button">
                    🔍 View My Documents
                </a>
            </div>

            <p style="font-size: 14px; color: #6c757d; margin-top: 30px;">
                If you have any questions regarding this document or need assistance accessing your account,
                please don't hesitate to contact our HR department.
            </p>
        </div>

        <!-- Footer -->
        <div class="footer">
            <p class="company-name">Your Company Name</p>
            <p>This is an automated notification. Please do not reply to this email.</p>
            <p>If you need assistance, please contact our support team.</p>
        </div>
    </div>
</body>
</html>
