<?php

namespace App\Services\ClassPlus;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Throwable;

/**
 * Imports the ClassPlus export (IMPORT__classplus_export_v2.json) into the LMS.
 *
 * Rules (agreed with the owner):
 *  - Resold courses and everything inside them (folders, videos, documents, tests) are NOT imported.
 *  - The 12k name-only resold tests are not imported or archived.
 *  - Students without an email still get an account (name + number); a placeholder @students.invalid
 *    email is stored because users.email is required and unique.
 *  - No passwords are invented (random unusable hash) and nothing is mailed or notified.
 *  - Idempotent: every imported row carries classplus_id and is updated, never duplicated.
 */
class ClassPlusImporter
{
    public const STAGES = [
        'courses', 'folders', 'videos', 'documents', 'tests', 'questions', 'options',
        'students', 'batches', 'enrolments', 'course_enrolments', 'results',
    ];

    public const PLACEHOLDER_DOMAIN = 'students.invalid';
    public const LIFETIME_YEARS = 25;

    /** @var array<string,array> stage => ['expected'=>int,'created'=>int,'updated'=>int,'skipped'=>int,'reasons'=>[reason=>count]] */
    public array $report = [];
    /** extra facts for the report */
    public array $facts = [];
    /** where document files are copied; defaults to public/uploads/lesson_file/attachment */
    public ?string $attachmentDir = null;

    private array $t = [];
    private array $resoldCourses = [];
    private array $maps = [];
    private ?int $adminId = null;
    private bool $planned = false;
    private array $sections = [];     // key => [course_cid,title,path,order]
    private array $itemSection = [];  // item cid => section key
    private array $itemSort = [];     // item cid => sort int
    private array $batchCourse = [];  // batch_id => course classplus_id
    private $log;
    private $barFactory = null;

    public function __construct(
        private string $baseDir,
        private bool $dry = false,
        ?array $tables = null,
        private ?int $instructorId = null,
    ) {
        $this->log = Log::build(['driver' => 'single', 'path' => storage_path('logs/classplus-import.log')]);
        $this->t = $tables ?? $this->loadTables();
        foreach (['courses', 'folders', 'videos', 'documents', 'tests', 'questions', 'options', 'students', 'batches', 'enrolments', 'course_enrolments', 'results'] as $k) {
            $this->t[$k] = $this->t[$k] ?? [];
        }
        foreach ($this->t['courses'] as $c) {
            if ((string) ($c['is_resold_course'] ?? '0') === '1') {
                $this->resoldCourses[(string) $c['course_id']] = true;
            }
        }
    }

    /** callable(string $label, int $total): object with advance()/finish() */
    public function withProgress(callable $factory): static
    {
        $this->barFactory = $factory;
        return $this;
    }

    private function loadTables(): array
    {
        $file = rtrim($this->baseDir, '\\/') . DIRECTORY_SEPARATOR . 'IMPORT__classplus_export_v2.json';
        if (!is_file($file)) {
            throw new InvalidArgumentException("Export JSON not found: $file");
        }
        $json = json_decode((string) file_get_contents($file), true, 512, JSON_INVALID_UTF8_SUBSTITUTE);
        if (!is_array($json) || !isset($json['tables'])) {
            throw new InvalidArgumentException('Export JSON is not valid (no "tables").');
        }
        return $json['tables'];
    }

    // ------------------------------------------------------------------ run

    public function run(?string $only = null): array
    {
        $stages = $only ? [$only] : self::STAGES;
        foreach ($stages as $s) {
            if (!in_array($s, self::STAGES, true)) {
                throw new InvalidArgumentException("Unknown table '$s'. Use one of: " . implode(', ', self::STAGES));
            }
        }
        $this->adminId = $this->instructorId ?: (int) DB::table('users')->where('role', 'admin')->orderBy('id')->value('id');
        if (!$this->adminId) {
            throw new InvalidArgumentException('No admin user found to own the imported courses.');
        }
        if ($this->dry) {
            DB::beginTransaction();
        }
        try {
            foreach ($stages as $stage) {
                $this->log->info("--- stage $stage" . ($this->dry ? ' (dry-run)' : ''));
                $method = 'stage' . Str::studly($stage);
                DB::transaction(fn () => $this->$method());
            }
        } finally {
            if ($this->dry) {
                DB::rollBack();
            }
        }
        return $this->report;
    }

    // ------------------------------------------------------------------ helpers

    private function stat(string $stage, int $expected = 0): void
    {
        $this->report[$stage] = $this->report[$stage] ?? ['expected' => 0, 'created' => 0, 'updated' => 0, 'skipped' => 0, 'reasons' => []];
        $this->report[$stage]['expected'] += $expected;
    }

    private function skip(string $stage, string $reason, string $detail = ''): void
    {
        $this->stat($stage);
        $this->report[$stage]['skipped']++;
        $reason = str_starts_with($reason, 'error:') ? 'error: ' . Str::limit(preg_replace('/\s+/', ' ', substr($reason, 7)), 110) : $reason;
        $this->report[$stage]['reasons'][$reason] = ($this->report[$stage]['reasons'][$reason] ?? 0) + 1;
        $this->log->warning("[$stage] skipped: $reason $detail");
    }

    private function bar(string $label, int $total)
    {
        if ($this->barFactory) {
            return ($this->barFactory)($label, $total);
        }
        return new class { public function advance() {} public function finish() {} };
    }

    private function map(string $table): array
    {
        if (!isset($this->maps[$table])) {
            $this->maps[$table] = DB::table($table)->whereNotNull('classplus_id')->pluck('id', 'classplus_id')->all();
        }
        return $this->maps[$table];
    }

    /** insert or update by classplus_id; returns [id, created] */
    private function upsert(string $table, string $cid, array $data, string $stage): array
    {
        $this->map($table);
        $this->stat($stage);
        $now = now();
        $stamps = $this->stamps($table);
        if (isset($this->maps[$table][$cid])) {
            $id = $this->maps[$table][$cid];
            DB::table($table)->where('id', $id)->update($data + (isset($stamps['updated_at']) ? ['updated_at' => $now] : []));
            $this->report[$stage]['updated']++;
            return [$id, false];
        }
        $id = DB::table($table)->insertGetId($data + ['classplus_id' => $cid] + array_map(fn () => $now, $stamps));
        $this->maps[$table][$cid] = $id;
        $this->report[$stage]['created']++;
        return [$id, true];
    }

