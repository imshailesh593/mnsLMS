@extends('layouts.admin')
@push('title', get_phrase('Appointment'))
@push('meta')@endpush
@push('css')
<style>
td, th {
    text-align: center;
}
.search-bar {
    max-width: 250px;
    display: inline-block;
}
.filter-select {
    width: 180px;
    display: inline-block;
}
</style>
@endpush

@section('content')
<!-- Header and Add Button -->
<div class="ol-card radius-8px print-d-none">
    <div class="ol-card-body my-3 py-4 px-20px">
        <div class="d-flex align-items-center justify-content-between gap-3 flex-wrap flex-md-nowrap">
            <h4 class="title fs-16px">
                <i class="fi-rr-settings-sliders me-2"></i>
                <span>{{ get_phrase('Appointment') }}</span>
            </h4>

            @if(auth()->user()->role != 'instructor')
            <a href="{{route('admin.appointments.create')}}" class="btn ol-btn-outline-secondary d-flex align-items-center cg-10px">
                <span class="fi-rr-plus"></span>
                <span>Add New Appointment</span>
            </a>
            @endif
        </div>
    </div>
</div>







<!-- Filters -->
<div class="row mb-3">
    <div class="col-md-3">
        <input type="text" id="searchInput" class="form-control search-bar" placeholder="Search by keywords" style="width:100%">
    </div>
    <div class="col-md-3">
        <select id="statusFilter" class="form-select filter-select">
            <option value="">Filter by Status</option>
            <option value="1">Open</option>
            <option value="2">Close</option>
            <option value="3">Approved</option>
            <option value="4">Rejected</option>
        </select>
    </div>
</div>

<!-- Appointment Table -->
<div class="row">
    <div class="col-md-12">
        @if (session('msg'))
        <div class="alert alert-success">{{ session('msg') }}</div>
        @endif

        <div class="table-responsive overflow-auto course_list" id="appointmentTable">
            @include('admin.appointments.table')
        </div>
    </div>
</div>

@endsection

@push('js')
<script>
$(document).ready(function(){
    // AJAX search and filter
    function fetchAppointments(){
        $.ajax({
            url: "{{ route('admin.appointments.search') }}",
            type: "GET",
            data: {
                search: $('#searchInput').val(),
                status: $('#statusFilter').val()
            },
            beforeSend: function(){
                $('#appointmentTable').html('<div class="text-center py-3">Loading...</div>');
            },
            success: function(data){
                $('#appointmentTable').html(data);
            }
        });
    }

    $('#searchInput').on('keyup', fetchAppointments);
    $('#statusFilter').on('change', fetchAppointments);
});
</script>
@endpush
