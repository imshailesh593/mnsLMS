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

<div class="card"><h3>By section</h3><table>
@foreach ($res['sections'] as $s)<tr><td>{{ $s['title'] }}</td><td>{{ $s['raw'] }} / {{ $s['max'] }}</td></tr>@endforeach
</table></div>

<div class="card"><h3>By question type</h3><table>
@foreach ($res['types'] as $type => $v)<tr><td>{{ str_replace('_',' ',$type) }}</td><td>{{ $v['correct'] }} / {{ $v['total'] }}</td></tr>@endforeach
</table></div>

<div class="card"><h3>Review</h3>
@foreach ($test->sections as $s)@foreach ($s->parts as $p)@foreach ($p->groups as $g)@foreach ($g->questions as $q)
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
