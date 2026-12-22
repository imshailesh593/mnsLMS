# ClassPlus import report

Run on the **local** database (`mns`, MariaDB container `mns-maria`) on 2026-12-21. Backup before the run: `storage/backups/mns_before_classplus_20261221_1213.sql` (git-ignored). Production and the live site were not touched and nothing was deployed. No mail, SMS or notification can be sent by the importer (mail forced to `array`, rows written with the query builder).

Re-running the importer a second time created **0** rows in every table (only updates), so it is idempotent. Log: `storage/logs/classplus-import.log`.

## 1. Per table: expected vs imported vs skipped

First real run (students: see the note below the table).

| Stage | Expected | Created | Updated | Skipped |
|---|---:|---:|---:|---:|
| courses | 51 | 34 | 0 | 17 |
| batch_containers | 38 | 38 | 0 | 0 |
| folders | 3767 | 0 | 0 | 3414 |
| sections | 257 | 257 | 0 | 0 |
| videos | 8003 | 629 | 0 | 7374 |
| documents | 3425 | 1018 | 0 | 2407 |
| tests | 12390 | 121 | 0 | 12269 |
| questions | 3798 | 3752 | 0 | 46 |
| options | 14841 | 14841 | 0 | 0 |
| students | 269 | 263 | 6 | 0 |
| batches | 38 | 38 | 0 | 0 |
| enrolments | 60 | 60 | 0 | 0 |
| course_enrolments | 37 | 37 | 0 | 0 |
| payments | 37 | 37 | 0 | 0 |
| results | 480 | 434 | 39 | 7 |

**Students:** the first run created 263 accounts and treated 6 rows as duplicates, because 7 students in the export have an empty `student_id`. I fixed that (they are keyed by their ClassPlus `user_id`) and re-ran: **all 269 students now exist** (269 created, 0 matched to existing LMS users, no duplicates, 6 rows were first counted as 'updated' in the table above). Results referencing a student that is not in the students export: 7 skipped. `results` shows 39 'updated' because the export repeats 39 result ids; they collapse into one attempt each.

Counts in the table are per ClassPlus row; `sections` is derived (one per folder that holds items, 257 sections from 353 own folders; the rest are empty, or held only ClassPlus-hosted videos, and are skipped); `batch_containers` are the 38 draft courses that hold batch content; `payments` are the enrolments with an amount above 0; `options` are folded into their questions.

### Skip reasons

- **courses**: resold course (not imported, by decision): 17
- **folders**: folder of a resold course: 3414
- **videos**: resold course content (not imported, by decision): 6843
- **videos**: hosted by ClassPlus, no YouTube link (not imported, by decision): 531
- **documents**: resold course content (not imported, by decision): 2407
- **tests**: resold course test (not imported, by decision): 12059
- **tests**: another folder entry of an already-imported test (still linked in the course tree): 187
- **tests**: no questions in export (name only): 23
- **questions**: comprehension heading with no answer options (paragraph kept as passage): 20
- **questions**: no answer key: 26
- **options**: (embedded in questions): 14841
- **results**: student is not in the ClassPlus students export: 7

## 2. What is in the LMS now (counts of rows that carry a `classplus_id`)

| Table | Rows |
|---|---:|
| courses | 72 (34 own courses + 38 batch containers) |
| sections | 257 |
| lessons | 1,891 |
| users (students) | 269 (65 with a placeholder email) |
| enrollments | 97 (60 batch + 37 course) |
| payment_histories | 37 |
| batches | 38 |
| exam_tests (draft) | 121 |
| exam_questions | 3,752 |
| exam_attempts (from ClassPlus results) | 434 |

Lessons by kind: 1,008 documents with files, 629 playable YouTube lessons, 244 text lessons that link to an exam, 10 documents with no file. **Only videos with a YouTube link are used (owner decision).**

## 3. Content the owner needs to act on

| Item | Count | State |
|---|---:|---|
| Own course videos hosted by ClassPlus (no file, no link) | 531 | **not imported (owner decision: only YouTube videos are used)** |
| Resold course videos | 6,843 | **not imported** (by decision) |
| Batch videos on YouTube (unlisted) | 629 | imported and playable |
| Own documents copied | 1,008 (978 course + 30 batch) | files in `public/uploads/lesson_file/attachment/` (2.5 GB) |
| Own documents with no usable file | 10 | `file_name_unclear`; hidden lessons marked `file_not_available`; list below |
| Resold documents (downloaded 1,440, locked 868, unclear 99) | 2,407 | **not imported** (by decision) |
| Unmatched files on disk (`unmatched_files`) | 195 | not imported (almost all belong to resold courses) |
| Resold tests | 12,059 | **not imported and not archived** (by decision) |
| Own tests with questions | 121 tests, 3,752 questions | imported as draft exam-engine tests |
| Questions skipped | 46 | 20 comprehension headings (paragraph kept as the part passage), 26 fill-ups with no answer key |

