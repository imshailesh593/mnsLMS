@extends('layouts.default')

@push('title', get_phrase('Support Tickets'))


@push('meta')@endpush
@push('css')@endpush
@section('content')




    <section class="my-course-content">
        <div class="profile-banner-area"></div>
        <div class="container profile-banner-area-container">
            <div class="row">
                @include('frontend.default.student.left_sidebar')

                <div class="col-lg-9 px-4">



<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" integrity="sha512-DTOQO9RWCH3ppGqcWaEA1BIZOC6xxalwEsw9c2QQeAIftl+Vegovlnee1c9QX4TctnWMn13TZye+giMm8e2LwA==" crossorigin="anonymous" referrerpolicy="no-referrer" />


<div class="ol-card">
    <div class="ol-card-body p-3">
        
        <a href="{{ route('tickets.create') }}" class="eBtn gradient">
            + Create Ticket
        </a>
        
      

  <div class="ol-card radius-8px">
        <div class="ol-card-body my-3 py-18px px-20px">
            <div class="d-flex align-items-center justify-content-between gap-3 flex-wrap flex-md-nowrap">
                <h4 class="title fs-16px">
                    <i class="fi-rr-settings-sliders me-2"></i>
                    {{ get_phrase('Support Tickets') }}
                </h4>
            </div>
        </div>
    </div>
        

        {{-- Search & Filter --}}
        <div class="row mb-3">
            <div class="col-md-4">
                <input type="text" id="searches" class="form-control" placeholder="Search name / email / subject">
            </div>

            <div class="col-md-3">
                <select id="status" class="form-control">
                    <option value="">All Status</option>
                    <option value="open">Open</option>
                    <option value="closed">Closed</option>
                </select>
            </div>
        </div>

        {{-- Table --}}
        <div id="ticketTable">
            
            @include('frontend.default.student.support_tickets.table')
        </div>

    </div>
</div>





<script>
$(document).ready(function(){

    function fetchTickets(page = 1) {
        $.ajax({
            url: "{{ route('tickets.ajax') }}",
            type: "GET",
            data: {
                search: $('#searches').val(),
                status: $('#status').val(),
                page: page
            },
            success: function (data) {
                $('#ticketTable').html(data);
            }
        });
    }

    $('#searches').on('keyup', function () {
        fetchTickets();
    });

    $('#status').on('change', function () {
        fetchTickets();
    });

    $(document).on('click', '.pagination a', function(e){
        e.preventDefault();
        let page = $(this).attr('href').split('page=')[1];
        fetchTickets(page);
    });

});
</script>





@endsection


