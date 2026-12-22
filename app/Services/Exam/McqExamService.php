<?php

namespace App\Services\Exam;

use App\Models\Exam\ExamPart;
use App\Models\Exam\ExamQuestion;
use App\Models\Exam\ExamSection;
use App\Models\Exam\ExamTest;
use App\Models\Exam\ExamType;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Admin-built MCQ exams. They are ordinary engine tests (exam type "mcq", one section, one part) so the
 * runner, autosave, scoring and results all work unchanged. Questions are kept as ONE flat list;
 * normalize() re-chunks them into groups of consecutive same-type questions and renumbers 1..n.
 */
class McqExamService
{
    public const CODE = 'mcq';
    public const SETTINGS = ['title', 'description', 'duration_minutes', 'is_free', 'pass_percent', 'negative_percent',
        'shuffle_questions', 'shuffle_options', 'max_attempts', 'show_answers', 'start_at', 'end_at', 'course_id'];

    public static function typeId(): int
    {
        return (int) (ExamType::where('code', self::CODE)->value('id')
            ?? ExamType::create(['code' => self::CODE, 'name' => 'MCQ Exams', 'active' => true])->id);
    }

    public static function isMcqExam(ExamTest $t): bool
    {
        return (int) $t->exam_type_id === self::typeId();
    }

    private function clean(array $s): array
    {
        $o = [];
        foreach (self::SETTINGS as $k) {
            if (array_key_exists($k, $s)) { $o[$k] = $s[$k]; }
        }
        foreach (['is_free', 'shuffle_questions', 'shuffle_options'] as $b) { if (isset($o[$b])) { $o[$b] = (bool) $o[$b]; } }
        foreach (['pass_percent', 'max_attempts', 'start_at', 'end_at', 'course_id', 'description'] as $n) {
            if (array_key_exists($n, $o) && ($o[$n] === '' || $o[$n] === null)) { $o[$n] = null; }
        }
        if (isset($o['negative_percent'])) { $o['negative_percent'] = max(0, min(100, (int) $o['negative_percent'])); }
        if (isset($o['duration_minutes'])) { $o['duration_minutes'] = max(1, min(600, (int) $o['duration_minutes'])); }
        if (isset($o['show_answers']) && !in_array($o['show_answers'], ['after_submit', 'never'], true)) { $o['show_answers'] = 'after_submit'; }
        return $o;
    }

    public function create(array $settings, ?int $userId): ExamTest
    {
        $o = $this->clean($settings);
        $t = new ExamTest();
        $t->forceFill($o + [
            'exam_type_id' => self::typeId(), 'skill' => 'full', 'slug' => Str::slug($o['title'] ?? 'mcq-exam') . '-' . Str::lower(Str::random(6)),
            'status' => 'draft', 'lock_sections' => false, 'transfer_minutes' => 0, 'created_by' => $userId,
        ])->save();
        return $t;
    }

    public function update(ExamTest $t, array $settings): ExamTest
    {
        $t->forceFill($this->clean($settings))->save();
        return $t;
    }

    /** Questions in exam order: [{id, number, qtype, prompt, options, answer, marks, explanation}] */
    public function questions(ExamTest $t)
    {
        return DB::table('exam_questions as q')->join('exam_groups as g', 'g.id', '=', 'q.group_id')
            ->join('exam_parts as p', 'p.id', '=', 'g.part_id')->join('exam_sections as s', 's.id', '=', 'p.section_id')
            ->where('s.test_id', $t->id)->orderBy('q.number')->orderBy('q.id')
            ->select('q.id', 'q.number', 'g.qtype', 'q.prompt', 'q.options', 'q.answer', 'q.marks', 'q.explanation')->get()
            ->map(function ($r) {
                $r->options = json_decode($r->options, true) ?: [];
                $r->answer = json_decode($r->answer, true) ?: [];
                return $r;
            });
    }

    public function totalMarks(ExamTest $t): float
    {
        return (float) $this->questions($t)->sum('marks');
    }

    private function part(ExamTest $t): ExamPart
    {
        $sec = ExamSection::where('test_id', $t->id)->orderBy('position')->first()
            ?? ExamSection::create(['test_id' => $t->id, 'title' => 'Questions', 'position' => 0, 'instructions' => null]);
        return ExamPart::where('section_id', $sec->id)->orderBy('position')->first()
            ?? ExamPart::create(['section_id' => $sec->id, 'title' => null, 'position' => 0]);
    }

