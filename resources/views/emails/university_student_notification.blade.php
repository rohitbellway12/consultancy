<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $notificationTitle }}</title>
    <style>
        body {
            margin: 0;
            padding: 0;
            background-color: #f1f5f9;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            color: #1e293b;
        }
        .msg-body p {
            margin: 0 0 12px 0;
            line-height: 1.7;
        }
        .msg-body p:last-child {
            margin-bottom: 0;
        }
        .msg-body h1, .msg-body h2, .msg-body h3, .msg-body h4 {
            margin: 0 0 10px 0;
            color: #0c1b33;
            font-weight: 800;
            line-height: 1.35;
        }
        .msg-body ul, .msg-body ol {
            margin: 8px 0 14px 20px;
            padding: 0;
        }
        .msg-body li {
            margin-bottom: 5px;
            line-height: 1.65;
        }
        .msg-body blockquote {
            margin: 10px 0;
            padding: 8px 14px;
            border-left: 3px solid #c59b27;
            background-color: #ffffff;
            color: #475569;
        }
        .msg-body a {
            color: #1d4ed8;
            text-decoration: underline;
        }
    </style>
</head>
<body style="margin: 0; padding: 0; background-color: #f1f5f9; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color: #1e293b;">
@php
    $trimmedBody = trim((string) $messageBody);
    $trimmedBody = preg_replace('/(<p>(&nbsp;|\s|<br\s*\/?>)*<\/p>\s*)+$/i', '', $trimmedBody) ?? $trimmedBody;
    $hasBlockHtml = preg_match('/<(p|div|ul|ol|li|h[1-6]|table|blockquote|br)\b/i', $trimmedBody) === 1;
    $formattedBody = $hasBlockHtml ? trim($trimmedBody) : nl2br(e($trimmedBody));
    $formattedBody = str_replace(
        ['<p>', '<ul>', '<ol>', '<li>'],
        [
            '<p style="margin: 0 0 12px 0; line-height: 1.7;">',
            '<ul style="margin: 8px 0 14px 20px; padding: 0;">',
            '<ol style="margin: 8px 0 14px 20px; padding: 0;">',
            '<li style="margin-bottom: 5px; line-height: 1.65;">',
        ],
        $formattedBody
    );
@endphp
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color: #f1f5f9; padding: 24px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="600" cellspacing="0" cellpadding="0" style="background-color: #ffffff; border-radius: 16px; overflow: hidden; border: 1px solid #e2e8f0; box-shadow: 0 4px 14px rgba(12, 27, 51, 0.06); max-width: 600px; width: 100%;">

                    <!-- Header -->
                    <tr>
                        <td style="background-color: #0c1b33; background: linear-gradient(135deg, #0c1b33 0%, #162e57 100%); padding: 26px 28px; border-bottom: 3px solid #c59b27; text-align: left;">
                            <div style="color: #c59b27; font-size: 11px; font-weight: 800; letter-spacing: 0.14em; text-transform: uppercase; margin-bottom: 6px;">
                                {{ $universityName }} &bull; Official Notice
                            </div>
                            <h1 style="margin: 0; color: #ffffff; font-size: 20px; font-weight: 800; line-height: 1.35;">
                                {{ $notificationTitle }}
                            </h1>
                        </td>
                    </tr>

                    <!-- Body Content -->
                    <tr>
                        <td style="padding: 28px;">
                            <p style="font-size: 15px; line-height: 1.6; margin: 0 0 18px 0; color: #0f172a;">
                                Dear <strong>{{ $studentName }}</strong>,
                            </p>

                            <div class="msg-body" style="background-color: #f8fafc; border: 1px solid #e2e8f0; border-left: 4px solid #0c1b33; padding: 18px 20px; border-radius: 10px; margin-bottom: 22px; font-size: 14px; line-height: 1.7; color: #1e293b; word-break: break-word;">
                                {!! $formattedBody !!}
                            </div>

                            @if($attachmentName)
                            <div style="padding: 12px 16px; background-color: #eff6ff; border: 1px solid #bfdbfe; border-radius: 8px; margin-bottom: 22px; font-size: 13px; color: #1e40af;">
                                <strong>Attached Document:</strong> {{ $attachmentName }} <span style="color: #3b82f6;">(Please check the email attachment)</span>
                            </div>
                            @endif

                            <p style="font-size: 13px; color: #64748b; line-height: 1.6; margin: 0 0 16px 0;">
                                If you have any questions regarding this notice, please contact the <strong>{{ $universityName }} Admissions Office</strong>.
                            </p>

                            <div style="font-size: 13px; color: #0c1b33; line-height: 1.5; border-top: 1px solid #f1f5f9; padding-top: 14px;">
                                <strong>Best regards,</strong><br>
                                <span style="color: #334155; font-weight: 600;">{{ $universityName }} &mdash; Admissions Directorate</span>
                            </div>
                        </td>
                    </tr>

                    <!-- Clean Institutional Footer -->
                    <tr>
                        <td style="background-color: #f8fafc; border-top: 1px solid #e2e8f0; padding: 18px 28px; text-align: center;">
                            <div style="font-size: 12px; font-weight: 700; color: #0c1b33; margin-bottom: 3px;">
                                REIAC  / {{ $universityName }}
                            </div>
                            <div style="font-size: 11px; color: #94a3b8; line-height: 1.5;">
                                Official Student Communication &bull; &copy; {{ date('Y') }} REIAC Global
                            </div>
                        </td>
                    </tr>

                </table>
            </td>
        </tr>
    </table>
</body>
</html>
