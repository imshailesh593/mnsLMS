<?php

namespace App\Http\Controllers\Exam;

use App\Http\Controllers\Controller;
use App\Models\Exam\ExamQuestion;
use App\Models\Exam\ExamTest;
use App\Services\Exam\McqExamService;
use App\Services\Exam\McqParser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Admin builder for MCQ exams. Every route re-checks the test is an MCQ exam so IELTS/OET tests are untouchable here. */
class McqExamController extends Controller
{
    public function __construct(private McqExamService $svc) {}

    private function mcq(ExamTest $test): ExamTest
    {
        abort_unless(McqExamService::isMcqExam($test), 404);
        return $test;
    }

    private function rules(): array
    {
        return [
            'title' => 'required|string|max:200', 'description' => 'nullable|string|max:5000',
            'duration_minutes' => 'required|integer|min:1|max:600', 'is_free' => 'nullable|boolean',
            'pass_percent' => 'nullable|numeric|min:0|max:100', 'negative_percent' => 'nullable|integer|min:0|max:100',
            'shuffle_questions' => 'nullable|boolean', 'shuffle_options' => 'nullable|boolean',
            'max_attempts' => 'nullable|integer|min:1|max:100', 'show_answers' => 'required|in:after_submit,never',
            'start_at' => 'nullable|date', 'end_at' => 'nullable|date|after:start_at', 'course_id' => 'nullable|integer|exists:courses,id',
        ];
    }

    private function settings(Request $r): array
    {
        $d = $r->validate($this->rules());
        foreach (['is_free', 'shuffle_questions', 'shuffle_options'] as $b) { $d[$b] = $r->boolean($b); }
        $d['negative_percent'] = (int) ($d['negative_percent'] ?? 0);
        return $d;
    }

    private function courses()
    {
        return DB::table('courses')->orderBy('title')->get(['id', 'title']);
    }

    public function index()
    {
        $tests = ExamTest::where('exam_type_id', McqExamService::typeId())->orderByDesc('id')->get();
        $stats = DB::table('exam_attempts')->whereIn('test_id', $tests->pluck('id'))->whereNull('part_id')->where('status', 'submitted')
            ->selectRaw('test_id, count(*) c')->groupBy('test_id')->pluck('c', 'test_id');
        $qc = DB::table('exam_questions as q')->join('exam_groups as g', 'g.id', '=', 'q.group_id')->join('exam_parts as p', 'p.id', '=', 'g.part_id')
            ->join('exam_sections as s', 's.id', '=', 'p.section_id')->whereIn('s.test_id', $tests->pluck('id'))
            ->selectRaw('s.test_id, count(*) c')->groupBy('s.test_id')->pluck('c', 'test_id');
        return view('admin.mcq.index', compact('tests', 'stats', 'qc'));
    }

    public function create()
    {
        return view('admin.mcq.edit', ['test' => null, 'questions' => collect(), 'courses' => $this->courses(), 'total' => 0]);
    }

    public function store(Request $request)
    {
        $t = $this->svc->create($this->settings($request), $request->user()->id);
        return redirect()->route('admin.mcq.edit', $t->id)->with('success', 'Exam created. Now add questions.');
    }

    public function edit(ExamTest $test)
    {
        $this->mcq($test);
        $questions = $this->svc->questions($test)->map(function ($q) {
            $q->text = html_entity_decode(trim(strip_tags(preg_replace('#<br\s*/?>#i', "\n", (string) $q->prompt))), ENT_QUOTES);
            return $q;
        });
        $attempts = DB::table('exam_attempts')->where('test_id', $test->id)->whereNull('part_id')->where('status', 'submitted')->count();
        return view('admin.mcq.edit', ['test' => $test, 'questions' => $questions, 'courses' => $this->courses(), 'total' => $this->svc->totalMarks($test), 'attempts' => $attempts]);
    }

    public function update(Request $request, ExamTest $test)
    {
        $this->svc->update($this->mcq($test), $this->settings($request));
        return back()->with('success', 'Settings saved.');
    }

