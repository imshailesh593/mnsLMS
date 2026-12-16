@extends('exam.layout')
@section('title', 'Mark writing')
@section('content')
<a href="{{ route('marking.queue') }}">← Queue</a>
<h1>{{ $attempt->test->title }}</h1>
<p class="muted">Candidate: {{ $student->name }} · {{ $e->word_count }} words @if(($group->config['min_words'] ?? null)) (minimum {{ $group->config['min_words'] }}) @endif · rubric: {{ \App\Services\Exam\Rubrics::DEFS[$e->rubric]['label'] }}</p>
<div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
  <div>
    @if ($part->passage)<div class="card"><h3>Task material</h3>{!! \App\Support\HtmlSanitizer::clean($part->passage) !!}</div>@endif
    <div class="card"><h3>Prompt</h3>{!! \App\Support\HtmlSanitizer::clean($group->instruction) !!}{!! \App\Support\HtmlSanitizer::clean($question->prompt) !!}</div>
    <div class="card"><h3>Candidate's answer</h3><div style="white-space:pre-wrap">{{ $text }}</div></div>
  </div>
  <div class="card">
    <h3>Marks</h3>
    @if (session('error'))<div class="flash err">{{ session('error') }}</div>@endif
    <form method="post" action="{{ route('marking.submit', $e->id) }}">@csrf
      @foreach ($criteria as $key => [$label, $max])
        <p><label>{{ $label }} (0–{{ $max }})<br>
          <input type="number" name="scores[{{ $key }}]" min="0" max="{{ $max }}" step="{{ $e->rubric === 'ielts_writing' ? '0.5' : '1' }}" required
                 value="{{ old('scores.'.$key, $e->scores[$key] ?? '') }}" style="width:90px;padding:6px"></label></p>
      @endforeach
      <p><label>Feedback to candidate<br><textarea name="feedback" rows="8" style="width:100%;padding:8px" maxlength="5000">{{ old('feedback', $e->feedback) }}</textarea></label></p>
      <button class="btn">{{ $locked ? 'Update marks' : 'Submit marks' }}</button>
    </form>
  </div>
</div>
@endsection
