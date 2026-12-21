# ClassPlus → MNS LMS migration plan

Status: **APPROVED ("move ahead"). Built on branch `feature/classplus-import`, local database only.**

## Decisions made after the plan was reviewed (these override the sections below)
1. **Resold courses are not imported** (17 courses), and nothing inside them: no folders (3,414), videos (6,843), documents (2,407), tests (12,059) or enrolments. This replaces D1.
2. **The 12,059 resold tests are not imported and not archived.** There is no `classplus_test_items` table. This replaces D4.
3. **All 269 students are imported, including the 65 without an email.** They get an account with their name and number, and a placeholder `cp<student_id>@students.invalid` email (flagged in `users.classplus_placeholder_email = 1`). The owner will decide later how they log in. This replaces D3.
4. **Only videos with a YouTube link are imported** (629). The 531 own ClassPlus-hosted videos are not imported, and no empty sections are created for them.
5. D2 (exam engine for tests), D5 (PHPUnit, not Pest) and D6 (batch container courses) stay as planned.

Source: `F:\Classplus` (read-only), `IMPORT__classplus_export_v2.json` (ClassPlus org 827984, exported 2026-12-19).
Target: this repo, branch `mns-main` → work branch `feature/classplus-import`. LOCAL database only. No production access, no deploy.

## 0. Differences from the brief (please read)

| Brief says | Reality in this repo | What I will do |
|---|---|---|
| Filament admin | Not Filament. This is the Academy LMS (Laravel 11, Blade admin/instructor panels). | Verify in the existing Blade admin (Courses > curriculum, Mock Tests). No Filament work. |
| Pest tests | Pest is not installed; the 85 existing tests are PHPUnit. | Write PHPUnit tests (same style as `tests/Feature/*`). Pest only if you approve adding `pestphp/pest` (well known). |
| Local DB | `.env` points at MySQL `sandipani` on 127.0.0.1:3306; Docker (`mns-maria`) is currently not running. | At "go" I start whichever local DB holds the MNS data, confirm it is local, dump it to `storage/backups/`, and only then import. |
| Export file names | Files are `IMPORT__<table>.csv` / `IMPORT__classplus_export_v2.json` (double underscore). Some data values are strings, not numbers. | Importer reads the JSON and casts types. |

## 1. What is in the export (verified by reading it)

