@extends('layouts.admin')
@section('content')

<div class="ol-card">
    <div class="ol-card-body p-3">

        {{-- Search & Filter --}}
        <div class="row mb-3">
            <div class="col-md-4">
                <input type="text" id="search" class="form-control" placeholder="Search name / email / subject">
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
            @include('admin.support_tickets.table')
        </div>

    </div>
</div>

@endsection

@push('scripts')
<script>
    function fetchTickets(page = 1) {
        $.ajax({
            url: "{{ route('admin.tickets.ajax') }}",
            data: {
                search: $('#search').val(),
                status: $('#status').val(),
                page: page
            },
            success: function (data) {
                $('#ticketTable').html(data);
            }
        });
    }

    $('#search').on('keyup', function () {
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
</script>
@endpush
