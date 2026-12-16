# MNS Institute LMS – Audit, Gap Analysis & Roadmap

Scope: Laravel 11 web app (`d:\Projects\MNSLMS`) + Flutter student app (`D:\Projects\LMS\Flutter app\...\academy_app`).
Method: static read of payments, API, quiz, auth, bootstrap, routes, mobile providers. PHP/Flutter were not runnable in this environment, so nothing below was executed. Treat "confirmed by reading" as high confidence, "verify" as needs a runtime check. This is NOT an exhaustive audit of ~22k lines of controllers.

---
## 1. What the system is today
Academy LMS (Creative Item) base, customised. Existing features:
- Courses (sections, lessons: video/YouTube/Vimeo/doc/image/quiz), cart, wishlist, coupons, certificates, reviews, forum, blog, newsletter, support tickets, live classes (Zoom), bootcamps, team-training packages, tutor booking/schedules, offline payments, instructor payouts/sales reports, page builder, multi-language, multi-theme, device tracking.
- Gateways: Stripe, PayPal, Razorpay (+ webhook, added recently), Paytm, Paystack, Flutterwave.
- Roles: admin, instructor, student. Sanctum API for mobile (~45 endpoints).
- Quiz: only 3 question types (MCQ, fill-blanks, true/false), attached to a course lesson. Timer/duration columns exist but are not enforced.

## 2. Bugs found

### CRITICAL (fix before any real money or real students)
| # | Where | Problem |
|---|-------|---------|
| C1 | `Common_helper.php` `enroll_status()` | Calls `$enrolled->count()` on a model instance, which counts the whole enrollments table. A non-enrolled user gets `'valid'`. `PlayerController::course_player` relies on it, so any logged-in student can open any paid course player. (13 call sites) |
| C2 | `ApiController::free_course_enroll` / `enroll_free_course` | Never checks the course is free. Any user can enroll in any paid course with one GET. Also returns nothing when already enrolled. |
| C3 | `PurchaseController::payout` (checkout) | Amount, tax, coupon discount, and `items` come from the request (`$request->payable`, `tax`, `coupon_discount`). Client can pay ₹1 for a whole cart. Price must be recomputed server-side from DB. |
| C4 | `PaymentController::payment_success` + `Razorpay::payment_status` | Signature is verified, but not that the paid order == the session's order, nor that amount == `payable_amount`. A cheap paid order can be replayed against an expensive cart. The same payment can be replayed repeatedly (redirect flow never checks `pending_razorpay_orders.status`). |
| C5 | Redirect + webhook double fulfilment | Webhook marks `fulfilled` then enrolls; redirect path then also enrolls (no status check) -> duplicate `payment_histories` and enrollments. Use one idempotent `fulfil(order_id)` with a DB lock/unique key. |
| C6 | `bootstrap/app.php` | Hard-forces `APP_ENV=local`, and `.env` has `APP_DEBUG=true`. In production this leaks stack traces, DB creds, env. Remove override; set production/false. |
| C7 | `Updater.php` | Uploads a zip, extracts it into the web root and `eval()`s `step1_pre_checker.php`. Any admin compromise = RCE. Remove or disable on production. |
| C8 | `purchase_history_invoice/{id}` (MyCoursesController) | No ownership check: any user can read any invoice by incrementing id (name, email, amounts). `student\PurchaseController::invoice` has the same flaw. |
| C9 | Secrets | `.env` contains a Gmail SMTP app password, admin email, DB root creds; `u118448904_sandipani.sql` (production DB dump?) sits in the project root. Rotate the SMTP password, make sure neither is ever deployed/committed. |