    private function questionData(Request $r): array
    {
        $d = $r->validate([
            'prompt' => 'required|string|max:5000', 'options' => 'required|array|max:6', 'options.*' => 'nullable|string|max:1000',
            'correct' => 'required|array|min:1', 'correct.*' => 'integer|min:0|max:5',
            'marks' => 'nullable|numeric|min:0.01|max:100', 'explanation' => 'nullable|string|max:5000',
        ], ['correct.required' => 'Tick at least one correct option.']);
        $filled = array_filter(array_map('trim', $d['options']), fn($o) => $o !== '');
        if (count($filled) < 2) {
            abort(back()->withInput()->with('error', 'Provide at least two options.'));
        }
        $okCorrect = array_filter($d['correct'], fn($i) => isset($d['options'][$i]) && trim($d['options'][$i]) !== '');
        if (!$okCorrect) {
            abort(back()->withInput()->with('error', 'The correct option cannot be empty.'));
        }
        return $d;
    }

    public function addQuestion(Request $request, ExamTest $test)
    {
        $this->svc->addQuestion($this->mcq($test), $this->questionData($request));
        return back()->with('success', 'Question added.');
    }

    public function updateQuestion(Request $request, ExamTest $test, ExamQuestion $question)
    {
        $this->mcq($test);
        abort_unless($this->svc->questions($test)->contains('id', $question->id), 404);
        $this->svc->updateQuestion($test, $question, $this->questionData($request));
        return back()->with('success', 'Question updated.');
    }

    public function deleteQuestion(ExamTest $test, ExamQuestion $question)
    {
        $this->mcq($test);
        abort_unless($this->svc->questions($test)->contains('id', $question->id), 404);
        $this->svc->deleteQuestion($test, $question);
        return back()->with('success', 'Question deleted.');
    }

    public function moveQuestion(Request $request, ExamTest $test, ExamQuestion $question)
    {
        $this->mcq($test);
        abort_unless($this->svc->questions($test)->contains('id', $question->id), 404);
        $this->svc->move($test, $question, $request->input('dir') === 'up' ? 'up' : 'down');
        return back();
    }

    public function importForm(ExamTest $test)
    {
        return view('admin.mcq.import', ['test' => $this->mcq($test), 'parsed' => null, 'text' => '']);
    }

    /** step=preview parses and shows errors; step=confirm re-parses the same text and saves (never trusts a client-supplied parse). */
    public function import(Request $request, ExamTest $test)
    {
        $this->mcq($test);
        $request->validate(['file' => 'nullable|file|max:2048', 'text' => 'nullable|string|max:300000']);
        $text = (string) $request->input('text', '');
        $isCsv = false;
        if ($request->hasFile('file')) {
            $text = (string) file_get_contents($request->file('file')->getRealPath());
            $isCsv = strtolower($request->file('file')->getClientOriginalExtension()) === 'csv';
        } elseif ($request->boolean('is_csv')) {
            $isCsv = true;
        }
        if (trim($text) === '') {
            return back()->with('error', 'Paste questions or choose a file.');
        }
        $parsed = $isCsv ? McqParser::parseCsv($text) : McqParser::parseText($text);
        if ($request->input('step') === 'confirm') {
            if ($parsed['errors'] || !$parsed['questions']) {
                return view('admin.mcq.import', ['test' => $test, 'parsed' => $parsed, 'text' => $text, 'isCsv' => $isCsv]);
            }
            $n = $this->svc->addMany($test, $parsed['questions']);
            return redirect()->route('admin.mcq.edit', $test->id)->with('success', "$n questions added.");
        }
        return view('admin.mcq.import', ['test' => $test, 'parsed' => $parsed, 'text' => $text, 'isCsv' => $isCsv]);
    }