## 4. Courses and their content

Own courses only (the 17 resold courses are not imported). Course status mirrors ClassPlus (published and active = `active`, otherwise `pending`). Documents = lessons with a real file; 'no file' = hidden placeholder lessons.

| Course | Status | Price | Sections | YouTube | Documents | Doc, no file | Test links | Enrolments |
|---|---|---:|---:|---:|---:|---:|---:|---:|
| ACLS/BLS CERTIFICATION | active | 4000 | 1 | 0 | 0 | 1 | 0 | 0 |
| BSc Nursing 1st Year | active | 140 | 9 | 0 | 12 | 0 | 0 | 0 |
| BSc Nursing 2nd Year | active | 140 | 5 | 0 | 5 | 0 | 0 | 0 |
| BSc Nursing 3rd Year | active | 140 | 4 | 0 | 5 | 0 | 0 | 0 |
| BSc Nursing 4th Year | active | 140 | 3 | 0 | 3 | 0 | 0 | 0 |
| DHA ( BAMS ) | active | 11500 | 3 | 0 | 7 | 0 | 2 | 1 |
| DHA ( MBBS ) | active | 17800 | 0 | 0 | 0 | 0 | 0 | 0 |
| DHA ( NURSE ) | active | 8500 | 3 | 0 | 4 | 1 | 26 | 24 |
| DHA ( PHARMACIST ) | active | 8000 | 0 | 0 | 0 | 0 | 0 | 0 |
| DHA BPT | active | 8500 | 0 | 0 | 0 | 0 | 0 | 1 |
| DHA DUMMY | pending | 1 | 5 | 0 | 18 | 0 | 31 | 0 |
| DHA LAB TECHNICIAN | active | 8000 | 1 | 0 | 0 | 0 | 6 | 1 |
| DOH (Department of Health – Abu Dhabi) | active | 8000 | 3 | 0 | 12 | 0 | 31 | 0 |
| GNM 1st Year | active | 140 | 9 | 0 | 9 | 0 | 0 | 2 |
| GNM 2nd year | active | 140 | 4 | 0 | 4 | 0 | 0 | 0 |
| GNM 3rd Year | active | 140 | 5 | 0 | 5 | 0 | 0 | 0 |
| IELTS ACADEMIC | active | 8500 | 14 | 0 | 117 | 5 | 0 | 1 |
| IELTS DUMMY | pending | 1 | 15 | 0 | 124 | 0 | 0 | 0 |
| LISTENING | active | 2500 | 3 | 0 | 10 | 0 | 0 | 0 |
| MALTA RN | pending | 20000 | 1 | 0 | 2 | 0 | 0 | 0 |
| MOH (Ministry of Health Exam) | active | 8000 | 2 | 0 | 6 | 0 | 21 | 0 |
| NCLEX-RN | pending | 80000 | 1 | 0 | 14 | 0 | 0 | 0 |
| New Zealand IQN CBT | active | 14000 | 1 | 0 | 5 | 0 | 0 | 0 |
| NMC CBT | active | 8000 | 1 | 0 | 13 | 0 | 1 | 0 |
| OET | active | 8500 | 22 | 0 | 100 | 2 | 29 | 7 |
| OET DUMMY | pending | 1 | 23 | 0 | 101 | 0 | 30 | 0 |
| OET DUMMY | pending | 1 | 42 | 0 | 241 | 0 | 61 | 0 |
| Post Basic BSc Nursing 1st year | active | 140 | 10 | 0 | 10 | 0 | 0 | 0 |
| Post Basic BSc Nursing 2nd year | active | 140 | 6 | 0 | 6 | 0 | 0 | 0 |
| PRIVATE NURSE JOBS PREP (INDIA) | active | 3500 | 11 | 0 | 23 | 0 | 0 | 0 |
| PTE Academic | active | 14500 | 1 | 0 | 0 | 1 | 0 | 0 |
| READING | active | 2500 | 19 | 0 | 61 | 0 | 6 | 0 |
| SPEAKING ( 1:1 SESSIONS ) | active | 2500 | 3 | 0 | 27 | 0 | 0 | 0 |
| WRITING ( 1:1 SESSIONS ) | active | 2500 | 2 | 0 | 34 | 0 | 0 | 0 |