### HIGH
- H1 Quiz grading (`student\QuizController::quiz_submit`): `$submitted_answers[$key]` is indexed by the order of `Question::whereIn(...)` results, not by question id -> answers can be graded against the wrong question. `json_decode` on a plain-string answer returns null -> `array_column(null)` TypeError. Retake check `$submit > $retake` is off by one. No enrollment check on submit/load; `load_questions` returns all questions + answer keys for any quiz id to any logged-in user (IDOR - verify in `questions.blade.php` whether `answer` is rendered).
- H2 Mobile auth: `/api/login` is GET-capable and the app sends `?email=..&password=..` in the URL (logged by servers/proxies). Token is also sent in URLs (`?auth_token=`), stored in plaintext in `users.authToken`, and the `web_redirect_to_buy_*` flow puts it in a path.
- H3 Mobile app disables TLS validation globally (`PostHttpOverrides` -> `badCertificateCallback = true`). Man-in-the-middle on all traffic including login and tokens. Remove.
- H4 `ApiController::payment`: if the token is invalid `resolveApiUser` returns null and `Auth::login(null)` throws a 500. Also session-logs-in from a GET with a token.
- H5 `PaymentController::webRedirectToPayFee`: accepts base64 `email:password:timestamp` in a URL, and the expiry check is wrong (`< 86400` with a date-only timestamp). Delete; use a one-time signed token.
- H6 `view/{path}` and `modal/{view_path}`: render any Blade view by user-supplied name with user-supplied variables (view enumeration/info disclosure, possible template-variable injection). Whitelist.
- H7 Razorpay webhook reads `env('RAZORPAY_WEBHOOK_SECRET')` – returns null after `php artisan config:cache`, so every webhook would 401. Use `config()`. Also uses `Auth::loginUsingId`/`logout` inside the webhook; refactor fulfilment to take a user id instead of the session.
- H8 `PurchaseCourse::purchase_course`: reuses one `$payment` array across items and gives each item the full cart `payable_amount` for revenue -> multi-course carts over-count revenue/instructor payout. `$items` undefined if the cart is empty. Gift flow lets you gift to any email (user enumeration).
- H9 `config/cors.php` allows `*` origins on `api/*` (acceptable for token auth but tighten to your domains).
- H10 `.env` `QUEUE_CONNECTION=sync`, `SESSION_DRIVER=file`, no cache driver: fine for dev, slow/unsafe for exam load (see section 5).

