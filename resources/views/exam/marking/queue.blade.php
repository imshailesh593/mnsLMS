@extends('exam.layout')
@section('title', 'Marking queue')
@section('content')
<h1>Marking queue</h1>
@php $rows = fn($list, $action) => $list; @endphp

<div class="card"><h3>My claimed tasks ({{ $mine->count() }})</h3><table>
@forelse ($mine as $e)
<tr><td>{{ $e->test_title }} @if($e->remark_status === 'requested')<span class="tag" style="background:#fef3c7">RE-MARK</span>@endif</td><td>{{ $e->student }}</td><td>{{ $e->word_count }} words</td>
<td><a class="btn" href="{{ route('marking.show', $e->id) }}">Mark</a>
<form method="post" action="{{ route('marking.release', $e->id) }}" style="display:inline">@csrf<button class="btn alt">Release</button></form></td></tr>
@empty<tr><td class="muted">Nothing claimed.</td></tr>@endforelse
</table></div>

<div class="card"><h3>Waiting for a marker ({{ $pending->count() }})</h3><table>
@forelse ($pending as $e)
<tr><td>{{ $e->test_title }} @if($e->remark_status === 'requested')<span class="tag" style="background:#fef3c7">RE-MARK</span>@endif</td><td>{{ $e->student }}</td><td>{{ $e->word_count }} words</td><td class="muted">{{ \Illuminate\Support\Carbon::parse($e->created_at)->diffForHumans() }}</td>
<td><form method="post" action="{{ route('marking.claim', $e->id) }}">@csrf<button class="btn">Claim</button></form></td></tr>
@empty<tr><td class="muted">Queue is empty.</td></tr>@endforelse
</table></div>

<div class="card"><h3>Recently marked by me</h3><table>
@foreach ($done as $e)<tr><td>{{ $e->test_title }}</td><td>{{ $e->student }}</td><td>{{ $e->rubric === 'oet_writing' ? (int) $e->band : number_format($e->band, 1) }}</td><td class="muted">{{ \Illuminate\Support\Carbon::parse($e->marked_at)->diffForHumans() }}</td></tr>@endforeach
</table></div>
@endsection