    /** which of created_at / updated_at the table really has (legacy tables differ) */
    private function stamps(string $table): array
    {
        static $cache = [];
        if (!isset($cache[$table])) {
            $cache[$table] = [];
            foreach (['created_at', 'updated_at'] as $c) {
                if (\Illuminate\Support\Facades\Schema::hasColumn($table, $c)) {
                    $cache[$table][$c] = true;
                }
            }
        }
        return $cache[$table];
    }

    private function s($v, int $max = 0): string
    {
        $v = trim((string) ($v ?? ''));
        return $max > 0 ? mb_substr($v, 0, $max) : $v;
    }

    private function shorten(string $v, int $max): string
    {
        if (mb_strlen($v) <= $max) {
            return $v;
        }
        $half = intdiv($max - 1, 2);
        return mb_substr($v, 0, $half) . '…' . mb_substr($v, -($max - 1 - $half));
    }

    /** only videos with a YouTube link are imported (owner decision); ClassPlus-hosted ones have no file or link */
    private function isYoutube(array $v): bool
    {
        return ($v['hosting'] ?? '') === 'youtube' && $this->s($v['youtube_link'] ?? '') !== '';
    }

    private function isResoldCourse($courseId): bool
    {
        return isset($this->resoldCourses[(string) $courseId]);
    }

