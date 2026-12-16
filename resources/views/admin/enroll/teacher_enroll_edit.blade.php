@extends('layouts.admin')
@push('title', get_phrase('Teacher enrollment'))
@push('meta')@endpush
@push('css')@endpush

@section('content')
    @php
        // Active courses
        $courses = App\Models\Course::where('status', 'active')
            ->orderBy('id', 'desc')
            ->get();

        $students = App\Models\User::where('role', 'instructor')
            ->orderBy('name', 'asc')
            ->get();
            
        $selected_data = DB::table('enrollments2s')->where('id', $id)->first();
        $selected_batch = DB::table('batches')->where('slug', $selected_data->slug)->first();
        
         // ✅ Unique batches only
    $batches = DB::table('batches')
        ->select('slug', 'batch')
        ->groupBy('slug', 'batch')
        ->orderBy('id', 'desc')
        ->get();
    
    @endphp

    <div class="ol-card radius-8px">
        <div class="ol-card-body my-3 py-4 px-20px">
            <div class="d-flex align-items-center justify-content-between gap-3 flex-wrap flex-md-nowrap">
                <h4 class="title fs-16px">
                    <i class="fi-rr-settings-sliders me-2"></i>
                    {{ get_phrase('Enrolled Teacher Update') }}
                </h4>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6">
            <div class="ol-card p-4">
                <h3 class="title fs-14px mb-3">{{ get_phrase('Enrolled Teacher Update') }}</h3>
                <div class="ol-card-body">
                    <form action="{{ route('admin.teachers.update') }}" method="post" enctype="multipart/form-data">
                        @csrf
                        <input type="hidden" value="{{ $id }}" name="id" />

                        {{-- Select Teacher --}}
                        <div class="fpb-7 mb-3">
                            <label class="form-label ol-form-label">
                                {{ get_phrase('Select Teacher') }} <span class="required text-danger">*</span>
                            </label>
                            <select class="ol-select2" name="user_id[]" multiple required>
                                <option value="{{ $selected_data->user_id }}" selected>
                                {{ get_user_info($selected_data->user_id)->name }}
                                ({{ get_user_info($selected_data->user_id)->email }})
                            </option>
                                @foreach ($students as $student)
                                    <option value="{{ $student->id }}">{{ $student->name }} ({{ $student->email }})</option>
                                @endforeach
                            </select>
                        </div>
                        
                        <?php 
                        
                        $cdls = DB::table('courses')->where('id', $selected_batch->course_id)->get();
                        $ctitle = '';
                        
                        foreach ($cdls as $c){
                            $ctitle = $c->title;
                        }
                        
                        ?>
                        

                        {{-- Select Course --}}
                        <div class="fpb-7 mb-3">
                            <label class="form-label ol-form-label">
                                {{ get_phrase('Select Course') }} <span class="text-danger">*</span>
                            </label>
                            <select id="course_select" class="form-control ol-select2" name="course_id" required>
                                <option value="{{ $selected_batch->course_id }}">{{ $ctitle }}</option>
                                @foreach ($courses as $course)
                                    <option value="{{ $course->id }}">{{ $course->title }}</option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Level Dropdown --}}
                        <div class="fpb-7 mb-3">
                            <label class="form-label ol-form-label">{{ get_phrase('Level') }}</label>
                            <select id="course_level" class="form-control" name="level" required>
                                
                                <option value="{{ $selected_batch->level }}">{{ ucfirst($selected_batch->level) }}</option>
                                
                            </select>
                        </div>

                        {{-- Language Dropdown --}}
                        <div class="fpb-7 mb-3">
                            <label class="form-label ol-form-label">{{ get_phrase('Language') }}</label>
                            <select id="course_language" class="form-control" name="language" required>
                                <option value="{{ $selected_batch->language }}">{{ ucfirst($selected_batch->language) }}</option>
                            </select>
                        </div>

                        {{-- Select Batch --}}
                        <div class="fpb-7 mb-3">
                            <label class="form-label ol-form-label">
                                {{ get_phrase('Batch to enrol') }} <span class="text-danger">*</span>
                            </label>
                            <select id="batch_select" class="form-control ol-select2" name="batch_id[]" required>
                                
                                @foreach ($batches as $batch)
                                <option value="{{ $batch->slug }}" {{ $batch->slug == $selected_batch->slug ? 'selected' : '' }}>
                                    {{ ucfirst($batch->batch) }}
                                </option>
                            @endforeach
                                
                            </select>
                        </div>

                        {{-- Days --}}
                        <div class="fpb-7 mb-3">
                            <label class="form-label ol-form-label">{{ get_phrase('Days') }} <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" name="days" placeholder="365" value="{{ $selected_data->days ?? 0 }}" required />
                        </div>

                        <button type="submit" class="btn ol-btn-primary mt-2">{{ get_phrase('Enroll teacher') }}</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('js')
<script>
$(document).ready(function() {

    // On course change
    $('#course_select').on('change', function() {
        let courseId = $(this).val();

        if(courseId) {
            $.ajax({
                url: "{{ route('admin.getCourseDetails') }}",
                type: "GET",
                data: { course_id: courseId },
                success: function(response) {
                    if(response.success) {
                        // Fill Level
                        $('#course_level').empty().append('<option value="">Select Level</option>');
                        $('#course_level').append('<option value="'+response.level+'">'+response.level+'</option>');

                        // Fill Language
                        $('#course_language').empty().append('<option value="">Select Language</option>');
                        $('#course_language').append('<option value="'+response.language+'">'+response.language+'</option>');

                        // Fill Batches
                        $('#batch_select').empty().append('<option value="">Select Batch</option>');
                        $.each(response.batches, function(index, batch) {
                            $('#batch_select').append('<option value="'+batch.slug+'">'+batch.batch+'</option>');
                        });
                    }
                }
            });
        }
    });

});
</script>
@endpush
