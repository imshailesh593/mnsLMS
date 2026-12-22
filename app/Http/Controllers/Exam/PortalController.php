<?php

namespace App\Http\Controllers\Exam;

use App\Http\Controllers\Controller;
use App\Models\Exam\ExamAttempt;
use App\Models\Exam\ExamSeries;
use App\Models\Exam\ExamTest;
use App\Models\Exam\ExamType;
use App\Models\Exam\SeriesEntitlement;
use App\Services\Exam\AttemptService;
use App\Services\Exam\BandConverter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Student-facing test portal: dashboard, mock tests, section tests, band calculator. */
class PortalController extends Controller
{
    public const SKILLS = ['listening', 'reading', 'writing', 'speaking'];

    public function __construct(private AttemptService $svc) {}

    /** Selected exam module (ielts_academic, oet, ...) kept in the session. */
    private function module(Request $request): array
    {
        $types = ExamType::where('active', 1)->orderBy('id')->get();
        $code  = $request->query('exam', session('exam_module'));
        $type  = $types->firstWhere('code', $code) ?? $types->first();
        if ($type) {
            session(['exam_module' => $type->code]);
        }
        return [$types, $type];
    }

    private function unlockedSeriesTestIds(int $userId): array
    {
        return DB::table('exam_series_items')
            ->join('exam_series', 'exam_series.id', '=', 'exam_series_items.series_id')
            ->join('exam_entitlements as e', 'e.series_id', '=', 'exam_series.id')
            ->where('e.user_id', $userId)->where(fn($q) => $q->whereNull('e.valid_until')->orWhere('e.valid_until', '>', now()))
            ->pluck('exam_series_items.test_id')->all();
    }

    /** Decorate tests with the user's status, best band and the number of students who tried them. */
    private function decorate($tests, int $userId)
    {
        $ids      = $tests->pluck('id');
        $mine     = ExamAttempt::where('user_id', $userId)->whereIn('test_id', $ids)->orderBy('id')->get()->groupBy('test_id');
        $students = ExamAttempt::whereIn('test_id', $ids)->select('test_id', DB::raw('count(distinct user_id) n'))->groupBy('test_id')->pluck('n', 'test_id');
        return $tests->map(function ($t) use ($mine, $students) {
            $a = $mine->get($t->id, collect());
            $live = $a->firstWhere('status', 'in_progress');
            $done = $a->where('status', 'submitted');
            $t->p_status   = $live ? 'paused' : ($done->count() ? 'completed' : 'not_started');
            $t->p_live_id  = $live?->id;
            $t->p_band     = $done->pluck('band')->filter(fn($b) => $b !== null)->max();
            $t->p_last_id  = $done->last()?->id;
            $t->p_students = (int) ($students[$t->id] ?? 0);
            return $t;
        });
    }

    private function filtered(Request $request, $tests)
    {
        if ($s = $request->query('status')) {
            $tests = $tests->where('p_status', $s);
        }
        if ($d = $request->query('difficulty')) {
            $tests = $tests->where('difficulty', $d);
        }
        if ($q = trim((string) $request->query('q'))) {
            $tests = $tests->filter(fn($t) => stripos($t->title, $q) !== false);
        }
        return $tests->values();
    }

    private function paginate($items, Request $request, int $per = 10)
    {
        $page = max(1, (int) $request->query('page', 1));
        return new \Illuminate\Pagination\LengthAwarePaginator(
            $items->forPage($page, $per)->values(), $items->count(), $per, $page,
            ['path' => $request->url(), 'query' => $request->except('page')]
        );
    }

