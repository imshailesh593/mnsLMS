@extends('layouts.instructor')
@push('title', get_phrase('Appointments'))
@push('css')
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
<style>
td, th {
    text-align:center;
    vertical-align: middle;
}
.filter-bar {
    background: #f9f9f9;
    padding: 12px;
    border-radius: 8px;
    margin-bottom: 15px;
}
</style>
@endpush

@section('content')


   
        @if (session('msg'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <strong>Success:</strong> {{ session('msg') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

<div class="ol-card radius-8px print-d-none">
    <div class="ol-card-body my-3 py-4 px-20px">
        <div class="d-flex align-items-center justify-content-between gap-3 flex-wrap flex-md-nowrap">
            <h4 class="title fs-16px">
                <i class="fi-rr-settings-sliders me-2"></i>
                <span>{{ get_phrase('Appointments') }}</span>
            </h4>

            <a href="https://sandipani.co/instructor/teacher-create-schedule" class="btn ol-btn-outline-secondary d-flex align-items-center cg-10px">
                <span class="fi-rr-plus"></span>
                <span>Add Schedule</span>
            </a>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="filter-bar">
    <div class="row g-2">
        <div class="col-md-4">
            <input type="text" id="searchInput" class="form-control" placeholder="Search by title, teacher, or user">
        </div>
        <div class="col-md-3">
            <select id="statusFilter" class="form-control">
                <option value="">All Status</option>
                <option value="date_wise">Date Wise</option>
                <option value="day_wise">Day Wise</option>
                <option value="weekly">Weekly</option>
            </select>
        </div>
        <div class="col-md-3">
            <input type="date" id="dateFilter" class="form-control">
        </div>
        <div class="col-md-2">
            <button id="resetFilters" class="btn btn-secondary w-100">Reset Filters</button>
        </div>
    </div>
</div>

<!-- Table -->
<div class="card p-3">
    <div class="table-responsive" id="appointmentsTable">
        @include('instructor.appointments.schedules_table', ['schedules' => $schedules])
    </div>
</div>

@endsection

@push('js')
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.4/jquery.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>

<script>
$(document).ready(function(){

    function fetchSchedules(){
        let search = $('#searchInput').val();
        let status = $('#statusFilter').val();
        let date = $('#dateFilter').val();

        $.ajax({
            url: "{{ route('instructor.schedules.filter') }}",
            type: "GET",
            data: { search: search, status: status, date: date },
            success: function(data){
                $('#appointmentsTable').html(data);
            },
            error: function(){
                toastr.error('Failed to fetch data.');
            }
        });
    }

    $('#searchInput').on('keyup', fetchSchedules);
    $('#statusFilter, #dateFilter').on('change', fetchSchedules);
    $('#resetFilters').on('click', function(){
        $('#searchInput').val('');
        $('#statusFilter').val('');
        $('#dateFilter').val('');
        fetchSchedules();
    });

});
</script>
@endpush
