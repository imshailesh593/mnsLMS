@extends('exam.layout')
@section('title', $test->title)
@section('content')
<div class="card">
  <span class="tag">{{ $test->examType->name }}</span><span class="tag">{{ ucfirst($test->skill) }}</span>@if($test->is_free)<span class="tag">Free</span>@endif
  <h1>{{ $test->title }}</h1>
  <p>{{ $test->description }}</p>
  <p class="muted">Duration: {{ $test->duration_minutes }} minutes</p>

  @guest
    <a class="btn" href="{{ route('login') }}">Log in to start</a>
  @else
    @if ($can)
      @if ($test->examType && $test->examType->code === 'mcq')
        <ul class="muted">
          @if($test->negative_percent)<li>Negative marking: {{ $test->negative_percent }}% of a question's marks for each wrong answer</li>@endif
          @if($test->pass_percent)<li>Pass mark: {{ rtrim(rtrim(number_format($test->pass_percent, 2), '0'), '.') }}%</li>@endif
          @if($test->max_attempts)<li>Attempts allowed: {{ $test->max_attempts }}</li>@endif
          @if($test->end_at)<li>Closes {{ \Illuminate\Support\Carbon::parse($test->end_at)->format('d M Y, H:i') }}</li>@endif
        </ul>
      @endif
      @if ($live)
        <a class="btn" href="{{ route('exam.run', $live->id) }}">Resume attempt</a>
      @elseif (!empty($blocked))
        <p><strong>{{ $blocked }}</strong></p>
      @else
        <form method="post" action="{{ route('exam.start', $test->slug) }}" style="display:inline">@csrf
          <input type="hidden" name="mode" value="exam"><button class="btn">Start exam mode (timed)</button></form>
        <form method="post" action="{{ route('exam.start', $test->slug) }}" style="display:inline">@csrf
          <input type="hidden" name="mode" value="practice"><button class="btn alt">Practice mode (no timer)</button></form>
      @endif
    @else
      <p>This test is part of a paid series.</p>
      @foreach ($series as $s)
        <form method="post" action="{{ route('exam.series.buy', $s->id) }}">@csrf<button class="btn">Buy "{{ $s->title }}" – {{ currency($s->discounted_price ?: $s->price) }}</button></form>
      @endforeach
    @endif
  @endguest
</div>
@if ($past->count())
<div class="card"><h3>Your previous attempts</h3><table>
@foreach ($past as $a)<tr><td>{{ $a->submitted_at?->format('d M Y H:i') }}</td><td>{{ $a->raw_score }}/{{ $a->max_score }}</td><td>@if($a->band!==null)Band {{ $a->band }}@endif</td><td><a href="{{ route('exam.result',$a->id) }}">Review</a></td></tr>@endforeach
</table></div>
@endif
@endsection