| Table | Rows | Notes (checked, not assumed) |
|---|---|---|
| courses | 51 | 28+6 own-published/unpublished, 17 resold courses. Expiry codes confirmed against real enrolments: `expiry_type` 1 = days, 2 = months, 3 = years, `is_lifetime`=1 → no expiry. |
| folders | 3,767 | Depth 1..9. Only 2,061 hold items directly. 47 paths exceed 250 chars (max 286). One folder id referenced by 82 items is missing from `folders`. |
| videos | 8,003 | 7,374 ClassPlus-hosted (url empty): 6,843 resold + 531 own. 629 batch YouTube (all own). Brief says 585 own / 6,858 resold; **the export actually has 531 own / 6,843 resold** (the brief's numbers are the panel counters). I trust the rows. |
| documents | 3,425 | 2,448 downloaded (all 2,448 files exist on disk, checked), 868 locked resold, 109 unclear. 1,440 of the downloaded files are resold content, 978 own, 30 batch. |
| tests | 12,390 | 12,325 course items + 65 Test Portal. Only 314 items have questions, which are 121 distinct tests (several items point to one test). 12,059 are resold with no questions (name only). |
| questions | 3,798 | multiple_choice 3,704, fill_ups 56, comprehension 20 (paragraph only, no options), integer 13, true_false 5. 56 questions contain `<img>`. |
| options | 14,841 | Exactly one correct option for 3,778 questions; 20 (the comprehension ones) have none. |
| results | 480 | 121 tests have questions; results cover 101 of them. 259 of 480 rows belong to students in `students`; 221 rows reference students not in the export. |
| students | 269 | All have a mobile (268 × 12 digits with 91, 1 × 11). 204 have an email, **65 have none**. No duplicate mobile or email. No passwords. |
| batches | 38 | Only 3 link to a course. |
| enrolments (batch) | 60 | |
| course_enrolments | 37 | 7 courses. Some have expiry about 30 years out (10,958 days) → treated as lifetime. |
| unmatched_files | 195 | Files on disk not matched to a row. |

## 2. How the LMS stores things (read from migrations/models/controllers)

- `courses` (title, slug, user_id, category_id, price, discount_flag, discounted_price, is_paid, status, thumbnail, description…).
- `sections` (course_id, title, sort) — **single level, no nesting**.
- `lessons` (course_id, section_id, title, lesson_type, video_type, lesson_src, duration, attachment, attachment_type, is_free, sort, status, description). Lesson types in use: `text`, `video-url` (YouTube/Vimeo provider), `html5`, `document_type`, `image`, `iframe`, `google_drive`, `system-video`, `quiz`.
- Legacy quiz: a `lessons` row with `lesson_type=quiz` + `questions` (quiz_id=lesson id, type mcq/fill_blanks/true_false, `answer` JSON, `options` JSON) + `quiz_submissions` (correct/wrong id lists). No marks, no explanation, no timer, no score.
- Exam engine (ours): `exam_types → exam_tests → exam_sections → exam_parts → exam_groups → exam_questions` (with `marks`, `explanation`, `answer` JSON, `options` JSON) and `exam_attempts` (raw_score, max_score, band, result JSON, user_id). Imports through `TestImporter` as draft.
- `users` (role, email UNIQUE NOT NULL, name, phone, password, status, email_verified_at). Students = role `student`.
- `enrollments` (user_id, course_id, enrollment_type, entry_date, expiry_date). `payment_histories` (user_id, course_id, payment_type, amount, transaction_id, invoice…).
- `batches` (course-scheduled cohorts: batch, course_id, start, end, number_od_students…). A batch **requires** a course.
- Files: lesson attachments go to `public/uploads/lesson_file/attachment/` through `FileUploader`; exam audio in `storage/app/exam_audio/` (git-ignored). Export is 5.9 GB; D: has ~106 GB free.

## 3. Mapping

### 3.1 Courses (51) → `courses`
| ClassPlus | LMS | Rule |
|---|---|---|
| course_id | `classplus_id` (new) | idempotency key |
| name | title; slug = slugify(name) + `-` + course_id (unique) | |
| description | description (+ short_description = first 200 chars, stripped) | |
| final_price / price / discount | price = price; discounted_price = final_price; discount_flag = 1 when discount>0 or final<price; is_paid = price>0 | |
| image_url | thumbnail: downloaded into `public/uploads/course-thumbnail/` if reachable, else left empty + logged | image is a ClassPlus CDN link; download is best effort |
| is_published & is_active | status: `active` only if own course and published; **resold courses → `draft`** | see decision D1 |
| is_resold_course | `classplus_resold` (new, bool) | flag kept as asked |
| user_id | the admin user (lowest admin id) | override via `--instructor=ID` |
| level / language / category | `beginner` / `English` / Uncategorized (created if absent, no existing change) | assumption |
| expiry_type + expiry_value | stored on course as `classplus_expiry_*` (new) and used to compute enrolment expiry | 1 days, 2 months, 3 years |

### 3.2 Folder tree → `sections` (the LMS has one level)
The tree is flattened. **One section per folder that has items directly in it**, titled with the full path joined by " › ", ordered by depth-first tree order (`sort_order` then name). Reason: preserves order and context for 9-level trees without changing the player. Titles longer than 250 chars are shortened in the middle with `…`; full path kept in new `sections.classplus_path`. Empty folders (about 1,700 of them) are skipped (no empty sections) but their count is reported. Items in the one missing folder go to a section "Unsorted (missing folder)". Alternatives (nested sections) would need player changes, which I have not assumed.

### 3.3 Videos (8,003) → `lessons`
- 629 batch YouTube videos: `lesson_type=video-url`, `video_type=youtube`, `lesson_src` = the `youtu.be` link, duration = `duration` (HH:MM:SS), status 1, playable.
- 7,374 course videos (jw-hosted, no URL): `lesson_type=video-url`, `lesson_src` empty, **`status=0` (hidden from students)**, new `classplus_source_status = pending_reupload`, `classplus_is_resold` kept. Own 531 vs resold 6,843 reported separately. Metadata kept: title, description, duration, folder, order, thumbnail URL.
- is_free = 0.

### 3.4 Documents (3,425) → `lessons`
- 2,448 downloaded: `lesson_type=document_type`, file copied to `public/uploads/lesson_file/attachment/<classplus_id>_<safe name>.<ext>` (name sanitised, Unicode kept in the title only, long Windows paths handled with the `\\?\` prefix), `attachment_type` = pdf/jpeg/png/zip/doc. Idempotent (skip if the same size exists).
- 868 locked resold: `lesson_type=text` placeholder lesson with `classplus_source_status = file_not_available`, `status=0`, no file.
- 109 unclear: lesson record with `file_not_available`; if a unique match exists in `unmatched_files` by course + similar name I link it, otherwise left for manual match (list in the report).
- 195 unmatched files: not imported, listed in the report.
- 30 batch documents: same as above, in the batch container course (3.8).

### 3.5 Tests, questions, options, results — decision D2 (recommend A)
**Option A (recommended): exam engine.** The 121 tests that have questions become `exam_tests` (draft) under a new exam type `classplus` ("ClassPlus imports"). Test → one section per ClassPlus `section_id`; question types:

| ClassPlus | Engine qtype |
|---|---|
| multiple_choice | `mcq_single` (options A–D, answer = correct label) |
| true_false | `mcq_single` with True/False |
| fill_ups | `completion` (answer = option_A text) |
| integer | `short_answer` (answer = option_A text) |
| comprehension | paragraph becomes the part passage; questions with no options are skipped and counted |

`positive_marks` → marks, `solution_text` → explanation, question HTML/paragraph kept. Questions with `<img>` keep the ClassPlus image URL (hot-linked; flagged in report because those links may expire).
Results (480): 259 for known students become **submitted `exam_attempts`** (raw_score, max_score, `result` JSON with rank/grade/accuracy/time; no per-answer data exists); 221 for students not in the export are skipped and logged. Attempts are marked with `classplus_id`, mode `exam`, started/submitted = the test date if known, else import time.

**Option B: legacy quiz lessons** inside the course tree (mcq/true_false/fill_blanks). They sit in the player, but have no marks, explanation, timer or score, and can't take the 480 results. Needs extra columns on `questions`.

Course-folder tests with no questions (12,076, of which 12,059 resold): **not turned into lessons** (12k empty entries would swamp the curriculum). They are stored as metadata in a new archive table `classplus_test_items` (course, folder path, name, is_resold) and counted in the report. Say so if you want them as lessons anyway.

Course-folder tests that do have questions (244 items → mapped tests) get a lesson `lesson_type=text` that links to `/exams/<slug>` so the course tree still shows them (assumption).

### 3.6 Students (269) → `users`
Match order: phone (last 10 digits against `users.phone`), then email (case-insensitive). Match → link (`classplus_id` set, nothing else touched). No match → create:
- role `student`, status 1, name as-is (Unicode), phone = last 10 digits… stored with country code as in the LMS data, `email_verified_at` = null.
- Email: real email if present; **for the 65 without one, a placeholder `cp<student_id>@students.invalid`** (`.invalid` can never receive mail). Needed because `users.email` is NOT NULL UNIQUE.
- Password: a random 64-char value, hashed (unusable). **No password invented.** Students sign in by "Forgot password" (needs a real email) — for the 65 placeholder accounts there is no way to reset; **decision D3** (OTP login does not exist in this LMS today).
- Mail/notifications: command forces `MAIL_MAILER=array`, `QUEUE_CONNECTION=sync` + `Notification::fake`-style guard, and creates users directly with the query builder (no registered/verified events).

### 3.7 Batches (38), batch enrolments (60)
The LMS `batches` table needs a course. Plan: each ClassPlus batch becomes (a) a **container course** titled `[Batch] <name>` (draft, own, free/priced 0) holding its 629 YouTube videos and 30 docs as sections/lessons (path-based), and (b) a `batches` row (`batch`=name, `course_id`, start = created_at, number_od_students). For the 3 batches linked to a course I use that mapped course instead of a container. The 60 batch enrolments become `enrollments` (lifetime) in the container/mapped course. Archived batches (`is_archived=1`) are imported with the course in draft.

### 3.8 Course enrolments (37) → `enrollments` + `payment_histories`
- enrollments: user = matched/created student, course = mapped course, `entry_date` = buy_date, `expiry_date` = expiry_date, or NULL when lifetime/over 25 years out; `enrollment_type` = `paid` if amount_paid>0 else `free`.
- `is_active=0` / `is_access_revoked=1` / expired rows are still imported (history) with expiry in the past, so access does not appear; revoked ones keep `classplus_status=revoked`. Visible in report.
- payment_histories: one row per enrolment with amount>0: `payment_type=classplus`, `amount`, `transaction_id`=order_id, `invoice`=receipt_url. Amounts such as 1.03 are imported as exported (likely test payments; flagged). No revenue split is invented (admin_revenue = amount).

## 4. Schema changes (additive only, no drops/alters of existing columns)

One migration per concern, all `Schema::hasColumn`-guarded:
- `classplus_id` (nullable string, unique where it applies) on: `courses`, `sections`, `lessons`, `users`, `enrollments`, `payment_histories`, `batches`, `exam_tests`, `exam_questions`, `exam_attempts`.
- `courses`: `classplus_resold` bool, `classplus_expiry_type`/`classplus_expiry_value`.
- `lessons`: `classplus_is_resold` bool, `classplus_source_status` string (`ok`, `pending_reupload`, `file_not_available`), `classplus_thumbnail` string.
- `sections`: `classplus_path` text.
- `enrollments`: `classplus_status` string.
- New table `classplus_test_items` (classplus_id unique, course_id, folder_path, name, is_resold, is_own, created_at).
- One `exam_types` row with code `classplus`.
- New table `classplus_import_log` is **not** needed: the log is `storage/logs/classplus-import.log`.
Nothing existing is modified, so the production DB is never touched by the migrations unless you deploy later.

## 5. The importer

`php artisan classplus:import {--path=F:\Classplus} {--dry-run} {--only=table} {--fresh-local}`
- Order: courses → sections (folders) → videos → documents → tests → questions → options → students → batches → enrolments → course_enrolments → results.
- A DB transaction per table, chunked (500), progress bars, log to `storage/logs/classplus-import.log`, bad rows skipped and logged, never fatal.
- Idempotent: updateOrCreate on `classplus_id`; running twice yields the same counts.
- `--fresh-local` only works when `DB_HOST` is 127.0.0.1/localhost and `APP_ENV=local`; it removes only rows that carry a `classplus_id` (never other data). It refuses otherwise. **It does not run unless you ask for it.**
- Safety: refuses to run if `DB_HOST` is not local or the DB name matches the production one; never sends mail/notifications.

## 6. Tests (PHPUnit, SQLite like the existing suite)
Fixture JSON with a few rows of each table (incl. Marathi/Hindi names and a long Windows path). Tests: counts per table; tree/section order; jw videos flagged `pending_reupload` and hidden; YouTube lessons playable; locked docs flagged and fileless; 3 documents copied; students matched by phone then email and never duplicated; the placeholder email; no notifications/mail sent; idempotency (two runs equal); Unicode round-trip; results mapped to attempts; unknown student rows skipped. Full suite run before commit.

## 7. Run and verify (after tests pass)
1. `mysqldump` of the local DB to `storage/backups/`.
2. `--dry-run` (prints expected vs would-create/skipped).
3. Real import on LOCAL only.
4. `IMPORT_REPORT.md` with: expected vs imported vs skipped per table (reasons), courses with content counts, documents copied/missing, videos needing re-upload (own 531 vs resold 6,843, separately), students created vs matched.
5. Open a few courses (curriculum tree, a YouTube lesson, a PDF, a test) in the existing admin and student player and screenshot.

## 8. Decisions I need from you (defaults used if you just say "go")

| # | Question | Default |
|---|---|---|
| D1 | **Resold content:** 1,440 downloaded PDFs and 6,843 videos are other creators' licensed material. Showing it to students may breach that licence. | Import everything but keep all resold items hidden (`status=0`, resold courses in `draft`); nothing resold is visible until you decide. |
| D2 | Tests as exam-engine tests (A) or legacy quiz lessons (B)? | **A** |
| D3 | 65 students have no email; no OTP login in this LMS. | Placeholder `@students.invalid` email; they need an admin to set a real email, or we build OTP login later. |
| D4 | The 12,059 name-only resold tests. | Archive table only, not lessons. |
| D5 | Add Pest, or keep PHPUnit? | PHPUnit |
| D6 | Batch containers: separate draft course per batch, as in 3.7. | Yes |

## 9. Assumptions (also noted inline)
- `expiry_type` 1/2/3 = days/months/years (verified against 25+ enrolments; 6 months → ~182 days, 1 year → 365).
- Enrolment expiry beyond ~25 years = lifetime.
- Trust exported rows, not ClassPlus counters (so own videos are 531, not 585).
- Student phone key = last 10 digits.
- Course instructor = admin user.
- Images in questions stay as external ClassPlus links.
- 221 results of students absent from the export are skipped (no user to attach to).
- Credentials (`credentials.md`), `.env`, DB dumps and the export folder are never committed; `storage/backups/` and imported files stay out of git.

## 10. Not in scope / needs you later
- Re-hosting the 531 own videos (needs original files; ClassPlus gives no download).
- Resold content licence decision (D1).
- Production deploy of any of this (will ask first, separately).
