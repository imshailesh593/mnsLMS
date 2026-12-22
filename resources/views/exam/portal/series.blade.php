@extends('exam.portal.layout')
@section('title', 'Test Series')
@section('content')
<h1 style="font-size:30px;margin-bottom:18px">Test Series</h1>
<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:18px">
@forelse($series as $s)
<div class="card"><span class="badge addon" style="margin:0 0 8px">{{ $s->examType->name }}</span><h3>{{ $s->title }}</h3>
 <p class="muted">{{ $s->tests_count }} tests · {{ $s->validity_days ? $s->validity_days.' days access' : 'Lifetime access' }}</p>
 <p style="font-size:22px;font-weight:800;color:var(--t)">@if($s->discounted_price && $s->discounted_price < $s->price)<s class="muted" style="font-size:15px">{{ currency($s->price) }}</s> {{ currency($s->discounted_price) }}@else{{ currency($s->price) }}@endif</p>
 @if(in_array($s->id,$owned))<span class="badge free">Unlocked ✓</span>@else<form method="post" action="{{ route('exam.series.buy',$s->id) }}">@csrf<button class="btn up">Buy series</button></form>@endif</div>
@empty<div class="card empty">No test series for this exam yet.</div>@endforelse
</div>
@endsection
