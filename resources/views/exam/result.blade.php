@extends('exam.layout')
@section('title', 'Result – ' . $test->title)
@section('content')
@php $res = $attempt->result ?? ['sections'=>[],'types'=>[]]; @endphp
<div class="card">
  <h1>{{ $test->title }}</h1>
  <p class="muted">Submitted {{ $attempt->submitted_at?->format('d M Y H:i') }} · {{ ucfirst($attempt->mode) }} mode</p>
  <h2>Score: {{ $attempt->raw_score }} / {{ $attempt->max_score }} @if($attempt->band !== null) &nbsp;·&nbsp; Band {{ number_format($attempt->band, 1) }}@endif</h2>
  <p class="muted">Band conversions are indicative and based on the conversion table configured by the institute.</p>
  @if ($attempt->blur_count > 0 && $attempt->mode === 'exam')<p class="muted">Tab/window switches recorded: {{ $attempt->blur_count }}</p>@endif
</div>

@if ($evals->count())
<div class="card"><h3>{{ $test->skill === 'speaking' ? 'Speaking' : 'Writing' }}</h3>
  @if (($res['marking'] ?? '') === 'pending')<p class="flash" style="background:#fff3cd">Your response is waiting for a trainer to mark it. You'll get an email when it's ready.</p>@endif
  @foreach ($evals as $e)
    @php $q = \App\Models\Exam\ExamQuestion::find($e->question_id); $ans = $answers->get($e->question_id); $txt = $ans ? json_decode($ans->answer, true) : ''; @endphp
    <div style="border-bottom:1px solid #eee;padding:10px 0">
      <strong>Task {{ $q->number }}</strong> · {{ $e->word_count }} words ·
      @if ($e->status === 'marked') <strong>@if($e->rubric==='oet_writing') Score {{ (int) $e->band }}/500 (indicative)@else Band {{ number_format($e->band, 1) }}@endif</strong>@else Awaiting marking @endif
      @if ($e->status === 'marked' && $e->scores)
        <table style="margin-top:6px">@foreach (\App\Services\Exam\Rubrics::criteria($e->rubric) as $k => $c)<tr><td>{{ $c[0] }}</td><td>{{ $e->scores[$k] ?? '—' }}</td></tr>@endforeach</table>
        @if ($e->feedback)<p><em>Trainer feedback:</em><br>{!! nl2br(e($e->feedback)) !!}</p>@endif
        @if ($e->remark_status === 'completed')
          <p class="muted"><em>Re-mark completed.</em></p>
        @elseif ($e->remark_status === null)
          <details style="margin-top:6px"><summary>Request re-mark</summary>
            <form method="post" action="{{ route('exam.remark', [$attempt->id, $e->id]) }}" style="margin-top:6px">@csrf
              <textarea name="reason" rows="2" required minlength="10" maxlength="1000" placeholder="Explain why you are requesting a re-mark (min 10 chars)..." style="width:100%;padding:6px"></textarea>
              <button class="btn alt" style="margin-top:4px">Submit re-mark request</button>
            </form>
          </details>
        @endif
      @elseif ($e->remark_status === 'requested')
        <p class="muted"><em>Re-mark requested — pending trainer review.</em></p>
      @endif
      <details><summary>Your answer</summary><div style="white-space:pre-wrap">{{ is_string($txt) ? $txt : '' }}</div></details>
    </div>
  @endforeach
</div>
@endif

<div class="card"><h3>By section</h3><table>
@foreach ($res['sections'] as $s)<tr><td>{{ $s['title'] }}</td><td>{{ $s['raw'] }} / {{ $s['max'] }}</td></tr>@endforeach
</table></div>

@if (!empty($res['skill_bands']))
<div class="card"><h3>Skill bands</h3><table>
@foreach ($res['skill_bands'] as $sk => $sb)<tr><td>{{ ucfirst($sk) }}</td><td><strong>{{ number_format((float) $sb, 1) }}</strong></td></tr>@endforeach
</table></div>
@endif

<div class="card"><h3>By question type</h3><table>
@foreach ($res['types'] as $type => $v)<tr><td>{{ str_replace('_',' ',$type) }}</td><td>{{ $v['correct'] }} / {{ $v['total'] }}</td></tr>@endforeach
</table></div>

<div class="card"><h3>Review</h3>
@foreach ($test->sections as $s)@foreach ($s->parts as $p)@foreach ($p->groups as $g)@foreach ($g->questions as $q)
  @if ($g->qtype === 'essay' || $g->qtype === 'speaking_prompt') @continue @endif
  @php $a = $answers->get($q->id); $given = $a ? json_decode($a->answer, true) : null; @endphp
  <div style="border-bottom:1px solid #eee;padding:10px 0">
    <strong>{{ $q->number }}.</strong> {!! \App\Support\HtmlSanitizer::clean($q->prompt) !!}
    <div>Your answer: <strong>{{ is_array($given) ? implode(', ', $given) : ($given ?? '—') }}</strong>
      @if ($a && $a->is_correct !== null && (int) $a->is_correct === 1)<span class="tag" style="background:#d9f7e4">Correct</span>@elseif($a && $a->is_correct !== null)<span class="tag" style="background:#fde2e2">Wrong</span>@else<span class="tag" style="background:#fde2e2">Not answered / wrong</span>@endif</div>
    <div class="muted">Correct answer: {{ implode(' / ', (array) $q->answer) }}</div>
    @if ($q->explanation)<div class="muted">{{ $q->explanation }}</div>@endif
  </div>
@endforeach @endforeach @endforeach @endforeach
</div>
<a class="btn alt" href="{{ route('exam.show', $test->slug) }}">Back to test</a>
@endsection