    /** $d: prompt (plain text), options[] (2-6 strings), correct[] (0-based indexes), marks, explanation */
    private function shape(array $d): array
    {
        $opts = array_values(array_filter(array_map(fn($o) => trim((string) $o), (array) ($d['options'] ?? [])), fn($o) => $o !== ''));
        $correctIdx = [];
        $raw = array_map('intval', (array) ($d['correct'] ?? []));
        // "correct" indexes refer to the submitted option slots; remap to the cleaned list
        $slots = array_values(array_filter(array_keys((array) ($d['options'] ?? [])), fn($k) => trim((string) $d['options'][$k]) !== ''));
        foreach ($raw as $r) { $pos = array_search($r, $slots, true); if ($pos !== false) { $correctIdx[] = $pos; } }
        $answer = array_values(array_unique(array_map(fn($i) => $opts[$i], $correctIdx)));
        return [
            'prompt' => nl2br(e(trim((string) $d['prompt']))), 'options' => $opts, 'answer' => $answer,
            'marks' => max(0.01, min(100, (float) ($d['marks'] ?? 1))), 'explanation' => trim((string) ($d['explanation'] ?? '')) ?: null,
            'qtype' => count($answer) > 1 ? 'mcq_multi' : 'mcq_single',
        ];
    }

    public function addQuestion(ExamTest $t, array $d): ExamQuestion
    {
        return DB::transaction(function () use ($t, $d) {
            $s = $this->shape($d);
            $part = $this->part($t);
            $next = (int) $this->questions($t)->max('number') + 1;
            $g = \App\Models\Exam\ExamGroup::create(['part_id' => $part->id, 'position' => 9999, 'qtype' => $s['qtype'], 'instruction' => null, 'config' => null]);
            $q = ExamQuestion::create(['group_id' => $g->id, 'number' => $next, 'prompt' => $s['prompt'], 'options' => $s['options'],
                'answer' => $s['answer'], 'marks' => $s['marks'], 'explanation' => $s['explanation']]);
            $this->normalize($t);
            return $q;
        });
    }

    /** Bulk add from the parser (answers are option TEXTS here). */
    public function addMany(ExamTest $t, array $parsed): int
    {
        return DB::transaction(function () use ($t, $parsed) {
            $part = $this->part($t);
            $next = (int) $this->questions($t)->max('number');
            foreach ($parsed as $p) {
                $qtype = count($p['answer']) > 1 ? 'mcq_multi' : 'mcq_single';
                $g = \App\Models\Exam\ExamGroup::create(['part_id' => $part->id, 'position' => 9999, 'qtype' => $qtype, 'instruction' => null, 'config' => null]);
                ExamQuestion::create(['group_id' => $g->id, 'number' => ++$next, 'prompt' => nl2br(e($p['prompt'])), 'options' => $p['options'],
                    'answer' => $p['answer'], 'marks' => $p['marks'], 'explanation' => $p['explanation'] ?: null]);
            }
            $this->normalize($t);
            return count($parsed);
        });
    }

    public function updateQuestion(ExamTest $t, ExamQuestion $q, array $d): void
    {
        DB::transaction(function () use ($t, $q, $d) {
            $s = $this->shape($d);
            $q->forceFill(['prompt' => $s['prompt'], 'options' => $s['options'], 'answer' => $s['answer'], 'marks' => $s['marks'], 'explanation' => $s['explanation']])->save();
            DB::table('exam_groups')->where('id', $q->group_id)->update(['qtype' => $s['qtype']]);
            $this->normalize($t);
        });
    }

    public function deleteQuestion(ExamTest $t, ExamQuestion $q): void
    {
        DB::transaction(function () use ($t, $q) { $q->delete(); $this->normalize($t); });
    }

    public function move(ExamTest $t, ExamQuestion $q, string $dir): void
    {
        DB::transaction(function () use ($t, $q, $dir) {
            $list = $this->questions($t)->values();
            $i = $list->search(fn($r) => $r->id === $q->id);
            $j = $dir === 'up' ? $i - 1 : $i + 1;
            if ($i === false || $j < 0 || $j >= $list->count()) { return; }
            $a = $list[$i]; $b = $list[$j];
            DB::table('exam_questions')->where('id', $a->id)->update(['number' => $b->number]);
            DB::table('exam_questions')->where('id', $b->id)->update(['number' => $a->number]);
            $this->normalize($t);
        });
    }

    /** Renumber 1..n and rebuild groups so consecutive same-type questions share one group. */
    public function normalize(ExamTest $t): void
    {
        $part = $this->part($t);
        $list = $this->questions($t)->values();
        $old = DB::table('exam_groups')->where('part_id', $part->id)->pluck('id')->all();
        $instr = ['mcq_single' => 'Choose the correct answer.', 'mcq_multi' => 'Choose ALL the correct answers.'];
        $pos = 0; $n = 0; $curType = null; $curGroup = null;
        foreach ($list as $r) {
            if ($r->qtype !== $curType) {
                $curGroup = \App\Models\Exam\ExamGroup::create(['part_id' => $part->id, 'position' => $pos++, 'qtype' => $r->qtype, 'instruction' => $instr[$r->qtype] ?? null, 'config' => null])->id;
                $curType = $r->qtype;
            }
            DB::table('exam_questions')->where('id', $r->id)->update(['group_id' => $curGroup, 'number' => ++$n]);
        }
        DB::table('exam_groups')->whereIn('id', $old)->delete();   // now empty, nothing cascades
    }
}
