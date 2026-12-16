# Security Baseline

No system is "unhackable". The goal is defence in depth so that a single flaw cannot lead to compromise, plus detection and recovery.

## Implemented in code (this repo)
- Server-side pricing, coupon and tax; client amounts ignored. Razorpay: signature + order/user/amount/currency binding, one-time payment ids, atomic claim shared by redirect and webhook, webhook amount check.
- Authorization: invoice ownership checks, quiz enrollment checks, API free-enroll limited to free courses, dynamic `modal/*` & `view/*` renderers restricted by role and namespace.
- Removed: eval-based zip updater (RCE), credentials-in-URL handoff, forced `APP_ENV=local`.
- Uploads: extension allowlist + non-executable `public/uploads/.htaccess`.
- Headers: nosniff, frame protection, referrer policy, permissions policy, HSTS (HTTPS).
- Sessions: encrypted, SameSite=Lax, Secure in production, 2h default lifetime.
- Rate limiting: login/register/reset (web + API), payment endpoints limiter defined.
- Mobile: credentials via POST body, TLS validation restored, base URL via `--dart-define`.
- Repo hygiene: `.env`, DB dumps, keystores gitignored; clean history; GitHub push protection enabled.

## Must be done on the server / ops (cannot be done in code)
1. Rotate every secret that ever lived in the old repo history: Gmail app password, DB root password, APP_KEY, Razorpay keys, Zoom keys.
2. Production `.env`: `APP_ENV=production`, `APP_DEBUG=false`, unique APP_KEY, `SESSION_SECURE_COOKIE=true`, non-root DB user with least privilege, DB not exposed publicly.
3. HTTPS only (TLS 1.2+), HSTS preload, Cloudflare (or similar) WAF + bot/DDoS protection, restrict admin panel by IP or VPN.
4. Run `composer audit`, `npm audit`, keep PHP/Laravel patched; enable Dependabot + secret scanning (already on).
5. Backups: encrypted nightly DB + uploads, offsite, tested restore. Separate disk/object storage with private buckets for audio/recordings.
6. Disable PHP functions not needed (exec, shell_exec, passthru, system), `open_basedir`, run PHP-FPM as unprivileged user, deploy via CI (no file-manager/FTP edits).
7. Monitoring: Sentry, fail2ban, log shipping, alerts on admin login, payment anomalies, 5xx spikes.

## Next code-hardening work (tracked in roadmap)
Admin 2FA (TOTP) + login alerts; password policy + breach check; email verification enforced on API signup; token abilities/expiry for Sanctum and removal of `auth_token` query param & plaintext `users.authToken`; CSP with nonces (needs inline-script cleanup of 67 `{!! !!}` views); audit log; per-route authorization policies for every `{id}` route (IDOR sweep of remaining controllers); signed/streamed media URLs; automated security tests in CI; third-party penetration test before launch.
