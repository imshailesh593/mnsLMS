@extends('layouts.admin')
@push('title', get_phrase('Enroll History'))
@push('meta')@endpush
@push('css')
<style>
    .search-filter-row {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        align-items: center;
    }
    .search-filter-row select,
    .search-filter-row input {
        min-width: 180px;
    }
    .table th, .table td {
        vertical-align: middle;
    }
    .table td .title {
        font-weight: 600;
    }
    .table td .sub-title2 {
        color: #6c757d;
        font-size: 12px;
    }
</style>






<style>
    .search-filter-row {
        display: flex;
        flex-wrap: nowrap;          /* Inline row ke liye nowrap */
        gap: 10px;
        align-items: center;
        justify-content: flex-start;
        width: 100%;
    }
    .search-filter-row select,
    .search-filter-row input {
        min-width: 180px;
        width: auto;
        flex: 0 0 180px;            /* Fixed width, saare inline rahenge */
    }
    .search-filter-row button {
        flex: 0 0 auto;
        white-space: nowrap;
    }
    /* Responsive mobile ke liye */
    @media (max-width: 600px) {
        .search-filter-row {
            flex-wrap: wrap;
        }
    }
    .table th, .table td {
        vertical-align: middle;
    }
    .table td .title {
        font-weight: 600;
    }
    .table td .sub-title2 {
        color: #6c757d;
        font-size: 12px;
    }
</style>









@endpush

@section('content')

<div class="ol-card radius-8px mb-3">
    <div class="ol-card-body d-flex align-items-center justify-content-between flex-wrap gap-2">
        <h4 class="title fs-16px">
            <i class="fi-rr-settings-sliders me-2"></i>
            {{ get_phrase('Enroll History') }}
        </h4>

        <a href="{{ route('admin.student.enroll') }}" class="btn ol-btn-primary d-flex align-items-center cg-10px">
            <i class="fi-rr-plus"></i>
            <span>{{ get_phrase('Add new enrollment') }}</span>
        </a>
    </div>
</div>

@php
    $courses = App\Models\Course::whereIn('status', ['active','private'])->get();
@endphp

<div class="ol-card">
    <div class="ol-card-body p-4">

        {{-- 🔍 Filters --}}
        <form id="filterForm" class="mb-4">
            <div class="search-filter-row">
                <input type="text" name="search" class="form-control" placeholder="Search name or email">

                <select name="course" class="form-select">
                    <option value="">{{ get_phrase('All Courses') }}</option>
                    @foreach ($courses as $course)
                        <option value="{{ $course->id }}">{{ $course->title }}</option>
                    @endforeach
                </select>

                <select name="level" class="form-select">
                    <option value="">{{ get_phrase('All Levels') }}</option>
                    <option value="Beginner">Beginner</option>
                    <option value="Intermediate">Intermediate</option>
                    <option value="Advanced">Advanced</option>
                </select>

                <select name="language" class="form-select">
                    <option value="">{{ get_phrase('All Languages') }}</option>
                    <option value="English">English</option>
                    <option value="Hindi">Hindi</option>
                </select>

                <button type="submit" class="btn ol-btn-primary">{{ get_phrase('Filter') }}</button>
                <button type="button" class="btn ol-btn-light" id="resetBtn">{{ get_phrase('Reset') }}</button>
            </div>
        </form>

        {{-- 📋 Table Container (AJAX Updates Here) --}}
        <div id="enrollHistoryTable">
            @include('admin.enroll.student_enroll_table_history', ['enroll_history' => $enroll_history])
        </div>
    </div>
</div>

@endsection

@push('js')
<script>
"use strict";
$(document).ready(function() {

    // Load initial data
    loadTable();

    // Filter form submit
    $('#filterForm').on('submit', function(e) {
        e.preventDefault();
        loadTable();
    });

    // Reset button
    $('#resetBtn').on('click', function() {
        $('#filterForm')[0].reset();
        loadTable();
    });

    // Delegate pagination clicks (AJAX)
    $(document).on('click', '#enrollHistoryTable .pagination a', function(e) {
        e.preventDefault();
        let url = $(this).attr('href');
        loadTable(url);
    });

    // 🔁 Load Table via AJAX
    function loadTable(url = "{{ route('admin.student_enroll.history.ajax') }}") {
        let formData = $('#filterForm').serialize();

        $.ajax({
            url: url,
            type: 'GET',
            data: formData,
            beforeSend: function() {
                $('#enrollHistoryTable').html('<div class="text-center p-4">Loading...</div>');
            },
            success: function(response) {
                $('#enrollHistoryTable').html(response);
            },
            error: function() {
                $('#enrollHistoryTable').html('<div class="text-center text-danger p-4">Error loading data.</div>');
            }
        });
    }

});
</script>
@endpush
