# Handoff for Antigravity (or any agent) – MNS LMS

Repo: github.com/imshailesh593/mnsLMS (branch `main`). Laravel 11 LMS (Academy LMS base) + Flutter student app in `mobile/student_app`.
Read first: `docs/AUDIT_AND_ROADMAP.md`, `docs/TEST_ENGINE_SPEC.md`, `docs/SECURITY.md`, `docs/MOBILE_API.md`.

## How to run things on this Windows machine (no PHP on PATH)
- PHP 8.2: `C:\Users\Dexter\.config\herd\bin\php82\php.exe` (startup warnings about redis/mongodb dlls are harmless; add `2>$null`).
- Tests: `& $php vendor/phpunit/phpunit/phpunit` -> currently 39 tests, all green (sqlite in-memory, minimal stand-in tables).
- PHP syntax lint without php: node + `php-parser` (see scratchpad) – not needed now that php exists.
- Flutter: `C:\flutter\bin\flutter.bat` exists but the mobile changes have NOT been compiled yet (`flutter pub get && flutter analyze` in `mobile/student_app`).
- No MySQL is running; real DB schema comes from `u118448904_sandipani.sql` (gitignored, local only). Migrations alone cannot build the legacy schema.

## Done
Phase 0 security fixes; mobile API gaps (verification, device trust, web-checkout handoff, signed media); test engine M1 (reading/listening objective types, timer, autosave, scoring, bands, series purchase) and M2 (writing + trainer marking, IELTS/OET rubrics).

## Not verified yet (do these first)
1. Run the runner in a real browser. A throwaway harness exists in the scratchpad (`...\scratchpad\e2e`): `setup.php` builds a sqlite DB + session cookie, `e2e.js` (puppeteer-core + Chrome) drives catalogue -> start -> answer -> autosave -> reload -> submit -> result. Serve with `php -S 127.0.0.1:8099 -t public public/index.php` with env DB_CONNECTION=sqlite, DB_DATABASE=<file>, APP_ENV=local, SESSION_DRIVER=file. Check JS console errors and screenshots.
2. Admin Blade pages (`resources/views/admin/exam/*`) have never been rendered inside `layouts.admin` against the real DB.
3. `php artisan migrate` on the real MySQL DB (new tables: mobile_devices, exam_*), then `db:seed --class=ExamSeeder`.
4. Razorpay test-mode purchase of a test series end to end (payment page may assume course-shaped payment_details).
5. Flutter: compile + analyze, fix errors in the screens touched (handoff/media/login/account removal).

## Next work (in order)
- M3 Speaking: mic permission check, recorder (MediaRecorder) + chunked upload to private storage, cue-card timers, marker audio playback + rubric (Fluency, Lexis, Grammar, Pronunciation).
- Re-mark requests; AI pre-score (Claude API) as optional "indicative" feedback with trainer sign-off.
- M4: OET listening/reading specifics, PTE item types (see spec section 1), full multi-skill tests with overall band (`BandConverter::ieltsOverall`).
- Admin point-and-click test builder (currently JSON import only).
- Flutter exam module (open the web runner via `/api/handoff`; add `type: exam` and `/m/exam/...` route, or build native).
- Security follow-ups: move `auth_token` query-string usage in the app to Authorization header; private storage + signed URLs for lesson videos/files (web player too); admin 2FA; CSP; IDOR sweep of remaining controllers; rotate all secrets that were in the old repo history.

## Rules we agreed
- Never commit `.env`, DB dumps, keystores (GitHub push protection is on). Clean history lives only in this repo.
- Prices/tax/coupons are always computed server-side. Answer keys never go to the browser before submit.
- Commit messages end with: `Co-Authored-By: Claude Sonnet 5.5 <noreply@anthropic.com>` when Claude wrote the change.
- The user wants commands run by the agent, not handed back to them.
