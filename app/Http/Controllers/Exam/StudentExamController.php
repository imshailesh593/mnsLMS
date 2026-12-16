<?php

namespace App\Http\Controllers\Exam;

use App\Http\Controllers\Controller;
use App\Models\Exam\ExamAttempt;
use App\Models\Exam\ExamPart;
use App\Models\Exam\ExamSeries;
use App\Models\Exam\ExamTest;
use App\Models\Exam\ExamType;
use App\Models\Exam\SeriesEntitlement;
use App\Services\Exam\AttemptService;
use App\Support\HtmlSanitizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\URL;

class StudentExamController extends Controller
{
    public function __construct(private AttemptService $svc) {}

    private function mine(ExamAttempt $attempt): ExamAttempt
    {
        abort_unless($attempt->user_id === auth()->id(), 404);
        return $attempt;
    }

    /* ---------- catalogue ---------- */

    public function index()
    {
        $types   = ExamType::where('active', 1)->get();
        $tests   = ExamTest::published()->with('examType')->orderBy('exam_type_id')->orderBy('skill')->orderBy('id')->get();
        $series  = ExamSeries::where('status', 'published')->with('examType')->withCount('tests')->get();
        $owned   = auth()->check()
            ? SeriesEntitlement::where('user_id', auth()->id())->where(fn($q) => $q->whereNull('valid_until')->orWhere('valid_until', '>', now()))->pluck('series_id')->all()
            : [];
        $recent  = auth()->check()
            ? ExamAttempt::with('test')->where('user_id', auth()->id())->orderByDesc('id')->limit(10)->get() : collect();
        return view('exam.index', compact('types', 'tests', 'series', 'owned', 'recent'));
    }

    public function show(string $slug)
    {
        $test = ExamTest::published()->where('slug', $slug)->with('examType')->firstOrFail();
        $can  = auth()->check() && $this->svc->canAccess(auth()->user(), $test);
        $live = auth()->check()
            ? ExamAttempt::where('user_id', auth()->id())->where('test_id', $test->id)->where('status', 'in_progress')->first() : null;
        $past = auth()->check()
            ? ExamAttempt::where('user_id', auth()->id())->where('test_id', $test->id)->where('status', 'submitted')->orderByDesc('id')->get() : collect();
        $series = DB::table('exam_series')->join('exam_series_items', 'exam_series.id', '=', 'exam_series_items.series_id')
            ->where('exam_series_items.test_id', $test->id)->where('exam_series.status', 'published')->select('exam_series.*')->get();
        return view('exam.show', compact('test', 'can', 'live', 'past', 'series'));
    }

    /* ---------- attempt lifecycle ---------- */

    public function start(Request $request, string $slug)
    {
        $test = ExamTest::published()->where('slug', $slug)->firstOrFail();
        abort_unless($this->svc->canAccess($request->user(), $test), 403, 'Purchase a test series to unlock this test.');
        $attempt = $this->svc->start($request->user(), $test, (string) $request->input('mode', 'exam'));
        return redirect()->route('exam.run', $attempt->id);
    }

    public function run(ExamAttempt $attempt)
    {
        $this->mine($attempt);
        if ($attempt->status === 'submitted') {
            return redirect()->route('exam.result', $attempt->id);
        }
        if ($attempt->deadline_at && now()->greaterThan($attempt->deadline_at->copy()->addSeconds(AttemptService::GRACE_SECONDS))) {
            $this->svc->finalize($attempt);
            return redirect()->route('exam.result', $attempt->id);
        }
        return view('exam.runner', ['attempt' => $attempt, 'test' => $attempt->test]);
    }

    /** Test structure WITHOUT answer keys + the student's saved answers. */
    public function data(ExamAttempt $attempt)
    {
        $this->mine($attempt);
        abort_unless($attempt->status === 'in_progress', 409);

        $test = ExamTest::with(['sections.parts.groups.questions'])->findOrFail($attempt->test_id);
        $saved = DB::table('exam_answers')->where('attempt_id', $attempt->id)->get()->keyBy('question_id');

        $sections = $test->sections->map(function ($s) use ($attempt) {
            return [
                'id' => $s->id, 'title' => $s->title, 'instructions' => HtmlSanitizer::clean($s->instructions),
                'parts' => $s->parts->map(function (ExamPart $p) use ($attempt) {
                    return [
                        'id' => $p->id, 'title' => $p->title,
                        'passage' => HtmlSanitizer::clean($p->passage),
                        'audio_url' => $p->audio_path
                            ? URL::temporarySignedRoute('exam.audio', now()->addHours(4), ['attempt' => $attempt->id, 'part' => $p->id]) : null,
                        'groups' => $p->groups->map(fn($g) => [
                            'id' => $g->id, 'qtype' => $g->qtype,
                            'instruction' => HtmlSanitizer::clean($g->instruction),
                            'options' => $g->config['options'] ?? null,
                            'word_limit' => $g->config['word_limit'] ?? null,
                            'min_words' => $g->config['min_words'] ?? null,
                            'questions' => $g->questions->map(fn($q) => [   // explicit whitelist: no `answer`
                                'id' => $q->id, 'number' => $q->number,
                                'prompt' => HtmlSanitizer::clean($q->prompt), 'options' => $q->options, 'marks' => $q->marks,
                            ])->values(),
                        ])->values(),
                    ];
                })->values(),
            ];
        })->values();

        return response()->json([
            'title' => $test->title, 'skill' => $test->skill, 'mode' => $attempt->mode,
            'remaining' => $this->svc->remainingSeconds($attempt),
            'sections' => $sections,
            'answers' => $saved->map(fn($r) => ['a' => json_decode($r->answer, true), 'f' => (bool) $r->flagged, 't' => $r->time_spent]),
            'urls' => [
                'save' => route('exam.save', $attempt->id), 'submit' => route('exam.submit', $attempt->id),
            ],
        ])->header('Cache-Control', 'no-store');
    }

