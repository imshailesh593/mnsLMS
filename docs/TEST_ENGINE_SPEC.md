# Test Engine Spec – IELTS / OET / PTE mock tests & test series

Goal: a computer-delivered mock-exam experience comparable to the practice platforms MNS referenced
(practise.satnamielts.com, ieltsonlinetests.com, tcyonline.com, gurully.com). All content, branding and
question banks are MNS's own – we replicate the *workflow and UX patterns* (split-screen reading, timed
sections, audio listening, recorded speaking, band reports), not their content or code.

## 1. Student experience
- Catalogue: Exam (IELTS Academic / General, OET, PTE Academic) -> Skill (Listening, Reading, Writing, Speaking, Full test) -> Test Series (bundle of N mocks) -> single mock.
- Free sample test + paid series (Razorpay, existing cart). Validity window per series (e.g. 90 days). Optional scheduled unlock (one mock per week).
- Exam runner (full-screen, distraction free):
  - Header: candidate name/ID, section name, **server-authoritative countdown**, question navigator (answered / flagged / unanswered), volume (Listening).
  - Reading: **split screen** (passage left, questions right), text highlight, notes, passage tabs (Part 1-3).
  - Listening: audio plays once, no seek/pause (exam mode) or full controls (practice mode), 10-min transfer time at the end, 4 sections.
  - Writing: Task 1/2 editor with live word count, minimum-word warning, autosave; OET letter with case-notes pane.
  - Speaking: browser/app mic check, Part 1/2(cue card + 1 min prep + 2 min talk)/3 recording, upload + playback; OET role-play cards; PTE item types with beep/recording windows.
  - PTE item types: Read Aloud, Repeat Sentence, Describe Image, Re-tell Lecture, Answer Short Question, Summarize Written Text, Essay, Summarize Spoken Text, MCQ (single/multiple), Fill in the Blanks (R&W and Reading, drag-drop), Re-order Paragraphs, Highlight Correct Summary / Incorrect Words, Select Missing Word, Write from Dictation.
  - Autosave every 10 s + on blur; resume after crash with remaining time preserved; one active attempt per user per test.
- Practice mode vs Exam mode (strict timers, no going back between sections).
- Results: raw score -> band/scaled score, per-skill band, per-question review with correct answers + explanations, time per question, accuracy by question type, history and trend chart, percentile vs other candidates, downloadable PDF score report.
- Writing/Speaking: submit for **trainer evaluation** (rubric per exam: IELTS TR/CC/LR/GRA & Fluency/Lexis/Grammar/Pronunciation; OET criteria; PTE enabling skills) with written + audio feedback, and optional **AI pre-score** shown as "indicative".

## 2. Admin / trainer experience
- Test builder: exam -> test -> section -> part/passage (rich text, images, audio file) -> question group (instruction text) -> questions.
- Question types: mcq_single, mcq_multi, tfng, ynng, matching_headings, matching_info, matching_features, sentence_completion, summary_completion (word bank or free), note/table/flow-chart completion, short_answer, map/diagram label, form completion, essay, letter, speaking_prompt, pte_* types. Each stores answer key + accepted variants + marks.
- Band tables per exam/skill (raw -> band), editable.
- Bulk import (CSV/JSON/DOCX template) for question banks; clone test; preview as student; versioning (published tests are immutable; edits create v+1).
- Marking console: queue of Writing/Speaking submissions, claim, rubric scoring, feedback, SLA/turnaround, re-mark requests, marker payouts (reuse instructor payout).
- Reports: sales per series, attempts, average band, question difficulty/discrimination, drop-off points.

## 3. Data model (new tables)
exam_types, tests, test_versions, test_sections, test_parts (passage/audio/prompt), question_groups, test_questions (type, payload JSON, answer JSON, marks),
band_tables, test_series, test_series_items, series_entitlements (user, series, valid_until, payment_id),
attempts (user, test_version, mode, started_at, server_deadline, status), attempt_section_states, attempt_answers (question_id, answer JSON, flagged, time_spent),
speaking_recordings (attempt_answer, storage path, duration), evaluations (attempt, marker, rubric JSON, band, feedback, audio_feedback), proctor_events.

## 4. Anti-cheating / integrity
Server-side timer & deadline enforcement; answers never sent to browser before submit; signed short-lived audio/stream URLs; single active session per attempt; fullscreen + tab-blur logging with admin flag; disable copy/paste/context-menu in exam mode; optional question/option shuffling; rate-limited autosave; submission idempotency.

## 5. Delivery plan
M1 (wk 1-2): schema, builder for Reading+Listening objective types, runner, auto-scoring, band tables, results page.
M2 (wk 3-4): Writing + trainer marking console; test series product + Razorpay entitlements.
M3 (wk 5-6): Speaking (recording/upload/storage), OET specifics, analytics.
M4 (wk 7-9): PTE item types (+ AI/auto-scoring where feasible), proctor events.
M5 (wk 10): API + Flutter exam module, load test, security review.

## 6. Status – M1 delivered (code complete, not yet run)
Done: schema (`exam_*` tables), JSON test importer (draft -> publish), question types `mcq_single mcq_multi tfng ynng matching completion short_answer`,
server-authoritative timer + autosave + resume, split-screen runner with navigator/flags, play-once private audio (signed stream), auto-scoring,
IELTS raw->band tables (editable), results review, test series (Razorpay web checkout, idempotent entitlements), admin screens, unit tests (`tests/Unit/Exam`).
Setup: `php artisan migrate && php artisan db:seed --class=ExamSeeder` then open `/exams` and `/admin/exams`.
Next (M2): Writing tasks + trainer marking console; M3: Speaking recording; M4: PTE/OET specific types; richer in-browser builder UI.
Known limits: strict proctoring not yet in; no full-test (multi-skill) overall band yet. Audio "play once" is enforced on the server in exam mode (window = audio length x 1.5 + 90 s from the first request). One-way section locking (`exam_tests.lock_sections`, default on for IELTS + OET; copied onto each attempt) and Listening transfer time (`exam_tests.transfer_minutes`, default 10 for IELTS Listening; added to the attempt deadline, audio refused during it) are enforced on the server; importer keys `lock_sections` / `transfer_minutes` override the defaults.