    private function cleanHtml(string $html): string
    {
        $html = preg_replace('#<(script|style|iframe|object|embed)\b.*?</\1>#is', '', $html) ?? '';
        $html = strip_tags($html, '<p><br><b><i><u><strong><em><img><sub><sup><ul><ol><li><span><table><thead><tbody><tr><td><th><div><h1><h2><h3><h4>');
        $html = preg_replace('/\son\w+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $html) ?? '';
        $html = str_ireplace('javascript:', '', $html);
        return trim($html);
    }

    private function durationText($row): ?string
    {
        $d = $this->s($row['duration'] ?? '');
        return $d !== '' ? $d : null;
    }

    private function courseDbId(string $courseCid): ?int
    {
        return $this->map('courses')[$courseCid] ?? null;
    }

    // ------------------------------------------------------------------ planning (sections / order)

    /** courses that exist for a batch: its linked own course, else a container course */
    private function resolveBatchCourses(): void
    {
        $courseIds = array_flip(array_map(fn ($c) => (string) $c['course_id'], $this->t['courses']));
        foreach ($this->t['batches'] as $b) {
            $cid = (string) ($b['course_id'] ?? '');
            if ($cid !== '' && isset($courseIds[$cid]) && !$this->isResoldCourse($cid)) {
                $this->batchCourse[(string) $b['batch_id']] = 'c_' . $cid;
            } else {
                $this->batchCourse[(string) $b['batch_id']] = 'b_' . $b['batch_id'];
            }
        }
    }

    private function folderOrder(): array
    {
        $byCourse = [];
        foreach ($this->t['folders'] as $f) {
            $byCourse[(string) $f['course_id']][(string) $f['folder_id']] = $f;
        }
        $order = [];
        $n = 0;
        foreach ($byCourse as $courseId => $folders) {
            if ($this->isResoldCourse($courseId)) {
                continue;
            }
            $children = [];
            foreach ($folders as $id => $f) {
                $p = (string) ($f['parent_folder_id'] ?? '');
                $p = ($p === '0' || !isset($folders[$p]) || $p === (string) $id) ? '' : $p;
                $children[$p][] = $f;
            }
            foreach ($children as &$list) {
                usort($list, fn ($a, $b) => [(int) $a['sort_order'], $a['name']] <=> [(int) $b['sort_order'], $b['name']]);
            }
            unset($list);
            $seen = [];
            $walk = function (string $parent) use (&$walk, &$children, &$order, &$n, &$seen, $courseId) {
                foreach ($children[$parent] ?? [] as $f) {
                    $id = (string) $f['folder_id'];
                    if (isset($seen[$id])) {
                        continue;
                    }
                    $seen[$id] = true;
                    $order[$courseId . ':' . $id] = ++$n;
                    $walk($id);
                }
            };
            $walk('');
        }
        return $order;
    }

    private function plan(): void
    {
        if ($this->planned) {
            return;
        }
        $this->planned = true;
        $this->resolveBatchCourses();
        $order = $this->folderOrder();
        $folders = [];
        foreach ($this->t['folders'] as $f) {
            $folders[(string) $f['course_id'] . ':' . (string) $f['folder_id']] = $f;
        }
        $testsWithQ = array_flip(array_unique(array_column($this->t['questions'], 'test_id')));

        $items = [];
        foreach ($this->t['videos'] as $v) {
            if ($this->isYoutube($v)) {
                $items[] = [$v['video_id'], $v];
            }
        }
        foreach ($this->t['documents'] as $d) {
            $items[] = [$d['document_id'], $d];
        }
        foreach ($this->t['tests'] as $t) {
            if (($t['parent_type'] ?? '') === 'course' && isset($testsWithQ[$t['test_id']])) {
                $items[] = [$t['test_item_id'], $t];
            }
        }

        $bySection = [];
        foreach ($items as [$cid, $x]) {
            $parent = $x['parent_type'] ?? 'course';
            if ($parent === 'batch') {
                $courseCid = $this->batchCourse[(string) $x['batch_id']] ?? null;
                if (!$courseCid) {
                    continue;
                }
                $title = $this->s($x['folder_path'] ?? '') ?: 'Batch content';
                $raw = $title;
                $key = 'bs:' . $x['batch_id'] . ':' . md5($title);
                $ord = 0;
            } elseif ($parent === 'course') {
                if ($this->isResoldCourse($x['course_id'])) {
                    continue;
                }
                $courseCid = 'c_' . $x['course_id'];
                $fk = (string) $x['course_id'] . ':' . (string) ($x['folder_id'] ?? '');
                if (isset($folders[$fk])) {
                    $f = $folders[$fk];
                    $key = 'f:' . $fk;
                    $raw = $this->s($f['path'] ?: $f['name']);
                    $title = str_replace(' / ', ' › ', $raw);
                    $ord = $order[$fk] ?? 100000000;
                } else {
                    $key = 'f:' . $x['course_id'] . ':missing';
                    $title = $raw = 'Unsorted (missing folder)';
                    $ord = 1000000000;
                }
            } else {
                continue; // test_portal items are not placed in a course
            }
            $this->sections[$key] = ['course' => $courseCid, 'title' => $this->shorten($title, 250), 'path' => $raw, 'order' => $ord];
            $this->itemSection[$cid] = $key;
            $bySection[$key][] = [(int) ($x['sort_order'] ?? 0), $this->s($x['name'] ?? ''), $cid];
        }
        foreach ($bySection as $list) {
            usort($list, fn ($a, $b) => [$a[0], $a[1]] <=> [$b[0], $b[1]]);
            foreach ($list as $i => $row) {
                $this->itemSort[$row[2]] = $i + 1;
            }
        }
    }

    // ------------------------------------------------------------------ stages

    private function stageCourses(): void
    {
        $this->plan();
        $this->stat('courses', count($this->t['courses']));
        $bar = $this->bar('courses', count($this->t['courses']));
        foreach ($this->t['courses'] as $c) {
            $bar->advance();
            $cid = (string) $c['course_id'];
            if ($this->isResoldCourse($cid)) {
                $this->skip('courses', 'resold course (not imported, by decision)', $cid . ' ' . $c['name']);
                continue;
            }
            try {
                $name = $this->s($c['name'] ?? '', 250) ?: 'Course ' . $cid;
                $price = (float) ($c['price'] ?? 0);
                $final = (float) ($c['final_price'] ?? $price);
                $months = null;
                if ((string) ($c['is_lifetime'] ?? '0') !== '1') {
                    $val = (int) ($c['expiry_value'] ?? 0);
                    $months = match ((int) ($c['expiry_type'] ?? 0)) { 1 => (int) ceil($val / 30), 2 => $val, 3 => $val * 12, default => null };
                    $months = $months ?: null;
                }
                $live = (string) ($c['is_published'] ?? '0') === '1' && (string) ($c['is_active'] ?? '0') === '1';
                $this->upsert('courses', 'c_' . $cid, [
                    'title'             => $name,
                    'slug'              => (Str::slug($name) ?: 'course') . '-' . $cid,
                    'short_description' => Str::limit(trim(preg_replace('/\s+/u', ' ', strip_tags((string) ($c['description'] ?? '')))), 200, ''),
                    'description'       => $this->s($c['description'] ?? '') ?: null,
                    'user_id'           => $this->adminId,
                    'course_type'       => 'general',
                    'status'            => $live ? 'active' : 'pending',
                    'level'             => 'beginner',
                    'language'          => 'english',
                    'is_paid'           => $price > 0 ? 1 : 0,
                    'price'             => $price,
                    'discount_flag'     => ($price > 0 && $final < $price) ? 1 : 0,
                    'discounted_price'  => $final < $price ? $final : null,
                    'expiry_period'     => $months,
                ], 'courses');
            } catch (Throwable $e) {
                $this->skip('courses', 'error: ' . $e->getMessage(), $cid);
            }
        }
        $bar->finish();

        // container courses for batches that are not linked to an own course
        $this->stat('batch_containers', count($this->t['batches']));
        foreach ($this->t['batches'] as $b) {
            $cid = $this->batchCourse[(string) $b['batch_id']];
            if (!str_starts_with($cid, 'b_')) {
                $this->skip('batch_containers', 'linked to an imported course (no container needed)', (string) $b['batch_id']);
                continue;
            }
            $name = '[Batch] ' . ($this->s($b['name'] ?? '', 230) ?: $b['batch_id']);
            $this->upsert('courses', $cid, [
                'title' => $name, 'slug' => (Str::slug($name) ?: 'batch') . '-b' . $b['batch_id'],
                'user_id' => $this->adminId, 'course_type' => 'general', 'status' => 'pending', 'level' => 'beginner',
                'language' => 'english', 'is_paid' => 0, 'price' => 0, 'discount_flag' => 0,
                'short_description' => 'Imported ClassPlus batch ' . ($b['batch_code'] ?? ''),
            ], 'batch_containers');
        }
    }

    private function stageFolders(): void
    {
        $this->plan();
        $folders = count($this->t['folders']);
        $this->stat('folders', $folders);
        $ownFolders = 0;
        foreach ($this->t['folders'] as $f) {
            if ($this->isResoldCourse($f['course_id'])) {
                $this->skip('folders', 'folder of a resold course');
            } else {
                $ownFolders++;
            }
        }
        $this->facts['own_folders'] = $ownFolders;
        $this->facts['sections_planned'] = count($this->sections);
        $this->facts['own_folders_without_items'] = max(0, $ownFolders - count(array_filter(array_keys($this->sections), fn ($k) => str_starts_with($k, 'f:') && !str_ends_with($k, ':missing'))));

        $byCourse = [];
        foreach ($this->sections as $key => $s) {
            $byCourse[$s['course']][$key] = $s;
        }
        $this->stat('sections', count($this->sections));
        foreach ($byCourse as $courseCid => $list) {
            $courseId = $this->courseDbId($courseCid);
            if (!$courseId) {
                foreach ($list as $key => $_) {
                    $this->skip('sections', 'course not imported yet', $key);
                }
                continue;
            }
            uasort($list, fn ($a, $b) => [$a['order'], $a['title']] <=> [$b['order'], $b['title']]);
            $i = 0;
            foreach ($list as $key => $s) {
                $this->upsert('sections', $key, [
                    'user_id' => $this->adminId, 'course_id' => $courseId, 'title' => $s['title'],
                    'sort' => (string) (++$i), 'classplus_path' => $s['path'],
                ], 'sections');
            }
        }
    }

    private function sectionAndCourse(string $itemCid): ?array
    {
        $key = $this->itemSection[$itemCid] ?? null;
        if (!$key) {
            return null;
        }
        $sectionId = $this->map('sections')[$key] ?? null;
        $courseId = $this->courseDbId($this->sections[$key]['course']);
        return ($sectionId && $courseId) ? [$sectionId, $courseId] : null;
    }

    private function stageVideos(): void
    {
        $this->plan();
        $rows = $this->t['videos'];
        $this->stat('videos', count($rows));
        $bar = $this->bar('videos', count($rows));
        $facts = ['hosted_not_imported' => 0, 'youtube_playable' => 0];
        foreach ($rows as $v) {
            $bar->advance();
            $cid = (string) $v['video_id'];
            if (($v['parent_type'] ?? '') === 'course' && $this->isResoldCourse($v['course_id'])) {
                $this->skip('videos', 'resold course content (not imported, by decision)');
                continue;
            }
            if (!$this->isYoutube($v)) {
                $this->skip('videos', 'hosted by ClassPlus, no YouTube link (not imported, by decision)');
                $facts['hosted_not_imported']++;
                continue;
            }
            $loc = $this->sectionAndCourse($cid);
            if (!$loc) {
                $this->skip('videos', 'no section/course (run folders first)', $cid);
                continue;
            }
            try {
                $yt = $this->s($v['youtube_link'] ?? '');
                $isYoutube = true;
                $this->upsert('lessons', $cid, [
                    'title' => $this->s($v['name'] ?? '', 250) ?: 'Video ' . $cid,
                    'user_id' => $this->adminId, 'course_id' => $loc[1], 'section_id' => $loc[0],
                    'lesson_type' => 'video-url',
                    'video_type' => 'youtube',
                    'lesson_src' => $isYoutube ? $yt : null,
                    'duration' => $this->durationText($v),
                    'is_free' => 0,
                    'sort' => $this->itemSort[$cid] ?? 0,
                    'description' => $this->s($v['description'] ?? '') ?: null,
                    // hosted videos have no file or link: hidden until re-uploaded
                    'status' => $isYoutube ? 1 : 0,
                    'classplus_source_status' => $isYoutube ? 'ok' : 'pending_reupload',
                ], 'videos');
                $facts['youtube_playable']++;
            } catch (Throwable $e) {
                $this->skip('videos', 'error: ' . $e->getMessage(), $cid);
            }
        }
        $bar->finish();
        $this->facts += $facts;
    }

    private function winPath(string $p): string
    {
        $p = str_replace('/', DIRECTORY_SEPARATOR, $p);
        if (DIRECTORY_SEPARATOR === '\\' && strlen($p) > 240 && !str_starts_with($p, '\\\\?\\')) {
            return '\\\\?\\' . $p;
        }
        return $p;
    }

    private function stageDocuments(): void
    {
        $this->plan();
        $rows = $this->t['documents'];
        $this->stat('documents', count($rows));
        $dir = $this->attachmentDir ?: public_path('uploads/lesson_file/attachment');
        if (!$this->dry) {
            File::ensureDirectoryExists($dir);
        }
        $bar = $this->bar('documents', count($rows));
        $this->facts['documents_copied'] = $this->facts['documents_copied'] ?? 0;
        $this->facts['documents_missing'] = $this->facts['documents_missing'] ?? [];
        foreach ($rows as $d) {
            $bar->advance();
            $cid = (string) $d['document_id'];
            if (($d['parent_type'] ?? '') === 'course' && $this->isResoldCourse($d['course_id'])) {
                $this->skip('documents', 'resold course content (not imported, by decision)');
                continue;
            }
            $loc = $this->sectionAndCourse($cid);
            if (!$loc) {
                $this->skip('documents', 'no section/course (run folders first)', $cid);
                continue;
            }
            try {
                $status = (string) ($d['status'] ?? '');
                $title = $this->s($d['name'] ?? '', 250) ?: 'Document ' . $cid;
                $base = [
                    'title' => $title, 'user_id' => $this->adminId, 'course_id' => $loc[1], 'section_id' => $loc[0],
                    'is_free' => 0, 'sort' => $this->itemSort[$cid] ?? 0,
                    'description' => $this->s($d['description'] ?? '') ?: null,
                ];
                $rel = $this->s($d['file_path'] ?? '');
                $src = $rel !== '' ? $this->winPath(rtrim($this->baseDir, '\\/') . DIRECTORY_SEPARATOR . $rel) : '';
                if ($status === 'downloaded' && $src !== '' && is_file($src)) {
                    $ext = strtolower(pathinfo($rel, PATHINFO_EXTENSION) ?: ($d['format'] ?? 'pdf'));
                    $safe = Str::limit(preg_replace('/[^A-Za-z0-9_-]+/', '-', Str::ascii(pathinfo($rel, PATHINFO_FILENAME))), 60, '');
                    $fname = $cid . '_' . trim($safe, '-') . '.' . $ext;
                    $dest = $dir . DIRECTORY_SEPARATOR . $fname;
                    $ok = true;
                    if (!$this->dry && !(is_file($dest) && filesize($dest) === filesize($src))) {
                        $ok = @copy($src, $dest);
                    }
                    if (!$ok) {
                        throw new \RuntimeException('copy failed');
                    }
                    $this->upsert('lessons', $cid, $base + [
                        'lesson_type' => 'document_type', 'attachment' => $fname, 'attachment_type' => $ext,
                        'status' => 1, 'classplus_source_status' => 'ok',
                    ], 'documents');
                    $this->facts['documents_copied']++;
                } else {
                    $why = $status === 'downloaded' ? 'file_missing' : 'file_not_available';
                    $this->upsert('lessons', $cid, $base + [
                        'lesson_type' => 'text', 'attachment' => null, 'attachment_type' => null,
                        'status' => 0, 'classplus_source_status' => $why,
                    ], 'documents');
                    $this->facts['documents_missing'][] = [$cid, $title, $why, $rel];
                }
            } catch (Throwable $e) {
                $this->skip('documents', 'error: ' . $e->getMessage(), $cid);
            }
        }
        $bar->finish();
    }

    // ---- tests (exam engine)

    private function ownTestsWithQuestions(): array
    {
        $withQ = array_flip(array_unique(array_column($this->t['questions'], 'test_id')));
        $tests = [];
        foreach ($this->t['tests'] as $t) {
            $tid = (string) $t['test_id'];
            if (!isset($withQ[$tid])) {
                continue;
            }
            if (($t['parent_type'] ?? '') === 'course' && $this->isResoldCourse($t['course_id'])) {
                continue;
            }
            // prefer the Test Portal record, else the first course item
            if (!isset($tests[$tid]) || ($t['parent_type'] ?? '') === 'test_portal') {
                $tests[$tid] = $t;
            }
        }
        return $tests;
    }

    private function questionsByTest(): array
    {
        $by = [];
        foreach ($this->t['questions'] as $q) {
            $by[(string) $q['test_id']][] = $q;
        }
        foreach ($by as &$list) {
            usort($list, fn ($a, $b) => [(string) $a['section_id'], (int) $a['question_no']] <=> [(string) $b['section_id'], (int) $b['question_no']]);
        }
        return $by;
    }

    /** section order inside a test = order of first appearance by question number */
    private function testSections(array $questions): array
    {
        usort($questions, fn ($a, $b) => (int) $a['question_no'] <=> (int) $b['question_no']);
        $sections = [];
        foreach ($questions as $q) {
            $sid = (string) $q['section_id'];
            $sections[$sid] = $sections[$sid] ?? ['title' => $this->s($q['section_name'] ?? '') ?: 'Section', 'questions' => [], 'paragraphs' => []];
            $sections[$sid]['questions'][] = $q;
            $p = $this->s($q['paragraph'] ?? '');
            if ($p !== '' && !in_array($p, $sections[$sid]['paragraphs'], true)) {
                $sections[$sid]['paragraphs'][] = $p;
            }
        }
        foreach ($sections as &$s) {
            usort($s['questions'], fn ($a, $b) => [(int) $a['order_in_section'], (int) $a['question_no']] <=> [(int) $b['order_in_section'], (int) $b['question_no']]);
        }
        return array_values($sections);
    }

    private function stageTests(): void
    {
        $this->plan();
        $tests = $this->ownTestsWithQuestions();
        $this->stat('tests', count($this->t['tests']));
        // everything that is not an own test with questions is counted as skipped, with its reason
        $kept = array_flip(array_keys($tests));
        $seenKeep = [];
        foreach ($this->t['tests'] as $t) {
            if (($t['parent_type'] ?? '') === 'course' && $this->isResoldCourse($t['course_id'])) {
                $this->skip('tests', 'resold course test (not imported, by decision)');
            } elseif (!isset($kept[(string) $t['test_id']])) {
                $this->skip('tests', 'no questions in export (name only)');
            } else {
                $seenKeep[(string) $t['test_id']] = ($seenKeep[(string) $t['test_id']] ?? 0) + 1;
                if ($seenKeep[(string) $t['test_id']] > 1) {
                    $this->skip('tests', 'another folder entry of an already-imported test (still linked in the course tree)');
                }
            }
        }
        $typeId = DB::table('exam_types')->where('code', 'classplus')->value('id');
        if (!$typeId) {
            throw new \RuntimeException("exam_types 'classplus' is missing. Run the classplus migration first.");
        }
        $byTest = $this->questionsByTest();
        $links = ['test_lessons' => 0];
        $bar = $this->bar('tests', count($tests));
        $this->map('exam_tests');
        foreach ($tests as $tid => $t) {
            $bar->advance();
            $cid = 't_' . $tid;
            try {
                $secs = $this->testSections($byTest[$tid] ?? []);
                $title = $this->s($t['name'] ?? '', 200) ?: 'Test ' . $tid;
                $dur = (int) ($t['duration_min'] ?? 0);
                $isNew = !isset($this->maps['exam_tests'][$cid]);
                $slug = null;
                if ($isNew) {
                    $slug = (Str::slug($title) ?: 'test') . '-' . Str::lower(substr(md5($tid), 0, 6));
                }
                [$testId] = $this->upsert('exam_tests', $cid, array_filter([
                    'exam_type_id' => $typeId, 'title' => $title, 'slug' => $slug, 'skill' => 'full',
                    'description' => $this->s($t['description'] ?? '') ?: null,
                    'duration_minutes' => max(1, min(300, $dur ?: 60)),
                    'status' => 'draft', 'lock_sections' => 0, 'transfer_minutes' => 0,
                ], fn ($v) => $v !== null), 'tests');
                if ($isNew) {
                    foreach ($secs as $i => $s) {
                        $sid = DB::table('exam_sections')->insertGetId([
                            'test_id' => $testId, 'title' => $this->shorten($s['title'], 250), 'position' => $i,
                            'created_at' => now(), 'updated_at' => now(),
                        ]);
                        DB::table('exam_parts')->insert([
                            'section_id' => $sid, 'title' => null, 'position' => 0,
                            'passage' => $s['paragraphs'] ? $this->cleanHtml(implode('<hr>', $s['paragraphs'])) : null,
                            'created_at' => now(), 'updated_at' => now(),
                        ]);
                    }
                }
                // course-tree entry: a text lesson that links to the exam (hidden until the exam is published)
                foreach ($this->t['tests'] as $item) {
                    if ((string) $item['test_id'] === (string) $tid && ($item['parent_type'] ?? '') === 'course' && !$this->isResoldCourse($item['course_id'])) {
                        $icid = (string) $item['test_item_id'];
                        $loc = $this->sectionAndCourse($icid);
                        if ($loc) {
                            $slugNow = DB::table('exam_tests')->where('id', $testId)->value('slug');
                            $this->upsertLesson($icid, [
                                'title' => $this->s($item['name'] ?? '', 250) ?: $title, 'user_id' => $this->adminId,
                                'course_id' => $loc[1], 'section_id' => $loc[0], 'lesson_type' => 'text',
                                'attachment' => '<p><a href="/exams/test/' . e($slugNow) . '">Open the test: ' . e($title) . '</a></p>',
                                'attachment_type' => 'description', 'is_free' => 0, 'sort' => $this->itemSort[$icid] ?? 0,
                                'status' => 0, 'classplus_source_status' => 'draft_test',
                            ]);
                            $links['test_lessons']++;
                        }
                    }
                }
            } catch (Throwable $e) {
                $this->skip('tests', 'error: ' . $e->getMessage(), $tid);
            }
        }
        $bar->finish();
        $this->facts += $links;
        $this->facts['tests_imported'] = count($tests);
    }

    private function upsertLesson(string $cid, array $data): void
    {
        $this->map('lessons');
        $now = now();
        if (isset($this->maps['lessons'][$cid])) {
            DB::table('lessons')->where('id', $this->maps['lessons'][$cid])->update($data + ['updated_at' => $now]);
        } else {
            $this->maps['lessons'][$cid] = DB::table('lessons')->insertGetId($data + ['classplus_id' => $cid, 'created_at' => $now, 'updated_at' => $now]);
        }
    }

    private function stageQuestions(): void
    {
        $this->plan();
        $this->stat('questions', count($this->t['questions']));
        $optsByQ = [];
        foreach ($this->t['options'] as $o) {
            $optsByQ[(string) $o['question_id']][] = $o;
        }
        $byTest = $this->questionsByTest();
        $tests = $this->ownTestsWithQuestions();
        $testIds = $this->map('exam_tests');
        foreach ($this->t['questions'] as $q) {
            if (!isset($tests[(string) $q['test_id']])) {
                $this->skip('questions', 'belongs to a test that is not imported');
            }
        }
        $bar = $this->bar('questions', count($tests));
        foreach ($tests as $tid => $_t) {
            $bar->advance();
            $testId = $testIds['t_' . $tid] ?? null;
            if (!$testId) {
                continue;
            }
            // idempotent: a test whose questions were already imported is left as it is
            $already = DB::table('exam_questions')->join('exam_groups', 'exam_groups.id', '=', 'exam_questions.group_id')
                ->join('exam_parts', 'exam_parts.id', '=', 'exam_groups.part_id')
                ->join('exam_sections', 'exam_sections.id', '=', 'exam_parts.section_id')
                ->where('exam_sections.test_id', $testId)->whereNotNull('exam_questions.classplus_id')->count();
            if ($already > 0) {
                $this->stat('questions');
                $this->facts['questions_already_imported'] = ($this->facts['questions_already_imported'] ?? 0) + $already;
                continue;
            }
            $secRows = DB::table('exam_sections')->where('test_id', $testId)->orderBy('position')->get();
            $secs = $this->testSections($byTest[$tid] ?? []);
            $number = 0;
            foreach ($secs as $i => $s) {
                $secRow = $secRows[$i] ?? null;
                $part = $secRow ? DB::table('exam_parts')->where('section_id', $secRow->id)->first() : null;
                if (!$part) {
                    continue;
                }
                $built = [];
                foreach ($s['questions'] as $q) {
                    $m = $this->mapQuestion($q, $optsByQ[(string) $q['question_id']] ?? []);
                    if (is_string($m)) {
                        $this->skip('questions', $m, (string) $q['question_id']);
                        continue;
                    }
                    $built[] = [$q, $m];
                }
                $group = null;
                $lastType = null;
                $gpos = 0;
                foreach ($built as [$q, $m]) {
                    if ($group === null || $lastType !== $m['qtype']) {
                        $group = DB::table('exam_groups')->insertGetId([
                            'part_id' => $part->id, 'position' => $gpos++, 'instruction' => null, 'qtype' => $m['qtype'],
                            'config' => null, 'created_at' => now(), 'updated_at' => now(),
                        ]);
                        $lastType = $m['qtype'];
                    }
                    DB::table('exam_questions')->insert([
                        'group_id' => $group, 'number' => ++$number, 'prompt' => $m['prompt'],
                        'options' => $m['options'] === null ? null : json_encode($m['options'], JSON_UNESCAPED_UNICODE),
                        'answer' => json_encode($m['answer'], JSON_UNESCAPED_UNICODE),
                        'marks' => $m['marks'], 'explanation' => $m['explanation'],
                        'classplus_id' => (string) $q['question_id'], 'created_at' => now(), 'updated_at' => now(),
                    ]);
                    $this->report['questions']['created']++;
                }
            }
        }
        $bar->finish();
    }

    /** @return array|string array = mapped question, string = reason it is skipped */
    private function mapQuestion(array $q, array $opts): array|string
    {
        $type = (string) ($q['type'] ?? '');
        $html = (string) ($q['question_html'] ?? '');
        $text = $this->s($q['question_text'] ?? '');
        $prompt = str_contains($html, '<img') ? $this->cleanHtml($html) : e($text !== '' ? $text : strip_tags($html));
        $marks = (float) ($q['positive_marks'] ?? 1) ?: 1.0;
        $sol = $this->s($q['solution_html'] ?? '') !== '' ? $this->cleanHtml((string) $q['solution_html']) : ($this->s($q['solution_text'] ?? '') ?: null);
        usort($opts, fn ($a, $b) => [(int) $a['order'], (string) $a['label']] <=> [(int) $b['order'], (string) $b['label']]);
        $optText = fn ($o) => $this->s($o['text'] ?? '') !== '' ? $this->s($o['text']) : trim(strip_tags((string) ($o['html'] ?? '')));
        $correct = array_values(array_filter($opts, fn ($o) => (string) ($o['is_correct'] ?? '0') === '1'));

        if ($type === 'comprehension') {
            return 'comprehension heading with no answer options (paragraph kept as passage)';
        }
        if (in_array($type, ['multiple_choice', 'true_false'], true)) {
            $texts = array_values(array_filter(array_map($optText, $opts), fn ($t) => $t !== ''));
            if (count($texts) < 2) {
                return 'fewer than 2 options';
            }
            if (!$correct) {
                return 'no correct option marked';
            }
            return ['qtype' => 'mcq_single', 'prompt' => $prompt, 'options' => $texts, 'answer' => [$optText($correct[0])],
                'marks' => $marks, 'explanation' => $sol];
        }
        if (in_array($type, ['fill_ups', 'integer'], true)) {
            $ans = $correct ? $optText($correct[0]) : ($opts ? $optText($opts[0]) : '');
            if ($ans === '') {
                return 'no answer key';
            }
            return ['qtype' => $type === 'integer' ? 'short_answer' : 'completion', 'prompt' => $prompt, 'options' => null,
                'answer' => [$ans], 'marks' => $marks, 'explanation' => $sol];
        }
        return 'unsupported question type ' . $type;
    }

    private function stageOptions(): void
    {
        // options are consumed while building questions; this stage only accounts for them
        $this->stat('options', count($this->t['options']));
        $tests = $this->ownTestsWithQuestions();
        $qids = [];
        foreach ($this->t['questions'] as $q) {
            if (isset($tests[(string) $q['test_id']])) {
                $qids[(string) $q['question_id']] = true;
            }
        }
        foreach ($this->t['options'] as $o) {
            if (!isset($qids[(string) $o['question_id']])) {
                $this->skip('options', 'belongs to a question that is not imported');
            } else {
                $this->report['options']['created']++;
            }
        }
        $this->report['options']['reasons']['(embedded in questions)'] = $this->report['options']['created'];
    }

    // ---- people

    private function phone10($v): string
    {
        $d = preg_replace('/\D+/', '', (string) $v);
        return strlen($d) > 10 ? substr($d, -10) : $d;
    }

    private function stageStudents(): void
    {
        $rows = $this->t['students'];
        $this->stat('students', count($rows));
        $byPhone = [];
        $byEmail = [];
        foreach (DB::table('users')->select('id', 'email', 'phone', 'role', 'classplus_id')->get() as $u) {
            $p = $this->phone10($u->phone);
            if ($p !== '') {
                $byPhone[$p][] = $u;
            }
            $byEmail[mb_strtolower($u->email)] = $u;
        }
        $this->facts['students_created'] = $this->facts['students_created'] ?? 0;
        $this->facts['students_matched'] = $this->facts['students_matched'] ?? 0;
        $this->facts['students_placeholder_email'] = $this->facts['students_placeholder_email'] ?? 0;
        $this->map('users');
        $bar = $this->bar('students', count($rows));
        foreach ($rows as $s) {
            $bar->advance();
            // 7 students in the export have no student_id: key them by their ClassPlus user_id instead
            $cid = 's_' . ($this->s($s['student_id'] ?? '') !== '' ? $s['student_id'] : 'u' . $this->s($s['user_id'] ?? ''));
            try {
                if (isset($this->maps['users'][$cid])) {
                    $this->report['students']['updated']++;
                    continue;
                }
                $p10 = $this->phone10($s['mobile'] ?? '');
                $email = mb_strtolower($this->s($s['email'] ?? ''));
                $match = null;
                foreach ($byPhone[$p10] ?? [] as $u) {
                    if ($u->role === 'student') {
                        $match = $u;
                        break;
                    }
                }
                if (!$match && $email !== '' && isset($byEmail[$email]) && $byEmail[$email]->role === 'student') {
                    $match = $byEmail[$email];
                }
                if ($match) {
                    if (!$match->classplus_id) {
                        DB::table('users')->where('id', $match->id)->update(['classplus_id' => $cid]);
                    }
                    $this->maps['users'][$cid] = $match->id;
                    $this->facts['students_matched']++;
                    $this->report['students']['updated']++;
                    continue;
                }
                $placeholder = false;
                if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || isset($byEmail[$email])) {
                    if ($email !== '' && isset($byEmail[$email])) {
                        $this->log->warning("[students] email $email belongs to a non-student user; created with a placeholder email ({$s['student_id']})");
                    }
                    $email = 'cp' . substr($cid, 2) . '@' . self::PLACEHOLDER_DOMAIN;
                    $placeholder = true;
                }
                $name = $this->s($s['name'] ?? '', 250) ?: 'Student ' . $p10;
                [$id] = $this->upsert('users', $cid, [
                    'role' => 'student', 'email' => $email, 'status' => 1, 'name' => $name,
                    'phone' => $this->s($s['mobile'] ?? '') !== '' ? '+' . ltrim($this->s($s['mobile']), '+') : null,
                    'password' => Hash::make(Str::random(48)),
                    'classplus_placeholder_email' => $placeholder ? 1 : 0,
                ], 'students');
                $byEmail[$email] = (object) ['id' => $id, 'role' => 'student'];
                $this->facts['students_created']++;
                $placeholder && $this->facts['students_placeholder_email']++;
            } catch (Throwable $e) {
                $this->skip('students', 'error: ' . $e->getMessage(), (string) $s['student_id']);
            }
        }
        $bar->finish();
    }

