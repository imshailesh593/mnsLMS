@extends('layouts.admin')
@push('title', get_phrase('Batches'))
@push('meta')@endpush
@push('css')
<style>
    td, th {
        text-align: center;
    }
</style>
@endpush
@section('content')

<!-- Header -->
<div class="ol-card radius-8px print-d-none">
    <div class="ol-card-body my-3 py-4 px-20px">
        <div class="d-flex align-items-center justify-content-between gap-3 flex-wrap flex-md-nowrap">
            <h4 class="title fs-16px">
                <i class="fi-rr-settings-sliders me-2"></i>
                <span>{{ get_phrase('Batches') }}</span>
            </h4>
            <a href="{{ route('admin.batches.create') }}" class="btn ol-btn-outline-secondary d-flex align-items-center cg-10px">
                <span class="fi-rr-plus"></span>
                <span>Add New Batches</span>
            </a>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="card mb-3">
    <div class="card-body">
        <form id="filterForm" class="row g-3">
            <div class="col-md-3">
                <input type="text" id="search" name="search" class="form-control" placeholder="Search batches...">
            </div>
            <div class="col-md-3">
                <select name="course_id" id="course_id" class="form-control">
                    <option value="">All Courses</option>
                    @foreach(DB::table('courses')->get() as $course)
                        <option value="{{ $course->id }}">{{ $course->title }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <select name="level" id="level" class="form-control">
                    <option value="">All Levels</option>
                    <option value="beginner">Beginner</option>
                    <option value="intermediate">Intermediate</option>
                    <option value="advanced">Advanced</option>
                </select>
            </div>
            <div class="col-md-2">
                <select name="language" id="language" class="form-control">
                    <option value="">All Languages</option>
                    <option value="english">English</option>
                    <option value="hindi">Hindi</option>
                    <option value="other">Other</option>
                </select>
            </div>
            <div class="col-md-2">
                <button type="button" id="resetFilters" class="btn btn-secondary w-100">Reset</button>
            </div>
        </form>
    </div>
</div>

<!-- Table -->
<div class="row">
    <div class="col-md-12">
        @if (session('msg'))
            <div class="alert alert-success">
                {{ session('msg') }}
            </div>
        @endif

        <div class="table-responsive overflow-auto course_list overflow-auto" id="batchTable">
            
            <!-- Initial Table (default load) -->
            <table class="table eTable eTable-2 print-table">
                <thead>
                    <tr>
                        <th>S.No</th>
                        <th>Batches</th>
                        <th>Total Students</th>
                        <th>Course</th>
                        <th>Level</th>
                        <th>Language</th>
                        <th>Start</th>
                        <th>Start Time</th>
                        <th>Duration</th>
                        <th>Duration of batch</th>
                        <th>Days</th>
                        <th class="print-d-none">Options</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $data = DB::table('batches')->orderBy('id', 'desc')->paginate(10);
                    @endphp
                    @foreach ($data as $key => $d)
                    <tr>
                        <td>{{ $key + 1 }}</td>
                        <td>{{ $d->batch }}</td>
                        <td>{{ $d->number_od_students }}</td>
                        <td>{{ optional(DB::table('courses')->where('id', $d->course_id)->first())->title }}</td>
                        <td>{{ ucfirst($d->level) }}</td>
                        <td>{{ ucfirst($d->language) }}</td>
                        <td>{{ date('d F, Y', strtotime($d->start)) }}</td>
                        <td>{{ date('h:i A', strtotime($d->starttime)) }}</td>
                        <td>{{ $d->duration }} Minutes</td>
                        <td>{{$d->duration_of_batch}} Days</td>
                        <td>
                            <?php 
                                if ($d->batch_days) {
        $days = json_decode($d->batch_days, true);
        echo implode(', ', array_map('ucfirst', $days));
    } else {
        echo '--';
    }
                            ?>
                        </td>
                        <td class="print-d-none">
                            <center>
                                <div class="dropdown ol-icon-dropdown ol-icon-dropdown-transparent">
                                    <button class="btn ol-btn-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                        <span class="fi-rr-menu-dots-vertical"></span>
                                    </button>
                                    <ul class="dropdown-menu">
                                        <li>
                                            <a class="dropdown-item" href="{{ route('admin.batches.edit', $d->id) }}">{{ get_phrase('Edit') }}</a>
                                        </li>
                                        <li>
                                            <a class="dropdown-item"
                                               onclick="confirmModal('{{ route('admin.batches.delete', $d->id) }}')"
                                               href="javascript:void(0)">{{ get_phrase('Delete') }}</a>
                                        </li>
                                    </ul>
                                </div>
                            </center>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>

            {{ $data->links('pagination::bootstrap-4') }}
        </div>
    </div>
</div>

@endsection

@push('js')
<script>
$(document).ready(function () {
    function loadData(page = 1) {
        let search = $('#search').val();
        let course_id = $('#course_id').val();
        let level = $('#level').val();
        let language = $('#language').val();

        $.ajax({
            url: "{{ route('admin.batches.filter') }}",
            method: "GET",
            data: {
                search: search,
                course_id: course_id,
                level: level,
                language: language,
                page: page
            },
            success: function (res) {
                $('#batchTable').html(res);
            }
        });
    }

    // Search input
    $('#search').on('keyup', function () {
        loadData();
    });

    // Dropdown filters
    $('#course_id, #level, #language').on('change', function () {
        loadData();
    });

    // Reset button
    $('#resetFilters').on('click', function () {
        $('#search').val('');
        $('#course_id').val('');
        $('#level').val('');
        $('#language').val('');
        loadData();
    });

    // Pagination links
    $(document).on('click', '.pagination a', function (e) {
        e.preventDefault();
        let page = $(this).attr('href').split('page=')[1];
        loadData(page);
    });
});
</script>
@endpush
