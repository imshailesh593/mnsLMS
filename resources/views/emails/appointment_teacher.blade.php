@extends('emails.layout')
@section('title', 'New Appointment Booked')
@section('content')

<p style="margin:0 0 8px;color:#6b7280;font-size:13px;text-transform:uppercase;letter-spacing:1px;font-weight:600;">Appointment Notification</p>
<h2 style="margin:0 0 24px;color:#0f172a;font-size:22px;font-weight:700;">New Appointment Booked</h2>

<p style="margin:0 0 20px;color:#374151;font-size:15px;line-height:1.6;">
    Hello <strong>{{ $appointment->teacher_name }}</strong>,
</p>
<p style="margin:0 0 24px;color:#374151;font-size:15px;line-height:1.6;">
    A student has booked an appointment with you. Please review the details below.
</p>

<!-- Details Card -->
<table width="100%" cellpadding="0" cellspacing="0" style="background:#f8fafc;border:1px solid #e5e7eb;border-radius:8px;margin-bottom:28px;">
    <tr>
        <td style="padding:20px 24px;border-bottom:1px solid #e5e7eb;">
            <p style="margin:0;color:#6b7280;font-size:12px;text-transform:uppercase;letter-spacing:0.5px;">Student</p>
            <p style="margin:4px 0 0;color:#0f172a;font-size:15px;font-weight:600;">{{ $appointment->user_name }}</p>
        </td>
    </tr>
    <tr>
        <td style="padding:20px 24px;border-bottom:1px solid #e5e7eb;">
            <p style="margin:0;color:#6b7280;font-size:12px;text-transform:uppercase;letter-spacing:0.5px;">Reason</p>
            <p style="margin:4px 0 0;color:#0f172a;font-size:15px;">{{ $appointment->reason }}</p>
        </td>
    </tr>
    <tr>
        <td style="padding:20px 24px;border-bottom:1px solid #e5e7eb;">
            <p style="margin:0;color:#6b7280;font-size:12px;text-transform:uppercase;letter-spacing:0.5px;">Date</p>
            <p style="margin:4px 0 0;color:#0f172a;font-size:15px;font-weight:600;">{{ $appointment->meeting_date }}</p>
        </td>
    </tr>
    <tr>
        <td style="padding:20px 24px;">
            <p style="margin:0;color:#6b7280;font-size:12px;text-transform:uppercase;letter-spacing:0.5px;">Time</p>
            <p style="margin:4px 0 0;color:#0f172a;font-size:15px;font-weight:600;">{{ $appointment->meeting_time }} &ndash; {{ $appointment->meeting_time_end }}</p>
        </td>
    </tr>
</table>

<table width="100%" cellpadding="0" cellspacing="0">
    <tr>
        <td align="center">
            <a href="{{ config('app.url') }}/instructor/appointments" style="display:inline-block;background:linear-gradient(135deg,#0f766e,#14b8a6);color:#ffffff;text-decoration:none;padding:14px 32px;border-radius:6px;font-size:15px;font-weight:600;letter-spacing:0.3px;">
                View in Dashboard
            </a>
        </td>
    </tr>
</table>

@endsection
