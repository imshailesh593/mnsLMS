@extends('layouts.instructor')
@push('title', get_phrase('Enroll History'))
@push('meta')@endpush
@push('css')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
#loader {
    display: none;
    text-align: center;
    padding: 20px;
}
</style>
@endpush

@section('content')
<div class="container-fluid">

    <!-- Filters Section -->
    <div class="card mb-3">
        <div class="card-header">
            <h4 class="mb-0">Filter Enrolled Students</h4>
        </div>
        <div class="card-body">
            <div class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label>Course</label>
                    <select id="filterCourse" class="form-control select2">
                        <option value="">All Courses</option>
                        @foreach($courses as $course)
                            <option value="{{ $course->id }}">{{ $course->title }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-2">
                    <label>Level</label>
                    <select id="filterLevel" class="form-control">
                        <option value="">All</option>
                        <option value="beginner">Beginner</option>
                        <option value="intermediate">Intermediate</option>
                        <option value="advanced">Advanced</option>
                    </select>
                </div>

                <div class="col-md-2">
                    <label>Language</label>
                    <select id="filterLanguage" class="form-control">
                        <option value="">All</option>
                        <option value="english">English</option>
                        <option value="hindi">Hindi</option>
                        <option value="spanish">Spanish</option>
                    </select>
                </div>

                <div class="col-md-2">
                    <label>Batch</label>
                    <select id="filterBatch" class="form-control">
                        <option value="">All</option>
                        @foreach($batches as $batch)
                            <option value="{{ $batch->slug }}">{{ $batch->batch }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-2">
                    <label>Date Range</label>
                    <input type="text" id="filterDateRange" class="form-control" placeholder="Select Range">
                </div>

                <div class="col-md-1 text-end">
                    <button id="resetFilters" class="btn btn-secondary w-100">Reset</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Table Section -->
    <div class="card">
        <div class="card-header">
            <h4 class="mb-0">Enrolled Students</h4>
        </div>
        <div class="card-body">
            <div id="loader">Loading...</div>
            <div id="studentsTable">
                @include('admin.enroll.enrolled_student_table', ['enroll_history' => $enroll_history])
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')

<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>



<script>
$(document).ready(function() {
    
    alert('hi');
    
    $('.select2').select2();

    $('#filterDateRange').daterangepicker({
        autoUpdateInput: false,
        locale: { cancelLabel: 'Clear' }
    });

    $('#filterDateRange').on('apply.daterangepicker', function(ev, picker) {
        $(this).val(picker.startDate.format('MM/DD/YYYY') + ' - ' + picker.endDate.format('MM/DD/YYYY'));
        loadStudents();
    }).on('cancel.daterangepicker', function() {
        $(this).val('');
        loadStudents();
    });

    $('#filterCourse, #filterLevel, #filterLanguage, #filterBatch').on('change', function() {
        loadStudents();
    });

    $('#resetFilters').on('click', function() {
        $('#filterCourse, #filterLevel, #filterLanguage, #filterBatch').val('').trigger('change');
        $('#filterDateRange').val('');
        loadStudents();
    });

    function loadStudents(page = 1) {
        $('#loader').show();
        $.ajax({
            url: "{{ route('instructor.enrolled_students_ajax') }}",
            method: "GET",
            data: {
                course_id: $('#filterCourse').val(),
                level: $('#filterLevel').val(),
                language: $('#filterLanguage').val(),
                batch_id: $('#filterBatch').val(),
                eDateRange: $('#filterDateRange').val(),
                page: page
            },
            success: function(response) {
                // alert(response);
                $('#studentsTable').html(response);
                $('#loader').hide();
            }
        });
    }

    // Pagination Click (delegated)
    $(document).on('click', '.pagination a', function(e) {
        e.preventDefault();
        let page = $(this).attr('href').split('page=')[1];
        loadStudents(page);
    });
});
</script>
@endpush