    public function save(Request $request, ExamAttempt $attempt)
    {
        $this->mine($attempt);
        $request->validate(['answers' => 'array|max:300', 'blur' => 'nullable|integer|min:0|max:50']);
        $ok = $this->svc->saveAnswers($attempt, (array) $request->input('answers', []), (int) $request->input('blur', 0));
        $attempt->refresh();
        if (!$ok) {
            return response()->json(['closed' => true, 'result_url' => route('exam.result', $attempt->id)], 409);
        }
        return response()->json(['ok' => true, 'remaining' => $this->svc->remainingSeconds($attempt)]);
    }

    public function submit(Request $request, ExamAttempt $attempt)
    {
        $this->mine($attempt);
        if ($attempt->status === 'in_progress' && $request->has('answers')) {
            $this->svc->saveAnswers($attempt, (array) $request->input('answers'), 0);
        }
        $this->svc->finalize($attempt);
        return response()->json(['ok' => true, 'result_url' => route('exam.result', $attempt->id)]);
    }

    public function result(ExamAttempt $attempt)
    {
        $this->mine($attempt);
        if ($attempt->status === 'in_progress') {
            return redirect()->route('exam.run', $attempt->id);
        }
        $test    = ExamTest::with(['examType', 'sections.parts.groups.questions'])->findOrFail($attempt->test_id);
        $answers = DB::table('exam_answers')->where('attempt_id', $attempt->id)->get()->keyBy('question_id');
        $evals = \App\Models\Exam\ExamEvaluation::where('attempt_id', $attempt->id)->get()->keyBy('question_id');
        return view('exam.result', compact('attempt', 'test', 'answers', 'evals'));
    }

    /** Signed, owner-checked, range-capable audio stream. */
    public function audio(Request $request, ExamAttempt $attempt, ExamPart $part)
    {
        abort_unless($request->hasValidSignature(), 403);
        $this->mine($attempt);
        $belongs = DB::table('exam_parts as p')->join('exam_sections as s', 's.id', '=', 'p.section_id')
            ->where('p.id', $part->id)->where('s.test_id', $attempt->test_id)->exists();
        abort_unless($belongs && $part->audio_path, 404);
        abort_unless(\Illuminate\Support\Facades\Storage::disk('local')->exists($part->audio_path), 404);
        $path = \Illuminate\Support\Facades\Storage::disk('local')->path($part->audio_path);
        return response()->file($path, ['Cache-Control' => 'private, no-store']);
    }

    /* ---------- series purchase (web checkout, Razorpay) ---------- */

    public function buySeries(Request $request, int $id)
    {
        $series = ExamSeries::where('status', 'published')->findOrFail($id);
        $user   = $request->user();

        $subtotal = $series->unitPrice();
        $tax      = round(((float) get_settings('course_selling_tax') / 100) * $subtotal, 2);
        $payable  = round($subtotal + $tax, 2);

        if ($payable <= 0) {
            SeriesEntitlement::create(['user_id' => $user->id, 'series_id' => $series->id, 'valid_until' => $series->validity_days ? now()->addDays($series->validity_days) : null, 'amount' => 0, 'payment_type' => 'free']);
            Session::flash('success', 'Series unlocked.');
            return redirect()->route('exam.index');
        }

        Session::put('payment_details', [
            'items' => [['id' => $series->id, 'title' => $series->title, 'subtitle' => '', 'price' => $series->price, 'discount_price' => $series->unitPrice() < $series->price ? $series->unitPrice() : 0]],
            'custom_field' => ['item_type' => 'test_series', 'pay_for' => 'test series', 'user_id' => $user->id, 'description' => $series->title, 'coupon_discount' => 0, 'gifted_user_id' => ''],
            'success_method' => ['model_name' => 'PurchaseTestSeries', 'function_name' => 'purchase_series'],
            'tax' => $tax, 'coupon' => null, 'no_of_kids' => 1,
            'payable_amount' => $payable,
            'cancel_url' => route('exam.index'),
            'success_url' => route('payment.success', ''),
        ]);
        return redirect()->route('payment');
    }
}
