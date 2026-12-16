@extends('layouts.admin')
@push('title', 'Import test')
@push('meta')@endpush
@push('css')@endpush
@section('content')
<div class="ol-card"><div class="ol-card-body p-3">
<h4>Import a test (JSON)</h4>
@if (session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
<p>Exam codes: @foreach ($types as $t)<code>{{ $t->code }}</code> @endforeach · skills: <code>listening</code>, <code>reading</code>, <code>full</code> · question types: <code>mcq_single mcq_multi tfng ynng matching completion short_answer</code>.
Format reference: <code>docs/examples/ielts_reading_sample.json</code>. Imports always create a <strong>draft</strong>.</p>
<form method="post" action="{{ route('admin.exam.import') }}" enctype="multipart/form-data">@csrf
<div class="mb-3"><input type="file" name="file" accept=".json,application/json" class="form-control"></div>
<div class="mb-3"><textarea name="json" rows="18" class="form-control" style="font-family:monospace" placeholder="…or paste JSON here">{{ old('json') }}</textarea></div>
<button class="btn btn-primary">Import as draft</button> <a class="btn btn-outline-secondary" href="{{ route('admin.exam.index') }}">Back</a>
</form></div></div>
@endsection
