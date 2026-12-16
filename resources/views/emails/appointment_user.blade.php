@extends('emails.layout')
@section('title', 'Appointment Confirmed')
@section('content')

<p style="margin:0 0 8px;color:#6b7280;font-size:13px;text-transform:uppercase;letter-spacing:1px;font-weight:600;">Appointment Confirmation</p>
<h2 style="margin:0 0 24px;color:#0f172a;font-size:22px;font-weight:700;">Your Appointment is Confirmed</h2>

<p style="margin:0 0 20px;color:#374151;font-size:15px;line-height:1.6;">
    Dear <strong>{{ $appointment->user_name }}</strong>,
</p>
<p style="margin:0 0 24px;color:#374151;font-size:15px;line-height:1.6;">
    Your appointment with <strong>{{ $appointment->teacher_name }}</strong> has been successfully booked. Here is a summary of your session:
</p>

<!-- Details Card -->
<table width="100%" cellpadding="0" cellspacing="0" style="background:#f8fafc;border:1px solid #e5e7eb;border-radius:8px;margin-bottom:28px;">
    <tr>
        <td style="padding:20px 24px;border-bottom:1px solid #e5e7eb;">
            <p style="margin:0;color:#6b7280;font-size:12px;text-transform:uppercase;letter-spacing:0.5px;">Instructor</p>
            <p style="margin:4px 0 0;color:#0f172a;font-size:15px;font-weight:600;">{{ $appointment->teacher_name }}</p>
        </td>
    </tr>
    <tr>
        <td style="padding:20px 24px;border-bottom:1px solid #e5e7eb;">
            <p style="margin:0;color:#6b7280;font-size:12px;text-transform:uppercase;letter-spacing:0.5px;">Date</p>
            <p style="margin:4px 0 0;color:#0f172a;font-size:15px;font-weight:600;">{{ $appointment->meeting_date }}</p>
        </td>
    </tr>
    <tr>
        <td style="padding:20px 24px;border-bottom:1px solid #e5e7eb;">
            <p style="margin:0;color:#6b7280;font-size:12px;text-transform:uppercase;letter-spacing:0.5px;">Time</p>
            <p style="margin:4px 0 0;color:#0f172a;font-size:15px;font-weight:600;">{{ $appointment->meeting_time }} &ndash; {{ $appointment->meeting_time_end }}</p>
        </td>
    </tr>
    <tr>
        <td style="padding:20px 24px;">
            <p style="margin:0;color:#6b7280;font-size:12px;text-transform:uppercase;letter-spacing:0.5px;">Reason</p>
            <p style="margin:4px 0 0;color:#0f172a;font-size:15px;">{{ $appointment->reason }}</p>
        </td>
    </tr>
</table>

<p style="margin:0 0 28px;color:#374151;font-size:14px;line-height:1.6;">
    If you need to reschedule or have any questions, please contact your instructor through the platform or reach us at <a href="mailto:{{ config('mail.from.address') }}" style="color:#14b8a6;text-decoration:none;">{{ config('mail.from.address') }}</a>.
</p>

<table width="100%" cellpadding="0" cellspacing="0">
    <tr>
        <td align="center">
            <a href="{{ config('app.url') }}/student/appointments" style="display:inline-block;background:linear-gradient(135deg,#0f766e,#14b8a6);color:#ffffff;text-decoration:none;padding:14px 32px;border-radius:6px;font-size:15px;font-weight:600;letter-spacing:0.3px;">
                View My Appointments
            </a>
        </td>
    </tr>
</table>

@endsection