    public function togglePublish(ExamTest $test)
    {
        $this->mcq($test);
        if ($test->status !== 'published' && $this->svc->questions($test)->isEmpty()) {
            return back()->with('error', 'Add at least one question before publishing.');
        }
        $test->forceFill(['status' => $test->status === 'published' ? 'draft' : 'published'])->save();
        return back()->with('success', $test->status === 'published' ? 'Published.' : 'Unpublished.');
    }

    public function destroy(ExamTest $test)
    {
        $this->mcq($test);
        if (DB::table('exam_attempts')->where('test_id', $test->id)->exists()) {
            return back()->with('error', 'This exam has attempts. Unpublish it instead of deleting.');
        }
        DB::transaction(function () use ($test) {
            DB::table('exam_sections')->where('test_id', $test->id)->delete();   // parts → groups → questions cascade
            $test->delete();
        });
        return redirect()->route('admin.mcq.index')->with('success', 'Exam deleted.');
    }

    /* ---------- results ---------- */

    private function resultRows(ExamTest $test)
    {
        $rows = DB::table('exam_attempts as a')->join('users as u', 'u.id', '=', 'a.user_id')
            ->where('a.test_id', $test->id)->whereNull('a.part_id')->where('a.status', 'submitted')
            ->select('a.id', 'u.name', 'u.email', 'a.raw_score', 'a.max_score', 'a.started_at', 'a.submitted_at')->get()
            ->map(function ($r) use ($test) {
                $r->pct = (float) $r->max_score > 0 ? round($r->raw_score / $r->max_score * 100, 1) : 0.0;
                $r->seconds = ($r->started_at && $r->submitted_at) ? max(0, strtotime($r->submitted_at) - strtotime($r->started_at)) : null;
                $r->passed = $test->pass_percent ? $r->pct >= (float) $test->pass_percent : null;
                return $r;
            })->sortBy([['raw_score', 'desc'], ['seconds', 'asc']])->values();
        $rank = 0;
        foreach ($rows as $r) { $r->rank = ++$rank; }
        return $rows;
    }

    public function results(ExamTest $test)
    {
        $this->mcq($test);
        $rows = $this->resultRows($test);
        $acc = DB::table('exam_answers as an')->join('exam_attempts as a', 'a.id', '=', 'an.attempt_id')->join('exam_questions as q', 'q.id', '=', 'an.question_id')
            ->where('a.test_id', $test->id)->whereNull('a.part_id')->where('a.status', 'submitted')
            ->selectRaw('q.id, q.number, q.prompt, count(*) answered, sum(an.is_correct = 1) correct')->groupBy('q.id', 'q.number', 'q.prompt')->orderBy('q.number')->get();
        $stats = [
            'count' => $rows->count(), 'avg' => $rows->count() ? round($rows->avg('pct'), 1) : 0,
            'pass' => $test->pass_percent && $rows->count() ? round($rows->where('passed', true)->count() / $rows->count() * 100) : null,
            'high' => $rows->max('pct'), 'low' => $rows->min('pct'),
        ];
        return view('admin.mcq.results', compact('test', 'rows', 'acc', 'stats'));
    }

    public function exportCsv(ExamTest $test)
    {
        $this->mcq($test);
        $rows = $this->resultRows($test);
        return response()->streamDownload(function () use ($rows, $test) {
            $o = fopen('php://output', 'w');
            fputcsv($o, ['Rank', 'Name', 'Email', 'Score', 'Out of', 'Percent', 'Result', 'Time (sec)', 'Submitted']);
            foreach ($rows as $r) {
                // neutralise spreadsheet formula injection in student-controlled text
                $safe = fn($v) => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'" . $v : $v;
                fputcsv($o, [$r->rank, $safe($r->name), $safe($r->email), $r->raw_score, $r->max_score, $r->pct,
                    $r->passed === null ? '' : ($r->passed ? 'Pass' : 'Fail'), $r->seconds, $r->submitted_at]);
            }
            fclose($o);
        }, 'mcq-results-' . $test->id . '.csv', ['Content-Type' => 'text/csv']);
    }
}
