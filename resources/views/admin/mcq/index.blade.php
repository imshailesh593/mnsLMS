@extends('layouts.admin')
@push('title', 'MCQ exams')
@push('meta')@endpush
@push('css')@endpush
@section('content')
<div class="ol-card"><div class="ol-card-body p-3">
<div class="d-flex justify-content-between align-items-center mb-3"><h4 class="mb-0">MCQ exams</h4>
  <a class="btn btn-primary" href="{{ route('admin.mcq.create') }}">+ New MCQ exam</a></div>
@foreach (['success' => 'success', 'error' => 'danger'] as $k => $cls)@if (session($k))<div class="alert alert-{{ $cls }}">{{ session($k) }}</div>@endif @endforeach
<table class="table table-bordered align-middle">
<thead><tr><th>Title</th><th>Questions</th><th>Duration</th><th>Access</th><th>Status</th><th>Attempts</th><th></th></tr></thead>
<tbody>
@forelse ($tests as $t)
<tr><td><a href="{{ route('admin.mcq.edit', $t->id) }}"><strong>{{ $t->title }}</strong></a></td>
<td>{{ $qc[$t->id] ?? 0 }}</td><td>{{ $t->duration_minutes }} min</td>
<td>{{ $t->is_free ? 'Free' : 'Paid series' }}@if($t->course_id) · course only @endif</td>
<td><span class="badge {{ $t->status === 'published' ? 'bg-success' : 'bg-secondary' }}">{{ $t->status }}</span></td>
<td>{{ $stats[$t->id] ?? 0 }}</td>
<td class="text-nowrap"><a class="btn btn-sm btn-outline-primary" href="{{ route('admin.mcq.edit', $t->id) }}">Edit</a>
 <a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.mcq.results', $t->id) }}">Results</a>
 <form method="post" action="{{ route('admin.mcq.publish', $t->id) }}" class="d-inline">@csrf<button class="btn btn-sm btn-outline-success">{{ $t->status === 'published' ? 'Unpublish' : 'Publish' }}</button></form></td></tr>
@empty
<tr><td colspan="7" class="text-center text-muted">No MCQ exams yet.</td></tr>
@endforelse
</tbody></table></div></div>
@endsection
