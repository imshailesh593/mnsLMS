# Mobile API contract (student app)

Auth: `POST /api/login` {email, password, device_id} -> Sanctum token (hashed in DB, 30-day expiry, one token per device).
Send it as `Authorization: Bearer <token>` (legacy `auth_token` body/query param still accepted - migrate the app off query-string tokens).

| Endpoint | Purpose |
|---|---|
| POST /api/signup | Creates account; if `student_email_verification` setting is on, emails a 6-digit code (30 min) and returns `email_verification: enable` |
| POST /api/verify_email_address {email, verification_code} | Verifies email (5 tries) |
| POST /api/resend_verification_code {email} | Always generic response, 60 s cooldown |
| POST /api/login | New device (not first, not trusted) -> token has only the `device-pending` ability, `device_verification: needed-verification`, code emailed |
| POST /api/new_login_confirmation/submit {new_device_verification_code, auth_token} | Promotes the token to full access; max 3 trusted devices (oldest revoked) |
| POST /api/new_login_confirmation/resend | 60 s cooldown |
| POST /api/handoff {type: course\|lesson\|quiz\|file, id} | Returns a one-time (90 s) URL `/m/h/{nonce}` that logs the user into the website session and redirects: course -> cart/web checkout (Razorpay), lesson/quiz -> mobile web pages, file -> protected download |
| POST /api/media_link {lesson_id} | Signed 30-min URL to stream/download a system-hosted video; entitlement re-checked on every request |
| GET /api/sections?course_id= | Now requires enrollment (or free/own course); system video URLs are signed 6 h links |
| POST /api/add_questions_reply/{id} | Forum reply (enrolled users only) |
| POST /api/account_disable {account_password} | Disables account and revokes all tokens |
| Forum endpoints | All require auth + enrollment |

Purchases: web checkout only. App calls `/api/handoff` (type=course), opens the URL in the system browser; the user completes Razorpay on the website; enrollment is created by the verified redirect/webhook, and the app refreshes `my_courses` on resume.
Bundles: backend has no bundle feature (empty lists); purchase buttons show "not available". Test Series will replace this.

## Known limitations / follow-ups
- Legacy `auth_token` query-string usage across the app should move to the Authorization header (tokens end up in server logs otherwise).
- System-hosted lesson videos/attachments are still reachable by direct public URL; moving them to private storage + signed URLs also requires switching the web player to the same signed route.
- Flutter/PHP were not available in the build environment: none of the above has been compiled or run yet. Run `php artisan migrate` (adds `mobile_devices`), `flutter pub get && flutter analyze`, then smoke-test each flow.

## Mock tests in the app (IELTS / OET / PTE)

The "Mock Tests" tab (`lib/screens/mock_tests_screen.dart`) is native: it lists tests and test series from
`GET /api/exam_catalogue` (per-student lock state, resume attempt, best band, series price/ownership) with exam-type and
skill filters. Starting a test, resuming it, and buying a series open the website in `ExamWebScreen`
(`lib/screens/exam_web_screen.dart`) via one-time handoff links: `POST /api/handoff` with type `exam_test` (test page),
`exam_attempt` (resume runner), `exam_series` (server-priced checkout), `exams` (catalogue), `exam_result` (result page).
The web runner (timer, autosave, speaking recorder) and the Razorpay checkout stay on the website. The WebView is locked
to the site host (other links open externally).

Microphone (Speaking section):
- Android: `RECORD_AUDIO` is declared; `permission_handler` requests it at runtime when the page asks for the mic.
- iOS: `NSMicrophoneUsageDescription` is set. On the Mac, after `flutter pub get`, the generated `ios/Podfile`'s
  `post_install` must enable the permission macro, otherwise the mic request is silently denied:
  `config.build_settings['GCC_PREPROCESSOR_DEFINITIONS'] ||= ['$(inherited)', 'PERMISSION_MICROPHONE=1']`

No licence or purchase-code verification exists anywhere in the app or the API (`/api/addon_status` and the admin
"about" page are static local stubs with no outbound calls).

## Mock test results (native screens)

Bearer-token, read-only, owner-only (404 for other people's attempts, 409 while an attempt is still in progress so no
answer keys leak early):

- `GET /api/exam_results` — submitted attempts (newest first, max 100): id, title, exam, skill, mode, submitted_at,
  raw_score, max_score, band, marking (`none|pending|complete`).
- `GET /api/exam_results/{attempt}` — adds `sections`, `skill_bands`, `types`, `tasks` (writing/speaking: status,
  band, per-criterion scores, feedback, remark_status, can_remark — scores/feedback only once a trainer has marked) and
  `review` (your answer vs correct answer + explanation for auto-marked questions).
- `POST /api/handoff {type: "exam_result", id}` — one-time web link to the result page (used for "Request re-mark",
  which stays a web action: one re-mark per task).

App: Account → "Mock Test Results" (`lib/screens/exam_results_screen.dart`, models in `lib/providers/exam_results.dart`).
