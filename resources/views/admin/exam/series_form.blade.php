@extends('layouts.admin')
@push('title', 'New test series')
@push('meta')@endpush
@push('css')@endpush
@section('content')
<div class="ol-card"><div class="ol-card-body p-3">
<h4>New test series</h4>
@if ($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<form method="post" action="{{ route('admin.exam.series.store') }}">@csrf
<div class="row g-3">
 <div class="col-md-6"><label class="form-label">Title</label><input name="title" class="form-control" required value="{{ old('title') }}"></div>
 <div class="col-md-6"><label class="form-label">Exam</label><select name="exam_type_id" class="form-control">@foreach ($types as $t)<option value="{{ $t->id }}">{{ $t->name }}</option>@endforeach</select></div>
 <div class="col-12"><label class="form-label">Description</label><textarea name="description" rows="3" class="form-control">{{ old('description') }}</textarea></div>
 <div class="col-md-4"><label class="form-label">Price</label><input type="number" step="0.01" min="0" name="price" class="form-control" required value="{{ old('price') }}"></div>
 <div class="col-md-4"><label class="form-label">Discounted price (optional)</label><input type="number" step="0.01" min="0" name="discounted_price" class="form-control" value="{{ old('discounted_price') }}"></div>
 <div class="col-md-4"><label class="form-label">Access validity (days, 0 = lifetime)</label><input type="number" min="0" name="validity_days" class="form-control" value="{{ old('validity_days', 90) }}"></div>
 <div class="col-12"><label class="form-label">Tests (published only)</label>
  @foreach ($tests as $t)<div><label><input type="checkbox" name="test_ids[]" value="{{ $t->id }}"> {{ $t->title }} <small class="text-muted">({{ $t->skill }})</small></label></div>@endforeach</div>
</div>
<button class="btn btn-primary mt-3">Create (draft)</button> <a class="btn btn-outline-secondary mt-3" href="{{ route('admin.exam.index') }}">Back</a>
</form></div></div>
@endsection