**Batch containers:** 38 draft courses named `[Batch] ...`, holding 629 YouTube lessons and 30 documents; 60 batch enrolments are attached to them.

## 5. Students

- 269 students imported (263 + the 6 with no `student_id`), none matched to an existing LMS student (no phone or email overlap in the local database).
- **65 students have no email.** They have an account with their name and number and a placeholder email `cp<id>@students.invalid` (flag `users.classplus_placeholder_email = 1`). The placeholder can never receive mail. No password was invented: every account has a random unusable one. The owner will decide how these 65 sign in (OTP login does not exist in this LMS).
- Accounts with a real email can use 'Forgot password'.

## 6. Enrolments and payments
- 37 course enrolments (all in own courses) and 60 batch enrolments imported.
- Expiry: dates copied from ClassPlus; an expiry more than 25 years after purchase is stored as lifetime (empty expiry). Expired, inactive and revoked enrolments keep their history in `enrollments.classplus_status` (`expired` / `inactive` / `revoked`) and are in the past, so they do not grant access.
- 37 payment rows (`payment_type = classplus`), amounts exactly as exported. Some amounts are tiny (for example 1.03), probably test payments. No revenue split was invented (`admin_revenue` = amount).

## 7. Things to know

- Own, published courses (28 of 34) are `active` and so already show on the public course list locally. ClassPlus-hosted videos are not imported, so several of those courses hold only documents until videos are added. Decide before any deploy whether to keep them `pending`.
- Imported exam tests are drafts. The 244 course-tree entries that link to them are hidden until the tests are published.
- Question images (56 questions) still point to ClassPlus CDN links and may expire.
- Course thumbnails (ClassPlus image URLs) were not downloaded.
- Files with Marathi/Hindi names were copied correctly (22 such files, all present).

## 8. Documents without a file (own)

- ACLS/BLS CERTIFICATION|Unsorted (missing folder)|ACLS/BLS CERTIFICATION
- Study/User Guide|Unsorted (missing folder)|DHA ( NURSE )
- A to Z Guide for Reading|Unsorted (missing folder)|IELTS ACADEMIC
- Ielts Overview|Unsorted (missing folder)|IELTS ACADEMIC
- Marks Distribution|Unsorted (missing folder)|IELTS ACADEMIC
- English Language Competence Policy Guidance ( New Zealand )|Unsorted (missing folder)|IELTS ACADEMIC
- Paraphrasing Strategies|Unsorted (missing folder)|IELTS ACADEMIC
- Comparisons|Unsorted (missing folder)|OET
- Policy Guidance ( New Zealand )|Unsorted (missing folder)|OET
- BROCHURE|Unsorted (missing folder)|PTE Academic

---

## Live server import (Dec 21-22, 2026) — what actually happened

The sections above describe the **local** run. The live site (`lms.mnsinstitutejobs.com`) was handled differently, on the owner's instructions:

| Step | Result |
|---|---|
| Scope chosen | Content only. **No students, enrolments, payments or results** were imported (waiting on the decision about the 65 students with no email). |
| Full content import | 34 own courses + 38 batch containers, 257 sections, 629 YouTube lessons, 1,008 documents, 121 draft tests / 3,752 questions. Resold courses skipped. |
| Afterwards (owner decision) | **Only courses that have YouTube lessons were kept.** The 34 main courses, the 19 batch courses with no YouTube lessons, and the 5 original sample courses were deleted, together with their sections, lessons, live classes, batch rows, SEO rows, the 121 imported draft tests with their questions, and 978 document files (about 2.4 GB). |
| What remains on live | 19 `[Batch] ...` courses (all `active`), 26 sections, 670 lessons (636 YouTube, 30 documents, a few text), 20 batch rows. |
| Authorship | All courses, sections, lessons, live classes and exam tests are owned by the new admin "Mr. Vaibhav"; all other users (except the root admin and the owner account) were deleted. |
| Backups (on the server, `~/backups/`) | `lms_before_classplus_20261221_0712.sql`, `lms_before_authors_20261221.sql`, `lms_before_prune_20261221.sql`, `lms_before_portal_20261222.sql`. |

The deleted documents and tests still exist in the source export (`F:\Classplus`) and can be re-imported with the importer if wanted.
