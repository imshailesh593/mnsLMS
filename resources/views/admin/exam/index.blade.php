@extends('layouts.admin')
@push('title', 'Mock Tests')
@push('meta')@endpush
@push('css')@endpush
@section('content')
<div class="ol-card radius-8px"><div class="ol-card-body my-3 py-12px px-20px">
  <div class="d-flex justify-content-between flex-wrap gap-2">
    <h4 class="title fs-16px">Mock Tests (IELTS / OET / PTE)</h4>
    <div class="d-flex gap-2">
      <a class="btn ol-btn-outline-secondary" href="{{ route('admin.exam.import.form') }}">Import test (JSON)</a>
      <a class="btn ol-btn-outline-secondary" href="{{ route('admin.exam.series.create') }}">New series</a>
      <a class="btn ol-btn-outline-secondary" href="{{ route('admin.exam.bands') }}">Band tables</a>
    </div>
  </div>
</div></div>

@if (session('success'))<div class="alert alert-success mt-3">{{ session('success') }}</div>@endif
@if (session('error'))<div class="alert alert-danger mt-3">{{ session('error') }}</div>@endif

<div class="ol-card mt-3"><div class="ol-card-body p-3">
<h5>Tests</h5>
<table class="table eTable"><thead><tr><th>Title</th><th>Exam</th><th>Skill</th><th>Difficulty</th><th>Min</th><th>Free</th><th>Attempts</th><th>Status</th><th></th></tr></thead><tbody>
@foreach ($tests as $t)
<tr><td>{{ $t->title }}</td><td>{{ $t->examType->name }}</td><td>{{ $t->skill }}</td><td><form method="post" action="{{ route('admin.exam.difficulty', $t->id) }}">@csrf<select name="difficulty" class="form-select form-select-sm" onchange="this.form.submit()"><option value="">—</option>@foreach(['easy','medium','hard'] as $d)<option value="{{ $d }}" @selected($t->difficulty===$d)>{{ ucfirst($d) }}</option>@endforeach</select></form></td><td>{{ $t->duration_minutes }}</td><td>{{ $t->is_free ? 'Yes' : 'No' }}</td>
<td>{{ $counts[$t->id] ?? 0 }}</td><td>{{ $t->status }}</td>
<td class="d-flex gap-2">
  <form method="post" action="{{ route('admin.exam.publish', $t->id) }}">@csrf<button class="btn btn-sm btn-primary">{{ $t->status === 'published' ? 'Unpublish' : 'Publish' }}</button></form>
  <a class="btn btn-sm btn-outline-secondary" target="_blank" href="{{ route('exam.show', $t->slug) }}">View</a>
  <form method="post" action="{{ route('admin.exam.destroy', $t->id) }}" onsubmit="return confirm('Delete this test?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Delete</button></form>
</td></tr>
@endforeach
</tbody></table>{{ $tests->links() }}
</div></div>

<div class="ol-card mt-3"><div class="ol-card-body p-3">
<h5>Test series</h5>
<table class="table eTable"><thead><tr><th>Title</th><th>Tests</th><th>Price</th><th>Validity</th><th>Status</th><th></th></tr></thead><tbody>
@foreach ($series as $s)
<tr><td>{{ $s->title }}</td><td>{{ $s->tests_count }}</td><td>{{ $s->price }} @if($s->discounted_price)→ {{ $s->discounted_price }}@endif</td><td>{{ $s->validity_days }} d</td><td>{{ $s->status }}</td>
<td><form method="post" action="{{ route('admin.exam.series.toggle', $s->id) }}">@csrf<button class="btn btn-sm btn-primary">{{ $s->status === 'published' ? 'Unpublish' : 'Publish' }}</button></form></td></tr>
@endforeach
</tbody></table></div></div>

<div class="ol-card mt-3"><div class="ol-card-body p-3">
<h5>Upload listening audio</h5>
<form method="post" action="{{ route('admin.exam.audio') }}" enctype="multipart/form-data" class="d-flex gap-2">@csrf
<input type="file" name="file" accept=".mp3,.wav,.m4a,.ogg" class="form-control" required><button class="btn btn-primary">Upload</button></form>
<small class="text-muted">Stored privately and streamed only to students with an active attempt. Paste the returned path into the part's <code>audio_path</code>.</small>
</div></div>
@endsection