    private function stageBatches(): void
    {
        $this->plan();
        $this->stat('batches', count($this->t['batches']));
        foreach ($this->t['batches'] as $b) {
            try {
                $courseId = $this->courseDbId($this->batchCourse[(string) $b['batch_id']]);
                if (!$courseId) {
                    $this->skip('batches', 'course not imported yet', (string) $b['batch_id']);
                    continue;
                }
                $name = $this->s($b['name'] ?? '', 250) ?: 'Batch ' . $b['batch_code'];
                $start = substr($this->s($b['created_at'] ?? ''), 0, 10);
                $this->upsert('batches', 'b_' . $b['batch_id'], [
                    'batch' => $name, 'slug' => (Str::slug($name) ?: 'batch') . '-' . $b['batch_id'], 'level' => 'beginner',
                    'language' => 'english', 'course_id' => $courseId,
                    'number_od_students' => (int) ($b['student_count'] ?? 0),
                    'start' => preg_match('/^\d{4}-\d{2}-\d{2}$/', $start) ? $start : null,
                ], 'batches');
            } catch (Throwable $e) {
                $this->skip('batches', 'error: ' . $e->getMessage(), (string) $b['batch_id']);
            }
        }
    }

    private function stageEnrolments(): void
    {
        $this->plan();
        $this->stat('enrolments', count($this->t['enrolments']));
        $users = $this->map('users');
        $batches = $this->map('batches');
        foreach ($this->t['enrolments'] as $e) {
            try {
                $uid = $users['s_' . $e['student_id']] ?? null;
                $courseCid = $this->batchCourse[(string) $e['batch_id']] ?? null;
                $courseId = $courseCid ? $this->courseDbId($courseCid) : null;
                if (!$uid) {
                    $this->skip('enrolments', 'student not imported', (string) $e['enrolment_id']);
                    continue;
                }
                if (!$courseId) {
                    $this->skip('enrolments', 'batch course not imported', (string) $e['enrolment_id']);
                    continue;
                }
                $this->upsert('enrollments', (string) $e['enrolment_id'], [
                    'user_id' => $uid, 'course_id' => $courseId, 'batch_id' => $batches['b_' . $e['batch_id']] ?? null,
                    'enrollment_type' => 'free', 'entry_date' => (string) time(), 'expiry_date' => null,
                    'classplus_status' => $this->s($e['status'] ?? '') ?: 'active',
                ], 'enrolments');
            } catch (Throwable $ex) {
                $this->skip('enrolments', 'error: ' . $ex->getMessage(), (string) $e['enrolment_id']);
            }
        }
    }

