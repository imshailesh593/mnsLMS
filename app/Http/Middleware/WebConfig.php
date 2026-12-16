<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class WebConfig
{
    public function handle(Request $request, Closure $next): Response
    {
        try {
            config([
                'app.name' => get_settings('system_title') ?? 'Laravel',
                'app.timezone' => get_settings('timezone') ?? 'UTC',

                // SMTP configuration
                'mail.mailers.smtp.transport' => get_settings('protocol') ?? 'smtp',
                'mail.mailers.smtp.host' => get_settings('smtp_host') ?? 'localhost',
                'mail.mailers.smtp.port' => get_settings('smtp_port') ?? 587,
                'mail.mailers.smtp.encryption' => get_settings('smtp_crypto') ?? 'tls',
                'mail.mailers.smtp.username' => get_settings('smtp_user') ?? null,
                'mail.mailers.smtp.password' => get_settings('smtp_pass') ?? null,
                'mail.mailers.smtp.timeout' => null,
                'mail.mailers.smtp.local_domain' => $_SERVER['SERVER_NAME'] ?? 'localhost',
                'mail.from.name' => get_settings('system_title') ?? 'Laravel',
                'mail.from.address' => get_settings('smtp_from_email') ?? 'test@example.com',
            ]);
        } catch (\Exception $e) {
            // Fail silently (important for local dev)
        }

        return $next($request);
    }
}