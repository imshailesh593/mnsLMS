@extends('layouts.admin')
@push('title', 'MCQ results')
@push('meta')@endpush
@push('css')@endpush
@section('content')
<div class="ol-card mb-3"><div class="ol-card-body p-3">
<div class="d-flex justify-content-between align-items-center mb-3"><h4 class="mb-0">Results · {{ $test->title }}</h4>
 <div><a class="btn btn-outline-secondary btn-sm" href="{{ route('admin.mcq.edit', $test->id) }}">Back</a>
 <a class="btn btn-primary btn-sm" href="{{ route('admin.mcq.results.csv', $test->id) }}">Download CSV</a></div></div>
<div class="row text-center mb-3">
 <div class="col"><div class="fs-4">{{ $stats['count'] }}</div><div class="text-muted">Submissions</div></div>
 <div class="col"><div class="fs-4">{{ $stats['avg'] }}%</div><div class="text-muted">Average</div></div>
 <div class="col"><div class="fs-4">{{ $stats['high'] ?? '—' }}{{ $stats['high'] !== null ? '%' : '' }}</div><div class="text-muted">Highest</div></div>
 <div class="col"><div class="fs-4">{{ $stats['low'] ?? '—' }}{{ $stats['low'] !== null ? '%' : '' }}</div><div class="text-muted">Lowest</div></div>
 <div class="col"><div class="fs-4">{{ $stats['pass'] !== null ? $stats['pass'] . '%' : '—' }}</div><div class="text-muted">Pass rate</div></div>
</div>
<table class="table table-bordered"><thead><tr><th>Rank</th><th>Student</th><th>Score</th><th>%</th><th>Result</th><th>Time</th><th>Submitted</th></tr></thead><tbody>
@forelse ($rows as $r)<tr><td>{{ $r->rank }}</td><td>{{ $r->name }}<div class="small text-muted">{{ $r->email }}</div></td><td>{{ $r->raw_score + 0 }} / {{ $r->max_score + 0 }}</td><td>{{ $r->pct }}</td>
<td>@if($r->passed === null)—@else<span class="badge {{ $r->passed ? 'bg-success' : 'bg-danger' }}">{{ $r->passed ? 'Pass' : 'Fail' }}</span>@endif</td>
<td>{{ $r->seconds !== null ? gmdate('H:i:s', $r->seconds) : '—' }}</td><td>{{ $r->submitted_at }}</td></tr>
@empty<tr><td colspan="7" class="text-center text-muted">No submissions yet.</td></tr>@endforelse</tbody></table>
</div></div>
@if ($acc->count())
<div class="ol-card"><div class="ol-card-body p-3"><h5>Question-wise accuracy</h5>
<table class="table table-sm table-bordered"><thead><tr><th>#</th><th>Question</th><th>Answered</th><th>Correct</th><th>Accuracy</th></tr></thead><tbody>
@foreach ($acc as $a)<tr><td>{{ $a->number }}</td><td>{{ \Illuminate\Support\Str::limit(strip_tags($a->prompt), 100) }}</td><td>{{ $a->answered }}</td><td>{{ (int) $a->correct }}</td><td>{{ $a->answered ? round($a->correct / $a->answered * 100) : 0 }}%</td></tr>@endforeach
</tbody></table></div></div>
@endif
@endsection