    public function dashboard(Request $request)
    {
        [$types, $type] = $this->module($request);
        $user = $request->user();
        $all  = ExamTest::published()->where('exam_type_id', $type?->id)->get();
        $tests = $this->decorate($all, $user->id);

        $mock    = $tests->where('skill', 'full');
        $section = $tests->whereIn('skill', self::SKILLS);

        $attempts = ExamAttempt::with('test')->where('user_id', $user->id)->where('status', 'submitted')
            ->whereHas('test', fn($q) => $q->where('exam_type_id', $type?->id))->orderBy('id')->get();
        $mockBands = $attempts->filter(fn($a) => $a->test && $a->test->skill === 'full' && $a->band !== null);
        $bySkill = [];
        foreach (self::SKILLS as $sk) {
            $bySkill[$sk] = $attempts->filter(fn($a) => $a->test && $a->test->skill === $sk && $a->band !== null)
                ->map(fn($a) => ['label' => $a->submitted_at?->format('d M'), 'band' => (float) $a->band])->values()->all();
        }
        $weekDone = ExamAttempt::where('user_id', $user->id)->where('status', 'submitted')->where('submitted_at', '>=', now()->startOfWeek())->count();

        return view('exam.portal.dashboard', [
            'types' => $types, 'type' => $type, 'active' => 'dashboard',
            'mockTotal' => $mock->count(), 'mockDone' => $mock->where('p_status', 'completed')->count(),
            'secTotal' => $section->count(), 'secDone' => $section->where('p_status', 'completed')->count(),
            'avg' => $mockBands->count() ? round($mockBands->avg(fn($a) => (float) $a->band) * 2) / 2 : null,
            'high' => $mockBands->max(fn($a) => (float) $a->band), 'low' => $mockBands->min(fn($a) => (float) $a->band),
            'mockSeries' => $mockBands->map(fn($a) => ['label' => $a->submitted_at?->format('d M'), 'band' => (float) $a->band])->values()->all(),
            'bySkill' => $bySkill, 'weekDone' => $weekDone,
            'recent' => ExamAttempt::with('test')->where('user_id', $user->id)->orderByDesc('id')->limit(6)->get(),
        ]);
    }

    public function mockTests(Request $request)
    {
        [$types, $type] = $this->module($request);
        $user = $request->user();
        $tests = $this->decorate(ExamTest::published()->where('exam_type_id', $type?->id)->where('skill', 'full')->orderBy('id')->get(), $user->id);
        $counts = ['total' => $tests->count(), 'completed' => $tests->where('p_status', 'completed')->count(),
                   'paused' => $tests->where('p_status', 'paused')->count(), 'not_started' => $tests->where('p_status', 'not_started')->count()];
        $unlocked = $this->unlockedSeriesTestIds($user->id);
        $rows = $this->paginate($this->filtered($request, $tests), $request);
        return view('exam.portal.list', ['types' => $types, 'type' => $type, 'active' => 'mock', 'title' => 'Mock Test',
            'note' => 'Full-length tests: Listening, Reading, Writing and Speaking', 'rows' => $rows, 'counts' => $counts,
            'unlocked' => $unlocked, 'svc' => $this->svc, 'user' => $user, 'skillTabs' => false, 'skill' => null]);
    }

    public function sectionTests(Request $request)
    {
        [$types, $type] = $this->module($request);
        $user  = $request->user();
        $skill = in_array($request->query('skill'), self::SKILLS, true) ? $request->query('skill') : 'listening';
        $tests = $this->decorate(ExamTest::published()->where('exam_type_id', $type?->id)->where('skill', $skill)->orderBy('id')->get(), $user->id);
        $counts = ['total' => $tests->count(), 'completed' => $tests->where('p_status', 'completed')->count(),
                   'paused' => $tests->where('p_status', 'paused')->count(), 'not_started' => $tests->where('p_status', 'not_started')->count()];
        $rows = $this->paginate($this->filtered($request, $tests), $request);
        return view('exam.portal.list', ['types' => $types, 'type' => $type, 'active' => 'section', 'title' => 'Section Test',
            'note' => 'Practise one skill at a time', 'rows' => $rows, 'counts' => $counts,
            'unlocked' => $this->unlockedSeriesTestIds($user->id), 'svc' => $this->svc, 'user' => $user, 'skillTabs' => true, 'skill' => $skill]);
    }

    public function series(Request $request)
    {
        [$types, $type] = $this->module($request);
        $series = ExamSeries::where('status', 'published')->where('exam_type_id', $type?->id)->with('examType')->withCount('tests')->get();
        $owned  = SeriesEntitlement::where('user_id', $request->user()->id)->where(fn($q) => $q->whereNull('valid_until')->orWhere('valid_until', '>', now()))->pluck('series_id')->all();
        return view('exam.portal.series', ['types' => $types, 'type' => $type, 'active' => 'series', 'series' => $series, 'owned' => $owned]);
    }

    public function results(Request $request)
    {
        [$types, $type] = $this->module($request);
        $attempts = ExamAttempt::with('test')->where('user_id', $request->user()->id)->orderByDesc('id')->paginate(15);
        return view('exam.portal.results', ['types' => $types, 'type' => $type, 'active' => 'results', 'attempts' => $attempts]);
    }

    public function bandCalculator(Request $request)
    {
        [$types, $type] = $this->module($request);
        return view('exam.portal.calculator', ['types' => $types, 'type' => $type, 'active' => 'calculator']);
    }
}
