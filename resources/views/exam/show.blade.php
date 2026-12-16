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
      @if ($live)
        <a class="btn" href="{{ route('exam.run', $live->id) }}">Resume attempt</a>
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
