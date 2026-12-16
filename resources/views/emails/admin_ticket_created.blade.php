@extends('emails.layout')
@section('title', 'New Support Ticket')
@section('content')

<p style="margin:0 0 8px;color:#6b7280;font-size:13px;text-transform:uppercase;letter-spacing:1px;font-weight:600;">Support</p>
<h2 style="margin:0 0 24px;color:#0f172a;font-size:22px;font-weight:700;">New Support Ticket Received</h2>

<p style="margin:0 0 24px;color:#374151;font-size:15px;line-height:1.6;">
    A user has submitted a new support ticket. Please review and respond as soon as possible.
</p>

<!-- Details Card -->
<table width="100%" cellpadding="0" cellspacing="0" style="background:#f8fafc;border:1px solid #e5e7eb;border-radius:8px;margin-bottom:28px;">
    <tr>
        <td style="padding:20px 24px;border-bottom:1px solid #e5e7eb;">
            <p style="margin:0;color:#6b7280;font-size:12px;text-transform:uppercase;letter-spacing:0.5px;">From</p>
            <p style="margin:4px 0 0;color:#0f172a;font-size:15px;font-weight:600;">{{ $ticket->name }}</p>
            <p style="margin:2px 0 0;color:#6b7280;font-size:13px;">{{ $ticket->email }}</p>
        </td>
    </tr>
    <tr>
        <td style="padding:20px 24px;border-bottom:1px solid #e5e7eb;">
            <p style="margin:0;color:#6b7280;font-size:12px;text-transform:uppercase;letter-spacing:0.5px;">Subject</p>
            <p style="margin:4px 0 0;color:#0f172a;font-size:15px;font-weight:600;">{{ $ticket->subject }}</p>
        </td>
    </tr>
    <tr>
        <td style="padding:20px 24px;">
            <p style="margin:0;color:#6b7280;font-size:12px;text-transform:uppercase;letter-spacing:0.5px;">Message</p>
            <p style="margin:8px 0 0;color:#374151;font-size:15px;line-height:1.6;white-space:pre-wrap;">{{ $ticket->message }}</p>
        </td>
    </tr>
</table>

<table width="100%" cellpadding="0" cellspacing="0">
    <tr>
        <td align="center">
            <a href="{{ config('app.url') }}/admin/support-tickets" style="display:inline-block;background:linear-gradient(135deg,#0f766e,#14b8a6);color:#ffffff;text-decoration:none;padding:14px 32px;border-radius:6px;font-size:15px;font-weight:600;letter-spacing:0.3px;">
                View Ticket
            </a>
        </td>
    </tr>
</table>

@endsection
