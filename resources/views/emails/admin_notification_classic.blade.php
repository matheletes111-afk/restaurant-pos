<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $subjectLine }}</title>
</head>
<body style="margin:0; padding:0; background-color:#f1f5f9; font-family:'Segoe UI', Arial, Helvetica, sans-serif; color:#0f172a;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#f1f5f9; padding:28px 14px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:620px; background-color:#ffffff; border-radius:14px; overflow:hidden; border:1px solid #cbd5e1; box-shadow:0 8px 24px rgba(15,23,42,0.08);">
                    <!-- Header -->
                    <tr>
                        <td style="background-color:#0f172a; padding:24px 28px; border-bottom:3px solid #ea580c;">
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0">
                                <tr>
                                    <td align="left" valign="middle">
                                        <img src="{{ $logoUrl }}" alt="Bill&amp;Bite" style="height:40px; max-width:160px; object-fit:contain; display:block; background:#ffffff; padding:5px 10px; border-radius:8px;">
                                    </td>
                                    <td align="right" valign="middle" style="color:#cbd5e1; font-size:12px;">
                                        <div style="color:#ffffff; font-weight:700; font-size:13px;">Bill&amp;Bite POS</div>
                                        <a href="mailto:{{ $supportEmail }}" style="color:#fb923c; text-decoration:none; font-size:12px;">{{ $supportEmail }}</a>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    @if(!empty($imageUrl))
                    <!-- Optional Banner Image -->
                    <tr>
                        <td style="padding:0; background-color:#f8fafc; border-bottom:1px solid #e2e8f0;">
                            <img src="{{ $imageUrl }}" alt="Notification Banner" style="width:100%; max-height:280px; object-fit:cover; display:block;">
                        </td>
                    </tr>
                    @endif

                    <!-- Body -->
                    <tr>
                        <td style="padding:30px 28px;">
                            <div style="font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:0.08em; color:#c2410c; margin-bottom:8px;">
                                Official Admin Notification
                            </div>
                            <h1 style="margin:0 0 18px 0; font-size:21px; line-height:1.3; font-weight:700; color:#0f172a;">
                                {{ $subjectLine }}
                            </h1>

                            <p style="margin:0 0 14px 0; font-size:14.5px; color:#334155; line-height:1.6;">
                                Hello <strong style="color:#0f172a;">{{ $restaurantName }}</strong>,
                            </p>

                            <div style="font-size:14.5px; color:#334155; line-height:1.7; background-color:#f8fafc; border-left:4px solid #0f172a; padding:16px 18px; border-radius:0 8px 8px 0; margin-bottom:22px;">
                                {!! nl2br(e($messageBody)) !!}
                            </div>

                            <table role="presentation" cellspacing="0" cellpadding="0">
                                <tr>
                                    <td style="border-radius:8px; background-color:#ea580c;">
                                        <a href="{{ url('/login') }}" style="display:inline-block; padding:11px 22px; font-size:13.5px; font-weight:700; color:#ffffff; text-decoration:none;">
                                            Open Restaurant Dashboard
                                        </a>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td style="background-color:#f8fafc; padding:18px 28px; border-top:1px solid #e2e8f0; text-align:center; font-size:12px; color:#64748b;">
                            <div style="margin-bottom:4px; font-weight:600; color:#334155;">Bill&amp;Bite Restaurant Management System</div>
                            <div>Need help? Contact us at <a href="mailto:{{ $supportEmail }}" style="color:#c2410c; text-decoration:none; font-weight:600;">{{ $supportEmail }}</a></div>
                            <div style="margin-top:6px; font-size:11px; color:#94a3b8;">&copy; {{ date('Y') }} Bill&amp;Bite. All rights reserved.</div>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
