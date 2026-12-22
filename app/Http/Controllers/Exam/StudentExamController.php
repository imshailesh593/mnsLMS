<?php

namespace App\Http\Controllers\Exam;

use App\Http\Controllers\Controller;
use App\Models\Exam\ExamAnswer;
use App\Models\Exam\ExamAttempt;
use App\Models\Exam\ExamEvaluation;
use App\Models\Exam\ExamPart;
use App\Models\Exam\ExamSeries;
use App\Models\Exam\ExamTest;
use App\Models\Exam\ExamType;
use App\Models\Exam\SeriesEntitlement;
use App\Models\Exam\SpeakingRecording;
use App\Services\Exam\AttemptService;
use App\Support\HtmlSanitizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;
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
        if (auth()->check() && auth()->user()->role === 'student') {
            return redirect()->route('exam.portal.dashboard');
        }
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
        $blocked = ($can && auth()->check() && !$live) ? $this->svc->blockReason(auth()->user(), $test) : null;
        return view('exam.show', compact('test', 'can', 'live', 'past', 'series', 'blocked'));
    }

    /* ---------- attempt lifecycle ---------- */

    public function start(Request $request, string $slug)
    {
        $test = ExamTest::published()->where('slug', $slug)->firstOrFail();
        abort_unless($this->svc->canAccess($request->user(), $test), 403, 'Purchase a test series to unlock this test.');
        $live = ExamAttempt::where('user_id', $request->user()->id)->where('test_id', $test->id)->where('status', 'in_progress')->whereNull('part_id')->exists();
        if (!$live) {
            abort_if(($why = $this->svc->blockReason($request->user(), $test)) !== null, 403, $why);
        }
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
        $recordings = SpeakingRecording::where('attempt_id', $attempt->id)->where('status', 'ready')->get()->keyBy('question_id');

        $partOnly = $attempt->part_id ? (int) $attempt->part_id : null;   // single-part practice: other parts never leave the server
        $sections = $test->sections->filter(fn($s) => !$partOnly || $s->parts->contains('id', $partOnly))->values()->map(function ($s, $idx) use ($attempt, $recordings, $partOnly) {
            $hidden = $attempt->lock_sections && $idx !== (int) $attempt->current_section;   // locked sections never leave the server
            return [
                'id' => $s->id, 'title' => $s->title, 'instructions' => $hidden ? null : HtmlSanitizer::clean($s->instructions),
                'parts' => $hidden ? [] : $s->parts->filter(fn($p) => !$partOnly || $p->id === $partOnly)->values()->map(function (ExamPart $p) use ($attempt, $recordings) {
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
                            'prep_seconds' => $g->config['prep_seconds'] ?? 0,
                            'talk_seconds' => $g->config['talk_seconds'] ?? 60,
                            'questions' => $g->questions->map(fn($q) => [   // explicit whitelist: no `answer`
                                'id' => $q->id, 'number' => $q->number,
                                'prompt' => HtmlSanitizer::clean($q->prompt), 'options' => $q->options, 'marks' => $q->marks,
                                'recording_url' => $recordings->has($q->id) ? route('exam.speaking.audio', [$attempt->id, $q->id]) : null,
                                'chunk_url' => $g->qtype === 'speaking_prompt' ? route('exam.speaking.chunk', [$attempt->id, $q->id]) : null,
                            ])->values(),
                        ])->values(),
                    ];
                })->values(),
            ];
        })->values();

        if ($test->shuffle_questions || $test->shuffle_options) {
            $sections = $this->shuffled($sections, $attempt->id, (bool) $test->shuffle_questions, (bool) $test->shuffle_options);
        }

        return response()->json([
            'title' => $test->title, 'skill' => $test->skill, 'mode' => $attempt->mode, 'part' => (bool) $attempt->part_id,
            'remaining' => $this->svc->remainingSeconds($attempt),
            'lock' => (bool) $attempt->lock_sections, 'current' => (int) $attempt->current_section,
            'transfer' => (int) $attempt->transfer_seconds,
            'sections' => $sections,
            'answers' => $saved->map(fn($r) => ['a' => json_decode($r->answer, true), 'f' => (bool) $r->flagged, 't' => $r->time_spent]),
            'urls' => [
                'save' => route('exam.save', $attempt->id), 'advance' => route('exam.advance', $attempt->id), 'submit' => route('exam.submit', $attempt->id),
            ],
        ])->header('Cache-Control', 'no-store');
    }

    /** Per-attempt deterministic shuffle (seed = attempt id) so a page refresh never reorders; display numbers are renumbered 1..n. */
    private function shuffled($sections, int $seed, bool $qs, bool $opts)
    {
        $n = 0;
        $rng = function (array $items, int $salt) use ($seed) {
            mt_srand($seed * 7919 + $salt);
            for ($i = count($items) - 1; $i > 0; $i--) {
                $j = mt_rand(0, $i);
                [$items[$i], $items[$j]] = [$items[$j], $items[$i]];
            }
            mt_srand();
            return $items;
        };
        return $sections->map(function ($s) use (&$n, $qs, $opts, $rng) {
            $s['parts'] = collect($s['parts'])->map(function ($p) use (&$n, $qs, $opts, $rng) {
                $p['groups'] = collect($p['groups'])->map(function ($g) use (&$n, $qs, $opts, $rng) {
                    $questions = $g['questions']->all();
                    if ($qs) {
                        $questions = $rng($questions, (int) $g['id']);
                    }
                    $g['questions'] = collect($questions)->map(function ($q) use (&$n, $opts, $rng) {
                        $q['number'] = ++$n;
                        if ($opts && is_array($q['options'] ?? null)) {
                            $q['options'] = $rng(array_values($q['options']), (int) $q['id']);
                        }
                        return $q;
                    })->values();
                    return $g;
                })->values();
                return $p;
            })->values();
            return $s;
        })->values();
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

    /** One-way move to the next section (exam mode, locked tests). */
    public function advance(Request $request, ExamAttempt $attempt)
    {
        $this->mine($attempt);
        $request->validate(['from' => 'required|integer|min:0|max:50', 'answers' => 'array|max:300']);
        if ($attempt->status !== 'in_progress') {
            return response()->json(['closed' => true, 'result_url' => route('exam.result', $attempt->id)], 409);
        }
        if ($attempt->deadline_at && now()->greaterThan($attempt->deadline_at->copy()->addSeconds(AttemptService::GRACE_SECONDS))) {
            $this->svc->finalize($attempt);
            return response()->json(['closed' => true, 'result_url' => route('exam.result', $attempt->id)], 409);
        }
        $cur = $this->svc->advance($attempt, (int) $request->input('from'), (array) $request->input('answers', []));
        return response()->json(['ok' => true, 'current' => $cur]);
    }

    /** Chunked MediaRecorder upload to private storage for speaking prompts. */
    public function uploadSpeakingChunk(Request $request, ExamAttempt $attempt, int $question)
    {
        $this->mine($attempt);
        if ($attempt->status !== 'in_progress') {
            return response()->json(['closed' => true, 'result_url' => route('exam.result', $attempt->id)], 409);
        }
        if ($attempt->deadline_at && now()->greaterThan($attempt->deadline_at->copy()->addSeconds(AttemptService::GRACE_SECONDS))) {
            $this->svc->finalize($attempt);
            return response()->json(['closed' => true, 'result_url' => route('exam.result', $attempt->id)], 409);
        }

        $belongs = DB::table('exam_questions as q')
            ->join('exam_groups as g', 'g.id', '=', 'q.group_id')
            ->join('exam_parts as p', 'p.id', '=', 'g.part_id')
            ->join('exam_sections as s', 's.id', '=', 'p.section_id')
            ->where('s.test_id', $attempt->test_id)
            ->where('q.id', $question)
            ->where('g.qtype', 'speaking_prompt')
            ->exists();
        abort_unless($belongs, 404);
        if ($attempt->lock_sections) {
            abort_unless(($this->svc->questionSectionIndex($attempt->test_id)[$question] ?? -1) === (int) $attempt->current_section, 403, 'Section is locked');
        }

        $request->validate([
            'chunk'            => 'required|file|max:10240',
            'chunk_index'      => 'required|integer|min:0|max:1000',
            'is_final'         => 'nullable|boolean',
            'duration_seconds' => 'nullable|integer|min:0|max:600',
            'mime_type'        => 'nullable|string|max:100',
        ]);

        $mime = strtolower((string) $request->input('mime_type', 'audio/webm'));
        $ext  = str_contains($mime, 'ogg') ? 'ogg' : (str_contains($mime, 'mp4') ? 'mp4' : 'webm');
        $allowedMime = match ($ext) {
            'ogg'  => 'audio/ogg',
            'mp4'  => 'audio/mp4',
            default => 'audio/webm',
        };

        $dir       = "exam/speaking/{$attempt->id}";
        $partPath  = "{$dir}/{$question}.part";
        $finalPath = "{$dir}/{$question}.{$ext}";
        $disk      = Storage::disk('local');
        $disk->makeDirectory($dir);

        $chunkIndex = (int) $request->input('chunk_index', 0);
        $bytes      = file_get_contents($request->file('chunk')->getRealPath());
        $fullPart   = $disk->path($partPath);

        $existing = SpeakingRecording::where('attempt_id', $attempt->id)->where('question_id', $question)->first();
        if ($chunkIndex === 0) {
            file_put_contents($fullPart, $bytes, LOCK_EX);
        } else {
            // chunks must arrive in order, and a final chunk needs a started recording
            if (!is_file($fullPart) || !$existing || $existing->status !== 'uploading' || (int) $existing->chunks_received !== $chunkIndex) {
                return response()->json(['error' => 'Out-of-order chunk; restart the recording.'], 409);
            }
            // Cap total recording size at 50 MB
            if (is_file($fullPart) && filesize($fullPart) + strlen($bytes) > 52428800) {
                return response()->json(['error' => 'Recording exceeds 50 MB limit.'], 422);
            }
            file_put_contents($fullPart, $bytes, FILE_APPEND | LOCK_EX);
        }

        $isFinal  = (bool) $request->boolean('is_final');
        $duration = max(0, (int) $request->input('duration_seconds', 0));
        $size     = is_file($fullPart) ? (int) filesize($fullPart) : strlen($bytes);

        $rec = SpeakingRecording::updateOrCreate(
            ['attempt_id' => $attempt->id, 'question_id' => $question],
            [
                'user_id'          => $attempt->user_id,
                'storage_path'     => $isFinal ? $finalPath : $partPath,
                'mime_type'        => $allowedMime,
                'duration_seconds' => $duration,
                'size_bytes'       => $size,
                'chunks_received'  => $chunkIndex + 1,
                'status'           => $isFinal ? 'ready' : 'uploading',
            ]
        );

        if ($isFinal) {
            $fullFinal = $disk->path($finalPath);
            @rename($fullPart, $fullFinal);
            ExamAnswer::updateOrCreate(
                ['attempt_id' => $attempt->id, 'question_id' => $question],
                ['answer' => ['recording_id' => $rec->id, 'duration' => $duration]]
            );
        }

        return response()->json([
            'ok'            => true,
            'status'        => $rec->status,
            'recording_url' => $isFinal ? route('exam.speaking.audio', [$attempt->id, $question]) : null,
        ]);
    }

    /** Private playback of speaking recording for candidate owner or admin/instructor marker. */
    public function speakingAudio(ExamAttempt $attempt, int $question)
    {
        $user = auth()->user();
        $isOwner  = $user && (int) $attempt->user_id === (int) $user->id;
        $isMarker = $user && ($user->role === 'admin' || ($user->role === 'instructor' && ExamEvaluation::where('attempt_id', $attempt->id)
            ->where('question_id', $question)->where('marker_id', $user->id)->exists()));
        abort_unless($isOwner || $isMarker, 403);

        $rec = SpeakingRecording::where('attempt_id', $attempt->id)
            ->where('question_id', $question)
            ->where('status', 'ready')
            ->firstOrFail();

        $path = Storage::disk('local')->path($rec->storage_path);
        abort_unless(is_file($path), 404);

        return response()->file($path, [
            'Content-Type'  => $rec->mime_type,
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /** Student requests a re-mark on a marked Writing/Speaking evaluation. */
    public function requestRemark(Request $request, ExamAttempt $attempt, ExamEvaluation $evaluation, AttemptService $svc)
    {
        $this->mine($attempt);
        abort_unless((int) $evaluation->attempt_id === (int) $attempt->id, 404);
        if ($evaluation->status !== 'marked' || $evaluation->remark_status !== null) {   // one re-mark per task
            return back()->with('error', 'Re-mark is not available for this task.');
        }

        $data = $request->validate([
            'reason' => 'required|string|min:10|max:1000',
        ]);

        $evaluation->update([
            'status'              => 'pending',
            'marker_id'           => null,
            'claimed_at'          => null,
            'remark_status'       => 'requested',
            'remark_reason'       => $data['reason'],
            'remark_requested_at' => now(),
        ]);
        $svc->refreshWritingResult($attempt->id);

        return redirect()->route('exam.result', $attempt->id)->with('success', 'Re-mark requested. A trainer will review your response.');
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
        if ($attempt->part_id) {   // review only the practised part
            foreach ($test->sections as $s) {
                $s->setRelation('parts', $s->parts->where('id', (int) $attempt->part_id)->values());
            }
        }
        $showAnswers = ($test->show_answers ?? 'after_submit') !== 'never';
        $passed = ($test->pass_percent && (float) $attempt->max_score > 0)
            ? ((float) $attempt->raw_score / (float) $attempt->max_score * 100) >= (float) $test->pass_percent : null;
        return view('exam.result', compact('attempt', 'test', 'answers', 'evals', 'showAnswers', 'passed'));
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
        // exam mode: audio plays once (window opens on first request); practice mode is unrestricted
        if ($attempt->mode === 'exam') {
            if ($attempt->lock_sections) {
                $secIdx = DB::table('exam_sections')->where('test_id', $attempt->test_id)->orderBy('position')->orderBy('id')->pluck('id')->search($part->section_id);
                abort_unless($secIdx === (int) $attempt->current_section, 403, 'Section is locked');
            }
            abort_if($this->svc->inTransfer($attempt), 403, 'Audio has ended – transfer time');
            abort_unless(\App\Services\Exam\AudioPlayGate::allowed($attempt->id, $part->id, $path), 403, 'Audio already played');
        }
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
