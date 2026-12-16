@extends('emails.layout')
@section('title', 'New Course Pending Review')
@section('content')

<p style="margin:0 0 8px;color:#6b7280;font-size:13px;text-transform:uppercase;letter-spacing:1px;font-weight:600;">Admin Action Required</p>
<h2 style="margin:0 0 24px;color:#0f172a;font-size:22px;font-weight:700;">New Course Pending Review</h2>

<p style="margin:0 0 24px;color:#374151;font-size:15px;line-height:1.6;">
    An instructor has submitted a new course for approval. Please review and publish or reject it from the admin panel.
</p>

<!-- Details Card -->
<table width="100%" cellpadding="0" cellspacing="0" style="background:#f8fafc;border:1px solid #e5e7eb;border-radius:8px;margin-bottom:28px;">
    <tr>
        <td style="padding:20px 24px;border-bottom:1px solid #e5e7eb;">
            <p style="margin:0;color:#6b7280;font-size:12px;text-transform:uppercase;letter-spacing:0.5px;">Instructor</p>
            <p style="margin:4px 0 0;color:#0f172a;font-size:15px;font-weight:600;">{{ $user->name }}</p>
            <p style="margin:2px 0 0;color:#6b7280;font-size:13px;">{{ $user->email }}</p>
        </td>
    </tr>
    <tr>
        <td style="padding:20px 24px;border-bottom:1px solid #e5e7eb;">
            <p style="margin:0;color:#6b7280;font-size:12px;text-transform:uppercase;letter-spacing:0.5px;">Course Title</p>
            <p style="margin:4px 0 0;color:#0f172a;font-size:15px;font-weight:600;">{{ $course->title }}</p>
        </td>
    </tr>
    <tr>
        <td style="padding:20px 24px;border-bottom:1px solid #e5e7eb;">
            <p style="margin:0;color:#6b7280;font-size:12px;text-transform:uppercase;letter-spacing:0.5px;">Course Type</p>
            <p style="margin:4px 0 0;color:#0f172a;font-size:15px;">{{ ucfirst($course->course_type) }}</p>
        </td>
    </tr>
    <tr>
        <td style="padding:20px 24px;border-bottom:1px solid #e5e7eb;">
            <p style="margin:0;color:#6b7280;font-size:12px;text-transform:uppercase;letter-spacing:0.5px;">Price</p>
            <p style="margin:4px 0 0;color:#0f172a;font-size:15px;font-weight:600;">
                {{ $course->is_paid ? $course->price : 'Free' }}
            </p>
        </td>
    </tr>
    <tr>
        <td style="padding:20px 24px;">
            <p style="margin:0;color:#6b7280;font-size:12px;text-transform:uppercase;letter-spacing:0.5px;">Status</p>
            <span style="display:inline-block;margin-top:4px;background:#fef9c3;color:#92400e;padding:4px 12px;border-radius:20px;font-size:13px;font-weight:600;">Pending Approval</span>
        </td>
    </tr>
</table>

<table width="100%" cellpadding="0" cellspacing="0">
    <tr>
        <td align="center">
            <a href="{{ url('/admin/courses/edit/'.$course->id) }}" style="display:inline-block;background:linear-gradient(135deg,#0f766e,#14b8a6);color:#ffffff;text-decoration:none;padding:14px 32px;border-radius:6px;font-size:15px;font-weight:600;letter-spacing:0.3px;">
                Review Course
            </a>
        </td>
    </tr>
</table>

@endsection
