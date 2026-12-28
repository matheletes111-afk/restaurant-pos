<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $subjectLine }}</title>
</head>
<body style="margin:0; padding:0; background-color:#fff7ed; font-family:'Segoe UI', Arial, Helvetica, sans-serif; color:#0f172a;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#fff7ed; padding:28px 14px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:620px; background-color:#ffffff; border-radius:16px; overflow:hidden; border:1px solid #fed7aa; box-shadow:0 12px 30px rgba(194,65,12,0.10);">
                    <!-- Vibrant Gradient Header -->
                    <tr>
                        <td style="background:linear-gradient(135deg, #ea580c 0%, #c2410c 100%); background-color:#ea580c; padding:26px 28px; text-align:center;">
                            <img src="{{ $logoUrl }}" alt="Bill&amp;Bite" style="height:44px; max-width:170px; object-fit:contain; display:inline-block; background:#ffffff; padding:6px 12px; border-radius:10px; margin-bottom:12px;">
                            <div style="color:#ffedd5; font-size:11.5px; font-weight:700; text-transform:uppercase; letter-spacing:0.1em; margin-bottom:4px;">
                                Bill&amp;Bite Partner Update
                            </div>
                            <h1 style="margin:0; font-size:22px; line-height:1.3; font-weight:800; color:#ffffff;">
                                {{ $subjectLine }}
                            </h1>
                        </td>
                    </tr>

                    @if(!empty($imageUrl))
                    <!-- Optional Banner Image -->
                    <tr>
                        <td style="padding:18px 24px 0 24px;">
                            <img src="{{ $imageUrl }}" alt="Notification Visual" style="width:100%; max-height:280px; object-fit:cover; display:block; border-radius:12px; border:1px solid #e2e8f0;">
                        </td>
                    </tr>
                    @endif

                    <!-- Body -->
                    <tr>
                        <td style="padding:26px 28px;">
                            <p style="margin:0 0 14px 0; font-size:15px; color:#0f172a; font-weight:600;">
                                Dear {{ $restaurantName }},
                            </p>

                            <div style="font-size:14.5px; color:#334155; line-height:1.75; background-color:#fffbeb; border:1px solid #fde68a; border-radius:12px; padding:18px 20px; margin-bottom:22px;">
                                {!! nl2br(e($messageBody)) !!}
                            </div>

                            <div style="text-align:center;">
                                <a href="{{ url('/login') }}" style="display:inline-block; background-color:#0f172a; color:#ffffff; padding:12px 26px; border-radius:9999px; font-size:13.5px; font-weight:700; text-decoration:none;">
                                    Go to Your POS Panel &rarr;
                                </a>
                            </div>
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td style="background-color:#0f172a; padding:18px 28px; text-align:center; font-size:12px; color:#cbd5e1;">
                            <div style="font-weight:700; color:#ffffff; margin-bottom:4px;">Bill&amp;Bite Support</div>
                            <div>
                                Email: <a href="mailto:{{ $supportEmail }}" style="color:#fb923c; text-decoration:none; font-weight:600;">{{ $supportEmail }}</a>
                            </div>
                            <div style="margin-top:6px; font-size:11px; color:#94a3b8;">
                                Sent to {{ $recipientEmail }} &bull; &copy; {{ date('Y') }} Bill&amp;Bite
                            </div>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
