@extends('layouts.admin')
@push('title', 'Band tables')
@push('meta')@endpush
@push('css')@endpush
@section('content')
<div class="ol-card"><div class="ol-card-body p-3">
<h4>Raw score → band conversion tables</h4>
<p class="text-muted">Editable JSON list of <code>{"min":..,"max":..,"band":..}</code>. Keep these aligned with your marking policy.</p>
@if (session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if (session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
@foreach ($tables as $t)
<form method="post" action="{{ route('admin.exam.bands.update', $t->id) }}" class="mb-4">@csrf @method('PUT')
<h6>{{ $t->name }} <small class="text-muted">({{ $t->exam_code }} / {{ $t->skill }})</small></h6>
<textarea name="rows" rows="6" class="form-control" style="font-family:monospace">{{ json_encode($t->rows) }}</textarea>
<button class="btn btn-sm btn-primary mt-2">Save</button></form>
@endforeach
<a class="btn btn-outline-secondary" href="{{ route('admin.exam.index') }}">Back</a>
</div></div>
@endsection
