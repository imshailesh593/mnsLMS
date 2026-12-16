@extends('layouts.default')

@section('content')

<section class="my-course-content">
    <div class="profile-banner-area"></div>
    <div class="container profile-banner-area-container">
        <div class="row">
            @include('frontend.default.student.left_sidebar')

            <div class="col-lg-9 px-4">
                <!-- Header section -->
                <div class="ol-card radius-8px print-d-none">
                    <div class="ol-card-body my-3 py-4 px-20px">
                        <div class="d-flex align-items-center justify-content-between gap-3 flex-wrap flex-md-nowrap">
                            <h4 class="title fs-16px">
                                <i class="fi-rr-settings-sliders me-2"></i>
                                <span>{{ get_phrase('Appointment') }}</span>
                            </h4>

                            @if(auth()->user()->role != 'instructor')
                                @if(auth()->user()->role == 'parent')
                                    <a href="{{ route('parent.appointments.create') }}" class="btn ol-btn-outline-secondary d-flex align-items-center cg-10px">
                                        <span class="fi-rr-plus"></span>
                                        <span>Add New Appointment</span>
                                    </a>
                                @endif

                                @if(auth()->user()->role == 'student')
                                    <a href="{{ route('student.appointments.create') }}" class="btn ol-btn-outline-secondary d-flex align-items-center cg-10px">
                                        <span class="fi-rr-plus"></span>
                                        <span>Add New Appointment</span>
                                    </a>
                                @endif
                            @endif
                        </div>
                    </div>
                </div>

                <!-- Filter section (Dropdowns) -->
                <div class="row">
                    <div class="col-md-12">
                        <div class="filter-container">
                            <div class="form-group mb-3">
                                <label for="status_filter">Filter by Status:</label>
                                <select id="status_filter" class="form-control">
                                    <option value="">All Statuses</option>
                                    <option value="1">Open</option>
                                    <option value="2">Close</option>
                                    <option value="3">Approved</option>
                                    <option value="4">Rejected</option>
                                </select>
                            </div>
                            <div class="form-group mb-3">
                                <label for="teacher_filter">Filter by Teacher:</label>
                                <select id="teacher_filter" class="form-control">
                                    <option value="">All Teachers</option>
                                    @foreach($teachers as $teacher)
                                        <option value="{{ $teacher->id }}">{{ $teacher->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Appointments table -->
                <div class="row">
                    <div class="col-md-12">
                        @if (session('msg'))
                            <div class="alert alert-success">
                                {{ session('msg') }}
                            </div>
                        @endif

                        <div class="table-responsive" id="appointments_table">
                            <table class="table eTable eTable-2 print-table">
                                <thead>
                                    <tr>
                                        <th scope="col">S.No</th>
                                        <th scope="col">Teacher's Name</th>
                                        <th scope="col">Date</th>
                                        <th scope="col">Start Time</th>
                                        <th scope="col">Status</th>
                                        <th scope="col">Options</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <!-- Data will be inserted here dynamically via Ajax -->
                                </tbody>
                            </table>

                            <div id="pagination_links"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

@endsection

@push('js')
<script>
$(document).ready(function(){
    // Function to load appointments with selected filters
    function loadAppointments(page = 1) {
        let status = $('#status_filter').val();
        let teacher = $('#teacher_filter').val();

        $.ajax({
            url: '{{ route('student.appointments.fetch') }}',
            type: 'GET',
            data: {
                status: status,
                teacher: teacher,
                page: page
            },
            success: function(response) {
                let html = '';
                let statusClass = '';
                
                // Loop through appointments and display them
                $.each(response.data, function(index, appointment) {
                    switch(appointment.status) {
                        case 1: statusClass = 'badge bg-primary'; status = 'open'; break;
                        case 2: statusClass = 'badge bg-dark'; status = 'close'; break;
                        case 3: statusClass = 'badge bg-success'; status = 'approved'; break;
                        case 4: statusClass = 'badge bg-danger'; status = 'rejected'; break;
                    }

                    html += `
                        <tr>
                            <td>${index + 1}</td>
                            <td>${appointment.teacher_name}</td>
                            <td>${appointment.booking_date}</td>
                            <td>${appointment.booking_time}</td>
                            <td><span class="${statusClass}">${status}</span></td>
                            <td>
                                <a href="/student-appointments/edit/${appointment.id}">Edit</a> &nbsp;
                                <a href="/student-appointments/delete/${appointment.id}">Delete</a>
                            </td>
                        </tr>
                    `;
                });

                $('#appointments_table tbody').html(html);
                $('#pagination_links').html(response.links);
            }
        });
    }

    // Load initial data
    loadAppointments();

    // Change event for filters
    $('#status_filter, #teacher_filter').change(function(){
        loadAppointments();
    });

    // Pagination handling
    $(document).on('click', '.pagination a', function(e){
        e.preventDefault();
        let page = $(this).attr('href').split('page=')[1];
        loadAppointments(page);
    });
});
</script>


<style>
    
    
.filter-container {
    display: flex;
    gap: 20px; /* Adjust space between the filters */
    align-items: center; /* Align the filters vertically centered */
    margin-bottom: 20px;
    background:white;
    padding:20px;
    border-radius:10px;
    position:relative;
    /*float:right;*/
}
    
    
</style>

@endpush