    private function stageCourseEnrolments(): void
    {
        $this->plan();
        $this->stat('course_enrolments', count($this->t['course_enrolments']));
        $users = $this->map('users');
        $this->stat('payments');
        foreach ($this->t['course_enrolments'] as $e) {
            $cid = (string) $e['course_enrolment_id'];
            try {
                if ($this->isResoldCourse($e['course_id'])) {
                    $this->skip('course_enrolments', 'resold course (not imported, by decision)', $cid);
                    continue;
                }
                $uid = $users['s_' . $e['student_id']] ?? null;
                $courseId = $this->courseDbId('c_' . $e['course_id']);
                if (!$uid) {
                    $this->skip('course_enrolments', 'student not imported', $cid);
                    continue;
                }
                if (!$courseId) {
                    $this->skip('course_enrolments', 'course not imported', $cid);
                    continue;
                }
                $buy = strtotime($this->s($e['buy_date'] ?? '') . ' 00:00:00') ?: time();
                $exp = $this->s($e['expiry_date'] ?? '') !== '' ? strtotime($this->s($e['expiry_date']) . ' 23:59:59') : null;
                if ($exp && $exp > strtotime('+' . self::LIFETIME_YEARS . ' years', $buy)) {
                    $exp = null; // ClassPlus "lifetime" (about 30 years)
                }
                $paid = (float) ($e['amount_paid'] ?? 0);
                $status = (string) ($e['is_access_revoked'] ?? '0') === '1' ? 'revoked'
                    : ((string) ($e['is_expired'] ?? '0') === '1' ? 'expired' : ((string) ($e['is_active'] ?? '0') === '1' ? 'active' : 'inactive'));
                $this->upsert('enrollments', $cid, [
                    'user_id' => $uid, 'course_id' => $courseId, 'enrollment_type' => $paid > 0 ? 'paid' : 'free',
                    'entry_date' => (string) $buy, 'expiry_date' => $exp, 'classplus_status' => $status,
                ], 'course_enrolments');
                if ($paid > 0) {
                    $this->report['payments']['expected']++;
                    $this->upsert('payment_histories', $cid, [
                        'user_id' => $uid, 'course_id' => $courseId, 'payment_type' => 'classplus', 'amount' => $paid,
                        'admin_revenue' => $paid, 'instructor_revenue' => 0, 'tax' => 0, 'instructor_payment_status' => 0,
                        'transaction_id' => $this->s($e['order_id'] ?? '', 250) ?: null,
                        'invoice' => $this->s($e['receipt_url'] ?? '', 250) ?: null,
                        'date_added' => $buy, 'last_modified' => $buy,
                    ], 'payments');
                }
            } catch (Throwable $ex) {
                $this->skip('course_enrolments', 'error: ' . $ex->getMessage(), $cid);
            }
        }
    }

