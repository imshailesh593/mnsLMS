@extends('exam.layout')
@section('title', $recording ? 'Mark speaking' : 'Mark writing')
@section('content')
<a href="{{ route('marking.queue') }}">← Queue</a>
<h1>{{ $attempt->test->title }}</h1>
<p class="muted">Candidate: {{ $student->name }} @if($recording) · Recording: {{ $recording->duration_seconds }}s ({{ number_format($recording->size_bytes / 1024, 1) }} KB) @else · {{ $e->word_count }} words @if(($group->config['min_words'] ?? null)) (minimum {{ $group->config['min_words'] }}) @endif @endif · rubric: {{ \App\Services\Exam\Rubrics::DEFS[$e->rubric]['label'] }}</p>
@if ($e->remark_status === 'requested')
  <div class="flash" style="background:#fef3c7;border:1px solid #f59e0b">
    <strong>Re-mark requested:</strong> {{ $e->remark_reason }}
  </div>
@endif
<div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
  <div>
    @if ($part->passage)<div class="card"><h3>Task material</h3>{!! \App\Support\HtmlSanitizer::clean($part->passage) !!}</div>@endif
    <div class="card"><h3>Prompt</h3>{!! \App\Support\HtmlSanitizer::clean($group->instruction) !!}{!! \App\Support\HtmlSanitizer::clean($question->prompt) !!}</div>
    @if ($recordingUrl)
      <div class="card">
        <h3>Candidate's recording</h3>
        <audio controls preload="metadata" style="width:100%" src="{{ $recordingUrl }}"></audio>
      </div>
    @else
      <div class="card"><h3>Candidate's answer</h3><div style="white-space:pre-wrap">{{ $text }}</div></div>
    @endif
  </div>
  <div class="card">
    <h3>Marks</h3>
    @if (session('error'))<div class="flash err">{{ session('error') }}</div>@endif
    @if (session('success'))<div class="flash" style="background:#dcfce7">{{ session('success') }}</div>@endif
    @if (!$recordingUrl && config('services.anthropic.key'))
      <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:10px;margin-bottom:12px">
        <form method="post" action="{{ route('marking.ai_prescore', $e->id) }}" style="display:inline">@csrf
          <button type="submit" class="btn alt">Run AI Pre-Score (Indicative)</button>
        </form>
        @if ($e->ai_band !== null)
          <div style="margin-top:8px;font-size:13px">
            <strong>Indicative AI Pre-Score:</strong> Band {{ number_format((float) $e->ai_band, 1) }} <span class="muted">(trainer sign-off required)</span>
            @if ($e->ai_feedback)<p style="margin:4px 0">{{ $e->ai_feedback }}</p>@endif
          </div>
        @endif
      </div>
    @endif
    <form method="post" action="{{ route('marking.submit', $e->id) }}">@csrf
      @foreach ($criteria as $key => [$label, $max])
        <p><label>{{ $label }} (0–{{ $max }})<br>
          <input type="number" name="scores[{{ $key }}]" min="0" max="{{ $max }}" step="{{ str_starts_with($e->rubric, 'ielts_') ? '0.5' : '1' }}" required
                 value="{{ old('scores.'.$key, $e->scores[$key] ?? '') }}" style="width:90px;padding:6px"></label></p>
      @endforeach
      <p><label>Feedback to candidate<br><textarea name="feedback" rows="8" style="width:100%;padding:8px" maxlength="5000">{{ old('feedback', $e->feedback) }}</textarea></label></p>
      <button class="btn">{{ $locked ? 'Update marks' : 'Submit marks' }}</button>
    </form>
  </div>
</div>
@endsection
