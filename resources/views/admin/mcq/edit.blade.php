@extends('layouts.admin')
@push('title', $test ? 'Edit MCQ exam' : 'New MCQ exam')
@push('meta')@endpush
@push('css')@endpush
@section('content')
@php $v = fn($k, $d = null) => old($k, $test?->{$k} ?? $d); $dt = fn($x) => $x ? \Illuminate\Support\Carbon::parse($x)->format('Y-m-d\TH:i') : ''; @endphp
<div class="ol-card mb-3"><div class="ol-card-body p-3">
<div class="d-flex justify-content-between align-items-center mb-2"><h4 class="mb-0">{{ $test ? $test->title : 'New MCQ exam' }}</h4>
 <a class="btn btn-outline-secondary btn-sm" href="{{ route('admin.mcq.index') }}">All MCQ exams</a></div>
@foreach (['success' => 'success', 'error' => 'danger'] as $k => $cls)@if (session($k))<div class="alert alert-{{ $cls }}">{{ session($k) }}</div>@endif @endforeach
@if ($errors->any())<div class="alert alert-danger">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
<form method="post" action="{{ $test ? route('admin.mcq.update', $test->id) : route('admin.mcq.store') }}">@csrf @if($test) @method('PUT') @endif
<div class="row g-3">
 <div class="col-md-8"><label class="form-label">Title</label><input class="form-control" name="title" value="{{ $v('title') }}" required maxlength="200"></div>
 <div class="col-md-2"><label class="form-label">Duration (min)</label><input type="number" class="form-control" name="duration_minutes" value="{{ $v('duration_minutes', 30) }}" min="1" max="600" required></div>
 <div class="col-md-2"><label class="form-label">Pass mark (%)</label><input type="number" step="0.01" class="form-control" name="pass_percent" value="{{ $v('pass_percent') }}" min="0" max="100"></div>
 <div class="col-12"><label class="form-label">Instructions (shown before the exam)</label><textarea class="form-control" name="description" rows="3">{{ $v('description') }}</textarea></div>
 <div class="col-md-3"><label class="form-label">Negative marking (% of marks per wrong answer)</label><input type="number" class="form-control" name="negative_percent" value="{{ $v('negative_percent', 0) }}" min="0" max="100"></div>
 <div class="col-md-3"><label class="form-label">Attempt limit (blank = unlimited)</label><input type="number" class="form-control" name="max_attempts" value="{{ $v('max_attempts') }}" min="1"></div>
 <div class="col-md-3"><label class="form-label">Answers after submit</label><select class="form-select" name="show_answers"><option value="after_submit" @selected($v('show_answers','after_submit')==='after_submit')>Show correct answers</option><option value="never" @selected($v('show_answers')==='never')>Hide correct answers</option></select></div>
 <div class="col-md-3"><label class="form-label">Only for students of course</label><select class="form-select" name="course_id"><option value="">Everyone</option>@foreach($courses as $c)<option value="{{ $c->id }}" @selected((string)$v('course_id')===(string)$c->id)>{{ $c->title }}</option>@endforeach</select></div>
 <div class="col-md-3"><label class="form-label">Opens at (optional)</label><input type="datetime-local" class="form-control" name="start_at" value="{{ old('start_at', $dt($test?->start_at)) }}"></div>
 <div class="col-md-3"><label class="form-label">Closes at (optional)</label><input type="datetime-local" class="form-control" name="end_at" value="{{ old('end_at', $dt($test?->end_at)) }}"></div>
 <div class="col-md-6 d-flex align-items-end gap-4 flex-wrap">
  <label><input type="checkbox" name="is_free" value="1" @checked($v('is_free', true))> Free</label>
  <label><input type="checkbox" name="shuffle_questions" value="1" @checked($v('shuffle_questions'))> Shuffle questions</label>
  <label><input type="checkbox" name="shuffle_options" value="1" @checked($v('shuffle_options'))> Shuffle options</label></div>
</div>
<div class="mt-3"><button class="btn btn-primary">{{ $test ? 'Save settings' : 'Create exam' }}</button></div>
</form></div></div>

@if ($test)
<div class="ol-card mb-3"><div class="ol-card-body p-3">
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
 <h5 class="mb-0">Questions ({{ $questions->count() }}) · {{ rtrim(rtrim(number_format($total, 2), '0'), '.') }} marks</h5>
 <div class="d-flex gap-2 flex-wrap">
  <a class="btn btn-outline-primary btn-sm" href="{{ route('admin.mcq.import.form', $test->id) }}">Bulk add (paste / CSV)</a>
  <a class="btn btn-outline-secondary btn-sm" href="{{ route('admin.mcq.results', $test->id) }}">Results ({{ $attempts }})</a>
  @if($test->status === 'published')<a class="btn btn-outline-secondary btn-sm" target="_blank" href="{{ route('exam.show', $test->slug) }}">Open as student</a>@endif
  <form method="post" action="{{ route('admin.mcq.publish', $test->id) }}">@csrf<button class="btn btn-sm {{ $test->status === 'published' ? 'btn-warning' : 'btn-success' }}">{{ $test->status === 'published' ? 'Unpublish' : 'Publish' }}</button></form>
  <form method="post" action="{{ route('admin.mcq.destroy', $test->id) }}" onsubmit="return confirm('Delete this exam?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Delete</button></form>
 </div></div>
@if ($attempts)<div class="alert alert-warning py-2">Students have already submitted this exam. Changing questions or answers does not re-score old attempts.</div>@endif

@foreach ($questions as $q)
<details class="border rounded p-2 mb-2">
 <summary><strong>{{ $q->number }}.</strong> {{ \Illuminate\Support\Str::limit($q->text, 110) }} <span class="badge bg-light text-dark">{{ $q->marks + 0 }} mark{{ $q->marks == 1 ? '' : 's' }}</span> @if($q->qtype==='mcq_multi')<span class="badge bg-info">multi</span>@endif</summary>
 <div class="d-flex gap-1 my-2">
  <form method="post" action="{{ route('admin.mcq.q.move', [$test->id, $q->id]) }}">@csrf<input type="hidden" name="dir" value="up"><button class="btn btn-sm btn-outline-secondary" @disabled($loop->first)>↑</button></form>
  <form method="post" action="{{ route('admin.mcq.q.move', [$test->id, $q->id]) }}">@csrf<input type="hidden" name="dir" value="down"><button class="btn btn-sm btn-outline-secondary" @disabled($loop->last)>↓</button></form>
  <form method="post" action="{{ route('admin.mcq.q.delete', [$test->id, $q->id]) }}" onsubmit="return confirm('Delete question?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Delete</button></form>
 </div>
 @include('admin.mcq._qform', ['action' => route('admin.mcq.q.update', [$test->id, $q->id]), 'method' => 'PUT', 'q' => $q, 'button' => 'Save question'])
</details>
@endforeach

<h6 class="mt-4">Add a question</h6>
@include('admin.mcq._qform', ['action' => route('admin.mcq.q.add', $test->id), 'method' => 'POST', 'q' => null, 'button' => 'Add question'])
</div></div>
@endif
@endsection
