<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>New Booking Created - Awaiting Approval</title>
</head>
<body style="margin:0;padding:40px 20px;background:#f4f6f9;font-family:Arial,Helvetica,sans-serif;color:#333333;">
    <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%"
        style="max-width:650px;margin:0 auto;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e5e7eb;box-shadow:0 8px 20px rgba(0,0,0,.08);">
        <!-- Header -->
        <tr>
            <td align="center" style="background:linear-gradient(135deg,#142132,#1e293b);padding:35px 20px;color:#ffffff;">
                <h1 style="margin:0;font-size:26px;font-weight:bold;">
                    🕋 New Booking Created
                </h1>
                <p style="margin:8px 0 0;font-size:15px;color:#C9A84C;font-weight:600;">
                    Awaiting Administrator Approval
                </p>
            </td>
        </tr>
        <!-- Body -->
        <tr>
            <td style="padding:30px;">
                <p style="margin:0 0 18px;font-size:15px;line-height:24px;">
                    A new booking has been created by <strong>{{ $companyName }}</strong>. Below are the booking details:
                </p>
                <table width="100%" cellpadding="0" cellspacing="0"
                    style="background:#f8f9fa;border:1px solid #e9ecef;border-radius:8px;padding:15px;font-size:14px;line-height:22px;">
                    <tr>
                        <td style="padding:8px 0;border-bottom:1px solid #eee;"><strong>Booking #:</strong></td>
                        <td style="padding:8px 0;border-bottom:1px solid #eee;color:#142132;font-weight:bold;">{{ $booking->booking_number }}</td>
                    </tr>
                    <tr>
                        <td style="padding:8px 0;border-bottom:1px solid #eee;"><strong>Company:</strong></td>
                        <td style="padding:8px 0;border-bottom:1px solid #eee;">{{ $companyName }}</td>
                    </tr>
                    <tr>
                        <td style="padding:8px 0;border-bottom:1px solid #eee;"><strong>Package:</strong></td>
                        <td style="padding:8px 0;border-bottom:1px solid #eee;">{{ $booking->package->name ?? 'Hajj Package' }} ({{ $booking->package->code ?? '-' }})</td>
                    </tr>
                    <tr>
                        <td style="padding:8px 0;border-bottom:1px solid #eee;"><strong>No. of Passengers:</strong></td>
                        <td style="padding:8px 0;border-bottom:1px solid #eee;">{{ $booking->no_of_pax ?? 1 }} Person(s)</td>
                    </tr>
                    <tr>
                        <td style="padding:8px 0;border-bottom:1px solid #eee;"><strong>Total Amount:</strong></td>
                        <td style="padding:8px 0;border-bottom:1px solid #eee;color:#16a34a;font-weight:bold;">PKR {{ number_format($booking->total_amount, 2) }}</td>
                    </tr>
                    <tr>
                        <td style="padding:8px 0;"><strong>Status:</strong></td>
                        <td style="padding:8px 0;"><span style="background:#fef3c7;color:#92400e;padding:4px 10px;border-radius:20px;font-size:12px;font-weight:bold;">PENDING APPROVAL</span></td>
                    </tr>
                </table>
                <div style="text-align:center;margin:30px 0 10px;">
                    <a href="{{ $url }}"
                        style="background:#142132;color:#ffffff;text-decoration:none;padding:12px 30px;border-radius:8px;font-size:15px;font-weight:bold;display:inline-block;">
                        Review & Approve Booking
                    </a>
                </div>
            </td>
        </tr>
        <!-- Footer -->
        <tr>
            <td align="center" style="padding:20px;background:#f8f9fa;border-top:1px solid #e9ecef;color:#6c757d;font-size:12px;">
                &copy; {{ date('Y') }} {{ config('app.name') }}. All Rights Reserved.
            </td>
        </tr>
    </table>
</body>
</html>