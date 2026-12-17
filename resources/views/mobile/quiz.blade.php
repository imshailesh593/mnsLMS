<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>{{ $quiz->title }}</title>
<style>
body{font:16px/1.5 system-ui,sans-serif;margin:0;padding:16px;color:#273242;background:#f5f9fa}
.q{background:#fff;border-radius:12px;padding:14px;margin-bottom:12px}
label{display:block;padding:6px 0}input[type=text]{width:100%;padding:10px;border:1px solid #ccc;border-radius:8px;box-sizing:border-box}
button{background:#2f6fed;color:#fff;border:0;border-radius:10px;padding:12px 20px;font-size:16px;width:100%}
.ok{background:#d9f7e4;padding:10px;border-radius:8px}.warn{background:#fff3cd;padding:10px;border-radius:8px}
</style></head><body>
<h2>{{ $quiz->title }}</h2>
@if (session('success'))<p class="ok">{{ session('success') }}</p>@endif
@if (session('warning'))<p class="warn">{{ session('warning') }}</p>@endif
@if ($submits->count())
    @php
        $last = $submits->first();
        $right = $last->correct_answer ? count(json_decode($last->correct_answer, true)) : 0;
        $wrong = $last->wrong_answer ? count(json_decode($last->wrong_answer, true)) : 0;
    @endphp
    <p class="ok">Last attempt: {{ $right }} correct, {{ $wrong }} wrong. Attempts used: {{ $submits->count() }}</p>
@endif
@if ($canSubmit && $questions->count())
<form method="post" action="{{ route('mobile.quiz.submit', $quiz->id) }}">@csrf
    <input type="hidden" name="quiz_id" value="{{ $quiz->id }}">
    @foreach ($questions as $i => $question)
        <div class="q"><strong>{{ $i + 1 }}.</strong> {!! \App\Support\HtmlSanitizer::clean($question->title) !!}
        @if ($question->type == 'mcq')
            @foreach ((json_decode($question->options, true) ?? []) as $opt)
                <label><input type="checkbox" name="{{ $question->id }}[]" value="{{ $opt }}"> {{ $opt }}</label>
            @endforeach
        @elseif ($question->type == 'true_false')
            <label><input type="radio" name="{{ $question->id }}" value="true"> True</label>
            <label><input type="radio" name="{{ $question->id }}" value="false"> False</label>
        @else
            <input type="text" name="{{ $question->id }}" placeholder="Your answer" autocomplete="off">
        @endif
        </div>
    @endforeach
    <button type="submit">Submit answers</button>
</form>
@elseif (!$canSubmit)
    <p class="warn">No attempts left.</p>
@endif
</body></html>
