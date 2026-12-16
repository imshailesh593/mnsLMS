@extends('layouts.admin')
@push('title', get_phrase('Course enrollment'))
@push('meta')@endpush
@push('css')
<style>
    .loading { text-align:center; padding:10px; font-weight:600; }
</style>
@endpush

@section('content')
@php
    use App\Models\User;
    use App\Models\Course;

    $students = User::where('role', 'student')->orderBy('name', 'asc')->get();
    $courses = Course::select('id','title', 'status')->where('status', 'active')->orderBy('title','asc')->get(); 
@endphp

<div class="ol-card radius-8px">
    <div class="ol-card-body my-3 py-4 px-20px">
        <div class="d-flex align-items-center justify-content-between gap-3 flex-wrap flex-md-nowrap">
            <h4 class="title fs-16px">
                <i class="fi-rr-settings-sliders me-2"></i>
                {{ get_phrase('Enroll Students') }}
            </h4>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="ol-card p-4">
            <h3 class="title fs-14px mb-3">{{ get_phrase('Enroll Student') }}</h3>
            <div class="ol-card-body">
                <form id="enrollForm" action="{{ route('admin.student.post') }}" method="POST">
                    @csrf

                    {{-- Select Student --}}
                    <div class="fpb-7 mb-3">
                        <label class="form-label ol-form-label">
                            {{ get_phrase('Select Student') }}
                            <span class="required text-danger">*</span>
                        </label>
                        <select id="student_select" class="ol-select2 form-control" multiple="multiple" name="user_id[]" required>
                            <option value="">{{ get_phrase('Select Student') }}</option>
                            @foreach ($students as $student)
                                <option value="{{ $student->id }}">{{ $student->name }} ({{ $student->email }})</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Select Course --}}
                    <div class="fpb-7 mb-3">
                        <label class="form-label ol-form-label">
                            {{ get_phrase('Select Course') }}
                            <span class="text-danger">*</span>
                        </label>
                        <select id="course_select" class="form-control ol-select2" name="course_id" required>
                            <option value="">{{ get_phrase('Select Course') }}</option>
                            @foreach($courses as $course)
                                <option value="{{ $course->id }}">{{ $course->title }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Select Level --}}
                    <div class="fpb-7 mb-3">
                        <label class="form-label ol-form-label">
                            {{ get_phrase('Select Level') }}
                            <span class="text-danger">*</span>
                        </label>
                        <select id="level_select" class="form-control" name="level" required>
                            <option value="">{{ get_phrase('Select Level') }}</option>
                        </select>
                    </div>

                    {{-- Select Language --}}
                    <div class="fpb-7 mb-3">
                        <label class="form-label ol-form-label">
                            {{ get_phrase('Select Language') }}
                            <span class="text-danger">*</span>
                        </label>
                        <select id="language_select" class="form-control" name="language" required>
                            <option value="">{{ get_phrase('Select Language') }}</option>
                        </select>
                    </div>

                    {{-- Select Batch --}}
                    <div class="fpb-7 mb-3">
                        <label class="form-label ol-form-label">
                            {{ get_phrase('Select Batch') }}
                            <span class="text-danger">*</span>
                        </label>
                        <select id="batch_select" class="form-control ol-select2" name="batch_id" required>
                            <option value="">{{ get_phrase('Select Batch') }}</option>
                        </select>
                    </div>

                    <button type="submit" class="btn ol-btn-primary mt-2">{{ get_phrase('Enroll Student') }}</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('js')
{{-- ✅ Load jQuery before custom script --}}

<script>
$(document).ready(function() {
    console.log('✅ jQuery loaded and DOM ready');

    // When student changes -> just reset dependent fields
    $('#student_select').on('change', function() {
        $('#course_select').val('').trigger('change'); 
        $('#level_select').empty().append('<option value="">{{ __("Select Level") }}</option>');
        $('#language_select').empty().append('<option value="">{{ __("Select Language") }}</option>');
        $('#batch_select').empty().append('<option value="">{{ __("Select Batch") }}</option>');
    });

    // When course changes -> fetch level, language, batch
    $('#course_select').on('change', function() {
        let courseId = $(this).val();

        $('#level_select').html('<option>Loading...</option>');
        $('#language_select').html('<option>Loading...</option>');
        $('#batch_select').html('<option>Loading...</option>');

        if (!courseId) {
            $('#level_select').html('<option value="">{{ __("Select Level") }}</option>');
            $('#language_select').html('<option value="">{{ __("Select Language") }}</option>');
            $('#batch_select').html('<option value="">{{ __("Select Batch") }}</option>');
            return;
        }

        $.ajax({
            url: "{{ route('admin.getStudentCourseDetails') }}",
            type: "GET",
            data: { course_id: courseId },
            success: function(res) {
                console.log('✅ AJAX response:', res);

                // Fill levels
                $('#level_select').empty().append('<option value="">{{ __("Select Level") }}</option>');
                if (res.levels && res.levels.length) {
                    $.each(res.levels, function(i, lvl){
                        $('#level_select').append('<option value="'+lvl+'">'+lvl+'</option>');
                    });
                }

                // Fill languages
                $('#language_select').empty().append('<option value="">{{ __("Select Language") }}</option>');
                if (res.languages && res.languages.length) {
                    $.each(res.languages, function(i, lang){
                        $('#language_select').append('<option value="'+lang+'">'+lang+'</option>');
                    });
                }

                // Fill batches
                $('#batch_select').empty().append('<option value="">{{ __("Select Batch") }}</option>');
                if (res.batches && res.batches.length) {
                    $.each(res.batches, function(i, batch){
                        $('#batch_select').append('<option value="'+batch.slug+'">'+batch.batch+'</option>');
                    });
                }
            },
            error: function(xhr, status, err) {
                console.error('❌ AJAX error:', err);
                $('#level_select').html('<option value="">{{ __("Select Level") }}</option>');
                $('#language_select').html('<option value="">{{ __("Select Language") }}</option>');
                $('#batch_select').html('<option value="">{{ __("Select Batch") }}</option>');
            }
        });
    });
});
</script>
@endpush