### MEDIUM / LOW
- Migrations are incomplete: `questions` migration creates only `id`+timestamps, `quizzes` has `integer(255)` columns. The real schema comes from the SQL dump, so a fresh `migrate` produces a broken DB. Need a baseline schema migration.
- `payment_histories` migration has uncommitted local edits; check against prod.
- `get_phrase()` does 2-3 DB queries per call and inserts rows on cache miss (page render N+1; and writes on GET). `get_settings()` does `count()` + `value()` (2 queries each) with no cache.
- `enroll_status` and others use `firstOrNew` patterns that mask "not found".
- 67 Blade files use `{!! !!}` – review each for user-supplied content (XSS).
- `webview` pages for lessons/quizzes in the mobile app point at API routes that do not exist (see section 4).
- No automated tests (only Laravel's default ExampleTest/Auth tests).
- Large leftover dirs: `test/` (a React build), `node_modules`, `EXAMPLES.html` in repo root; `public/build` partially modified.
- Mobile: 198 `print()` calls, `applicationId com.example.academy_app`, app label "Academy App", release signing from missing `key.properties`, default deep-link scheme `academybycreativeitem`, no iOS/Android permissions for mic/camera (needed for speaking tests).

## 3. Compatibility for IELTS / OET / PTE on this system
Short answer: the LMS side (selling, accounts, enrollment, payments, roles) is reusable; the **test engine is not**. The existing quiz is a lesson-level 3-type quiz and cannot deliver exam-format tests.

| Need | Present? |
|------|----------|
| Section-based timed exam (Listening 30m / Reading 60m / Writing 60m / Speaking 11-14m for IELTS; PTE 2h; OET sub-tests) | No - duration field not enforced, no sections/parts |
| Server-side timer, autosave, resume, no back-navigation, one-way sections | No |
| Question types: MCQ single/multi, T/F/NG, matching headings, sentence/summary/table completion, map/diagram labelling, short answer, form completion | Partial (MCQ, fill blanks, T/F only) |
| Audio player for Listening (play-once, no seek, audio files per section) | No |
| Passage/stimulus + question groups (Reading) | No |
| Writing tasks (essay, letter - OET referral letter, IELTS Task 1/2) with word counter | No |
| Speaking: audio recording/upload, cue cards, examiner review | No |
| PTE-specific: Read Aloud, Repeat Sentence, Describe Image, Re-tell Lecture, Answer Short Q, Summarize Spoken Text, Fill-blanks drag/drop, Re-order paragraphs, Highlight incorrect words, Write from dictation | None |
| Auto-scoring and band conversion (IELTS 0-9 raw->band tables, PTE 10-90 communicative scores, OET 0-500) | No |
| Human marking workflow (assign to trainer, rubric, feedback, re-mark) for Writing/Speaking | No |
| AI-assisted marking (optional) | No (OpenAI controller exists for content generation only) |
| Test series (bundle of mock tests, sell as a package, unlock schedule, leaderboard, analytics) | No (closest: courses + bootcamps) |
| Exam integrity (tab-switch detection, fullscreen, single session, no copy/paste) | No (device tracking exists for logins only) |
| Result report (per-section band, per-question review, time per question, strengths/weak areas) | No |
| Mobile support for the exam engine | No (app only opens lesson/quiz via webviews to missing endpoints) |

Recommendation: build the test engine as a **new module** (own tables, controllers, views, API), selling "Test Series" through the existing cart/payment/enrollment pipeline as a new product type (like bootcamps/team packages already are). Do not extend `lessons`/`quizzes`.

## 4. Mobile app compatibility (Flutter student app vs this backend)
- Stack: Flutter 3 / Dart 3.5, provider, http, sqflite (offline downloads), pod_player, youtube_player, vimeo, webview. 105 Dart files, 40 screens. Pure student app (browse, enroll free, my courses, wishlist, forum, live-class links, offline download, profile).
- `BASE_URL` is `http://10.0.2.2:8085` (emulator) - must be an https production URL; better a build-time flavour/`--dart-define`.
- **Endpoints the app calls that do not exist in `routes/api.php`** (these features are broken against this backend):
  `web_redirect_to_buy_course/{token}/{course}/{scheme}`, `web_redirect_to_buy_bundle/...` (**paid purchase is impossible from the app**), `lesson_mobile_web_view/{id}/{token}`, `quiz_mobile_web_view/{id}/{token}`, `zoom_mobile_web_view`, `new_login_confirmation/submit|resend` (device verification), `verify_email_address`, `resend_verification_code`, `add_questions_reply/{id}`, `my_bundle_course_details/{bundle}/{course}`, `account_disable/{token}` (backend route is POST `/account_disable` without path token).
- Backend `login` only allows role `student` and ignores device verification; the app UI expects a device-verification step.
- Purchases must go via webview to the web checkout. Google Play/App Store policies: digital courses sold in-app normally need IAP (Play Billing / StoreKit), unless you ship as a "reader"-style app, or qualify under the current external-payment rules for your region. Decide this early - it affects the whole app design. Razorpay-in-webview is acceptable for services/tests only in some cases; check current policy before launch.
- Cleartext/TLS: bad-certificate override (H3). Add certificate pinning optionally.
- No push notifications, no deep-link handler implementation beyond manifest scheme, no analytics/crash reporting, no tests, no localisation.
- Missing for tests: audio player/recorder, secure exam screen, timer, offline-safe autosave, result screens.
- App ids/branding/icons/splash still Creative Item defaults.

## 5. Razorpay on `subdomain.mnsinstitute...`
Already present: Razorpay model, checkout page, `pending_razorpay_orders` table, webhook with HMAC check. To finish:
1. Fix C3, C4, C5, H7 first. Server computes the price; one idempotent fulfilment routine used by both redirect and webhook; verify `order.amount == expected`, `order_id == session order`, status captured, unique `razorpay_payment_id`.
2. Keys: Admin -> payment gateways (live key/secret), set `RAZORPAY_WEBHOOK_SECRET` via config, whitelist the subdomain webhook URL `https://sub.domain/webhook/razorpay` in the Razorpay dashboard (events `payment.captured`, `payment.failed`, `order.paid`, `refund.processed`).
3. Currency INR, GST handling (tax invoices with GSTIN, HSN/SAC), refunds (API + admin UI), failed-payment UX, receipts by email (templates already redesigned).
4. Subdomain deploy: separate DB or shared with main site? Decide SSO vs separate accounts. Set `APP_URL`, `SESSION_DOMAIN`, trusted proxies, HTTPS-only cookies, `APP_ENV=production`, `APP_DEBUG=false`, queue worker + scheduler (cron), Redis for cache/session/queue, daily DB backups, log rotation.

## 6. Production readiness gaps (apart from bugs)
Install wizard and purchase-code remnants (routes `install/*` still registered; guarded only by a `storage/installed` file); no rate limiting on login/signup/forgot-password/API; no email verification enforced for API signup; no 2FA for admin; no audit log; no GDPR/data-export; Terms/Refund/Privacy pages need institute content (refund policy matters for Razorpay/Play compliance); file uploads served from `public/uploads` (video protection: signed URLs/DRM-lite via Vimeo private or HLS needed to stop piracy of paid content); support for large audio files (Listening) needs object storage (S3/Wasabi) and a CDN.

---
## 7. TODO LIST (ordered)

### Phase 0 – Stabilise & secure (1–2 weeks) – BLOCKER for launch
- [ ] C1 Fix `enroll_status()` (use `->first()` and null check); add unit test.
- [ ] C2 Block paid courses in `free_course_enroll`; return proper JSON statuses.
- [ ] C3 Recompute price/tax/coupon server-side in checkout; ignore client amounts.
- [ ] C4/C5 Single idempotent Razorpay fulfilment (verify order, amount, status, unique payment id, DB transaction + lock); refactor `PurchaseCourse` etc. to take `user_id` + payload instead of session.
- [ ] H7 Webhook secret via `config()`; add `order.paid`, `refund.*` handling; test with Razorpay test mode.
- [ ] C6 Remove env override in `bootstrap/app.php`; production `.env` (`APP_ENV=production`, `APP_DEBUG=false`).
- [ ] C7 Remove/guard Updater & install routes on production.
- [ ] C8 Ownership checks on invoices (+ audit every `/{id}` route for IDOR).
- [ ] C9 Rotate SMTP password; remove SQL dump from the working tree/deploy; keep secrets out of git.
- [ ] H6 Whitelist `view/` and `modal/` routes.
- [ ] H5 Delete `webRedirectToPayFee`; replace with signed one-time handoff token for mobile checkout.
- [ ] H1 Fix quiz grading bugs (until the new engine replaces it).
- [ ] Add rate limiting (`throttle`) on auth & API; tighten CORS.
- [ ] Baseline DB migration reproducing the real schema; seed script.
- [ ] Smoke-test suite (Pest/PHPUnit): auth, enroll, checkout, webhook, invoice access.

### Phase 1 – Razorpay + subdomain go-live (1 week, parallel)
- [ ] Provision subdomain, SSL, production server config (queue worker, scheduler, Redis, backups).
- [ ] Configure Razorpay live keys + webhook; end-to-end test purchase, failure, refund.
- [ ] GST invoice generation + refund workflow in admin.
- [ ] Branding, emails, legal pages for MNS Institute.

### Phase 2 – Test Engine (core new development, ~6–10 weeks)
Data model: `exam_types` (IELTS Academic/General, OET, PTE), `tests`, `test_sections`, `passages/audio assets`, `question_groups`, `questions` (typed JSON), `test_series` (+ items, price, validity), `attempts`, `attempt_answers`, `attempt_section_state`, `speaking_recordings`, `evaluations`, `band_tables`.
- [ ] Admin/instructor test builder (sections, passages, audio upload, question groups, answer keys, accepted variants, band conversion tables).
- [ ] Question types – IELTS: MCQ, T/F/NG, Y/N/NG, matching (headings/information/features), sentence/summary/note/table/flow-chart completion, short answer, map/diagram labelling, Task 1 & 2 writing. OET: Listening A/B/C, Reading A/B/C, Writing (case-notes -> letter), Speaking role-play. PTE: all 20 item types listed in section 3.
- [ ] Exam runtime: server-authoritative timer, autosave every N seconds, resume after disconnect, section lock, audio play-once, word counter, review screen, submit.
- [ ] Auto-scoring + band/scaled-score conversion; per-question result review.
- [ ] Writing/Speaking marking: assignment queue for trainers, rubric (IELTS 4 criteria, OET criteria, PTE enabling skills), feedback & re-marking; optional AI pre-score (Claude API) with trainer sign-off.
- [ ] Test Series product: bundle mocks, price/validity, scheduled unlock, free sample test, purchase via existing cart/Razorpay, enrollment entitlement table.
- [ ] Analytics: attempt history, score trend, section/skill weaknesses, time-per-question; admin reports; leaderboard (optional).
- [ ] Integrity: single active session, fullscreen/tab-switch logging, disable copy/paste, randomised order (option).
- [ ] Load test: 200–500 concurrent exam takers (Redis, DB indexes, audio via CDN).

### Phase 3 – Mobile apps (4–8 weeks, can overlap Phase 2 from week 3)
- [ ] Fix compatibility: implement the missing API endpoints (list in section 4) or remove the screens; token in headers only; POST login; remove TLS override; `--dart-define` base URL.
- [ ] New app id/branding/icons/splash, signing, Play/App Store accounts, privacy policy.
- [ ] Decide payment model (IAP vs web checkout) per store policy; implement.
- [ ] Exam module in app: test list, timer, audio player, recorder (mic permission), autosave/offline queue, results.
- [ ] Push notifications (FCM), deep links, crash reporting, analytics.
- [ ] Instructor/marker app or responsive web for trainers (optional).
- [ ] Widget/integration tests; release pipeline.

### Phase 4 – Hardening & launch
- [ ] Security review/pen-test of payment + exam flows; XSS pass on all `{!! !!}`.
- [ ] Content: author first full mock set for each exam; QA with real students.
- [ ] Monitoring (Sentry, uptime), backups restore test, runbook.

### Open decisions for you
1. Separate accounts on the subdomain or SSO with the main MNS site?
2. Human-marked Writing/Speaking only, or AI pre-marking + trainer review?
3. Mobile purchase: in-app purchase vs. web checkout (store policy).
4. Which exam variants first (IELTS Academic vs General, OET professions)? Do you already own licensed content or will tutors author it?
5. Hosting: VPS/cloud sizing and object storage for audio/video.
