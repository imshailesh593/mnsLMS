<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', config('app.name'))</title>
</head>
<body style="margin:0;padding:0;background-color:#f4f6f9;font-family:'Helvetica Neue',Helvetica,Arial,sans-serif;">

    <table width="100%" cellpadding="0" cellspacing="0" style="background-color:#f4f6f9;padding:40px 0;">
        <tr>
            <td align="center">
                <table width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;">

                    <!-- Header -->
                    <tr>
                        <td align="center" style="background:linear-gradient(135deg,#0f766e,#14b8a6);padding:36px 40px;border-radius:10px 10px 0 0;">
                            <h1 style="margin:0;color:#ffffff;font-size:26px;font-weight:700;letter-spacing:1px;">
                                {{ config('app.name') }}
                            </h1>
                            <p style="margin:6px 0 0;color:rgba(255,255,255,0.8);font-size:13px;letter-spacing:0.5px;">
                                Rooted in Tradition, Ready for Tomorrow
                            </p>
                        </td>
                    </tr>

                    <!-- Body -->
                    <tr>
                        <td style="background:#ffffff;padding:40px;border-left:1px solid #e5e7eb;border-right:1px solid #e5e7eb;">
                            @yield('content')
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td align="center" style="background:#f8fafc;padding:24px 40px;border:1px solid #e5e7eb;border-top:none;border-radius:0 0 10px 10px;">
                            <p style="margin:0 0 6px;color:#6b7280;font-size:12px;">
                                This email was sent by <strong>{{ config('app.name') }}</strong>
                            </p>
                            <p style="margin:0;color:#9ca3af;font-size:11px;">
                                &copy; {{ date('Y') }} {{ config('app.name') }}. All rights reserved.
                                &nbsp;|&nbsp;
                                <a href="{{ config('app.url') }}" style="color:#14b8a6;text-decoration:none;">Visit Website</a>
                                &nbsp;|&nbsp;
                                <a href="mailto:{{ config('mail.from.address') }}" style="color:#14b8a6;text-decoration:none;">{{ config('mail.from.address') }}</a>
                            </p>
                        </td>
                    </tr>

                </table>
            </td>
        </tr>
    </table>

</body>
</html>
