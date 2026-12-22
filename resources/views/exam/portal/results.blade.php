@extends('exam.portal.layout')
@section('title', 'My Results')
@section('content')
<h1 style="font-size:30px;margin-bottom:12px">My Results</h1>
<table class="tl"><thead><tr><th>Test</th><th>Date</th><th>Score</th><th>Band</th><th></th></tr></thead><tbody>
@forelse($attempts as $a)<tr><td class="nm">{{ $a->test->title ?? '—' }}@if($a->part_id) <span class="badge addon">Practice</span>@endif</td><td class="muted">{{ $a->created_at->format('d M Y H:i') }}</td>
<td>{{ $a->status==='submitted' ? $a->raw_score.'/'.$a->max_score : 'In progress' }}</td><td class="nm">{{ $a->band !== null ? number_format($a->band,1) : '—' }}</td>
<td><a class="btn alt" href="{{ $a->status==='submitted' ? route('exam.result',$a->id) : route('exam.run',$a->id) }}">{{ $a->status==='submitted' ? 'Review' : 'Resume' }}</a></td></tr>
@empty<tr><td colspan="5" class="empty">You haven't taken any tests yet.</td></tr>@endforelse
</tbody></table>
@if($attempts->hasPages())<div style="margin-top:16px">{{ $attempts->links() }}</div>@endif
@endsection