    private function stageResults(): void
    {
        $this->plan();
        $this->stat('results', count($this->t['results']));
        $users = $this->map('users');
        $tests = $this->map('exam_tests');
        $this->map('exam_attempts');
        foreach ($this->t['results'] as $r) {
            $cid = 'r_' . $r['result_id'];
            try {
                $uid = $users['s_' . $r['student_id']] ?? null;
                $testId = $tests['t_' . $r['test_id']] ?? null;
                if (!$uid) {
                    $this->skip('results', 'student is not in the ClassPlus students export', (string) $r['student_id']);
                    continue;
                }
                if (!$testId) {
                    $this->skip('results', 'test not imported', (string) $r['test_id']);
                    continue;
                }
                $taken = max(0, (int) ($r['time_taken_sec'] ?? 0));
                $submitted = now();
                $this->upsert('exam_attempts', $cid, [
                    'user_id' => $uid, 'test_id' => $testId, 'test_version' => 1, 'mode' => 'exam', 'status' => 'submitted',
                    'started_at' => $submitted->copy()->subSeconds($taken), 'submitted_at' => $submitted,
                    'raw_score' => (float) ($r['marks_scored'] ?? 0), 'max_score' => (float) ($r['max_marks'] ?? 0), 'band' => null,
                    'result' => json_encode([
                        'source' => 'classplus', 'rank' => $r['rank'] ?? null, 'grade' => $r['grade'] ?? null,
                        'accuracy' => $r['accuracy'] ?? null, 'time_taken_sec' => $taken, 'student_name' => $r['student_name'] ?? null,
                    ], JSON_UNESCAPED_UNICODE),
                    'blur_count' => 0,
                ], 'results');
            } catch (Throwable $ex) {
                $this->skip('results', 'error: ' . $ex->getMessage(), $cid);
            }
        }
    }

    // ------------------------------------------------------------------ report

    public function markdown(array $extra = []): string
    {
        $o = ["# ClassPlus import report", '', 'Generated: ' . now()->toDateTimeString() . ($this->dry ? ' (dry-run, nothing saved)' : ''), ''];
        $o[] = '| Stage | Expected | Created | Updated | Skipped |';
        $o[] = '|---|---:|---:|---:|---:|';
        foreach ($this->report as $stage => $r) {
            $o[] = "| $stage | {$r['expected']} | {$r['created']} | {$r['updated']} | {$r['skipped']} |";
        }
        $o[] = '';
        $o[] = '## Skip reasons';
        foreach ($this->report as $stage => $r) {
            foreach ($r['reasons'] as $why => $n) {
                $o[] = "- **$stage**: $why: $n";
            }
        }
        $o[] = '';
        $o[] = '## Facts';
        foreach ($this->facts as $k => $v) {
            if (!is_array($v)) {
                $o[] = "- $k: $v";
            } else {
                $o[] = "- $k: " . count($v);
            }
        }
        foreach ($extra as $line) {
            $o[] = $line;
        }
        return implode("\n", $o) . "\n";
    }
}
