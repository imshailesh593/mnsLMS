@extends('layouts.admin')
@push('title', 'Bulk add questions')
@push('meta')@endpush
@push('css')@endpush
@section('content')
<div class="ol-card"><div class="ol-card-body p-3">
<h4>Bulk add to “{{ $test->title }}”</h4>
@if (session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
<p class="mb-1">Paste questions in this format (blank line between questions), or upload a CSV with the header
<code>question,option_a,option_b,option_c,option_d,answer,marks,explanation</code> (answer = letter(s) like <code>B</code> or <code>A,C</code>).</p>
<pre class="bg-light p-2">Q: What is the capital of France?
A) Berlin
B) Paris
C) Rome
D) Madrid
Answer: B
Marks: 1
Explanation: Paris is the capital.</pre>
@if ($parsed)
  @if ($parsed['errors'])<div class="alert alert-danger"><strong>Fix these before importing:</strong><ul class="mb-0">@foreach ($parsed['errors'] as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
  @if ($parsed['questions'])
  <h6>{{ count($parsed['questions']) }} valid question(s) found</h6>
  <table class="table table-sm table-bordered"><tr><th>#</th><th>Question</th><th>Options</th><th>Correct</th><th>Marks</th></tr>
  @foreach ($parsed['questions'] as $i => $q)<tr><td>{{ $i + 1 }}</td><td>{{ \Illuminate\Support\Str::limit($q['prompt'], 90) }}</td><td>{{ count($q['options']) }}</td><td>{{ implode(' | ', $q['answer']) }}</td><td>{{ $q['marks'] + 0 }}</td></tr>@endforeach</table>
  @endif
@endif
<form method="post" action="{{ route('admin.mcq.import', $test->id) }}" enctype="multipart/form-data">@csrf
 <input type="hidden" name="is_csv" value="{{ !empty($isCsv) ? 1 : 0 }}">
 <div class="mb-2"><input type="file" name="file" accept=".csv,.txt,text/csv,text/plain" class="form-control"></div>
 <div class="mb-3"><textarea name="text" rows="14" class="form-control" style="font-family:monospace" placeholder="…or paste questions here">{{ $text }}</textarea></div>
 <button class="btn btn-outline-primary" name="step" value="preview">Preview</button>
 @if ($parsed && $parsed['questions'] && !$parsed['errors'])<button class="btn btn-primary" name="step" value="confirm">Import {{ count($parsed['questions']) }} questions</button>@endif
 <a class="btn btn-outline-secondary" href="{{ route('admin.mcq.edit', $test->id) }}">Back</a>
</form></div></div>
@endsection
