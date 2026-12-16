@extends('exam.layout')
@section('title', 'IELTS · OET · PTE Mock Tests')
@section('content')
<h1>Mock Tests</h1>

@if ($series->count())
<h2>Test series</h2>
<div class="grid">
@foreach ($series as $s)
  <div class="card">
    <span class="tag">{{ $s->examType->name }}</span>
    <h3>{{ $s->title }}</h3>
    <p class="muted">{{ $s->tests_count }} tests · {{ $s->validity_days ?: 'Lifetime' }} {{ $s->validity_days ? 'days access' : '' }}</p>
    <p>@if($s->discounted_price && $s->discounted_price < $s->price)<s class="muted">{{ currency($s->price) }}</s> <strong>{{ currency($s->discounted_price) }}</strong>@else<strong>{{ currency($s->price) }}</strong>@endif</p>
    @if (in_array($s->id, $owned))
      <span class="tag">Unlocked</span>
    @else
      @auth
        <form method="post" action="{{ route('exam.series.buy', $s->id) }}">@csrf<button class="btn">Buy series</button></form>
      @else
        <a class="btn" href="{{ route('login') }}">Log in to buy</a>
      @endauth
    @endif
  </div>
@endforeach
</div>
@endif

@foreach ($types as $type)
  @php $list = $tests->where('exam_type_id', $type->id); @endphp
  @if ($list->count())
    <h2>{{ $type->name }}</h2>
    <div class="grid">
    @foreach ($list as $t)
      <div class="card">
        <span class="tag">{{ ucfirst($t->skill) }}</span>@if($t->is_free)<span class="tag">Free</span>@endif
        <h3>{{ $t->title }}</h3>
        <p class="muted">{{ $t->duration_minutes }} minutes</p>
        <a class="btn alt" href="{{ route('exam.show', $t->slug) }}">Open</a>
      </div>
    @endforeach
    </div>
  @endif
@endforeach

@if ($recent->count())
<h2>Your recent attempts</h2>
<div class="card"><table>
@foreach ($recent as $a)
  <tr><td>{{ $a->test->title }}</td><td>{{ $a->created_at->format('d M Y H:i') }}</td>
  <td>@if($a->status==='submitted'){{ $a->raw_score }}/{{ $a->max_score }} @if($a->band !== null)· Band {{ $a->band }}@endif @else In progress @endif</td>
  <td><a href="{{ $a->status==='submitted' ? route('exam.result',$a->id) : route('exam.run',$a->id) }}">{{ $a->status==='submitted' ? 'Review' : 'Resume' }}</a></td></tr>
@endforeach
</table></div>
@endif
@endsection
