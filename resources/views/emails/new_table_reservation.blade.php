<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>New Table Reservation</title>
</head>
<body style="margin:0; padding:0; background-color:#f1f5f9; font-family: Arial, Helvetica, sans-serif; color:#0f172a;">
    <table width="100%" cellpadding="0" cellspacing="0" style="padding: 28px 12px;">
        <tr>
            <td align="center">
                <table width="600" cellpadding="0" cellspacing="0" style="max-width:600px; width:100%; background:#ffffff; border-radius:14px; overflow:hidden; box-shadow:0 6px 24px rgba(15,23,42,0.08);">
                    <tr>
                        <td style="background:#0f172a; padding:24px 28px; color:#ffffff;">
                            <div style="font-size:12px; text-transform:uppercase; letter-spacing:1px; color:#fbbf24; font-weight:bold;">
                                Table Reservation Request
                            </div>
                            <h2 style="margin:6px 0 0 0; font-size:22px; color:#ffffff;">
                                {{ $restaurant->name }}
                            </h2>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:26px 28px;">
                            <p style="margin:0 0 16px 0; font-size:15px; color:#334155;">
                                You have received a new table reservation request (<strong>#{{ $reservation->reservation_code }}</strong>) with status <strong>{{ $reservation->status }}</strong>.
                            </p>

                            <table width="100%" cellpadding="8" cellspacing="0" style="border-collapse:collapse; background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; font-size:14px;">
                                <tr>
                                    <td style="border-bottom:1px solid #e2e8f0; color:#64748b; width:40%;">Customer Name</td>
                                    <td style="border-bottom:1px solid #e2e8f0; font-weight:bold;">{{ $reservation->customer_name }}</td>
                                </tr>
                                <tr>
                                    <td style="border-bottom:1px solid #e2e8f0; color:#64748b;">Phone Number</td>
                                    <td style="border-bottom:1px solid #e2e8f0; font-weight:bold;">{{ $reservation->customer_phone }}</td>
                                </tr>
                                <tr>
                                    <td style="border-bottom:1px solid #e2e8f0; color:#64748b;">Date</td>
                                    <td style="border-bottom:1px solid #e2e8f0; font-weight:bold;">{{ $reservation->reservation_date ? $reservation->reservation_date->format('d M Y') : '' }}</td>
                                </tr>
                                <tr>
                                    <td style="border-bottom:1px solid #e2e8f0; color:#64748b;">Preferred Time</td>
                                    <td style="border-bottom:1px solid #e2e8f0; font-weight:bold;">{{ $reservation->formatted_time }}</td>
                                </tr>
                                <tr>
                                    <td style="border-bottom:1px solid #e2e8f0; color:#64748b;">No. Of People</td>
                                    <td style="border-bottom:1px solid #e2e8f0; font-weight:bold;">{{ $reservation->guest_count }}</td>
                                </tr>
                                @if(!empty($reservation->special_message))
                                <tr>
                                    <td style="color:#64748b;">Special Message</td>
                                    <td>{{ $reservation->special_message }}</td>
                                </tr>
                                @endif
                            </table>

                            <div style="margin-top:24px; text-align:center;">
                                <a href="{{ route('restaurant.reservations.show', $reservation->id) }}"
                                   style="display:inline-block; background:#d97706; color:#ffffff; text-decoration:none; padding:12px 24px; border-radius:8px; font-weight:bold; font-size:14px;">
                                    Review &amp; Assign Table
                                </a>
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td style="background:#f8fafc; padding:14px 28px; font-size:12px; color:#64748b; text-align:center; border-top:1px solid #e2e8f0;">
                            {{ $restaurant->name }} &bull; Powered by Bill&amp;Bite
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
