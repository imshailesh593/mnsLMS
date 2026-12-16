@extends('layouts.admin')
@push('title', get_phrase('Enroll History'))
@push('meta')@endpush

@push('css')
<style>
    .filter-bar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 10px;
        margin-bottom: 15px;
    }
    .filter-bar input,
    .filter-bar select {
        flex: 1;
        min-width: 180px;
    }
    .filter-bar button {
        flex-shrink: 0;
        padding: 8px 16px;
    }
    .loading {
        text-align: center;
        padding: 20px;
        font-weight: 600;
    }
</style>
@endpush

@section('content')

@php
    use Illuminate\Support\Facades\DB;
    use App\Models\Course;

    $courses = Course::select('id', 'title')->where('status', 'active')->get();

    $levels = DB::table('courses')
        ->select('level')
        ->distinct()
        ->pluck('level')
        ->filter()
        ->values();

    $languages = DB::table('languages')
        ->get();
@endphp

<div class="ol-card radius-8px">
    <div class="ol-card-body py-12px px-20px d-flex justify-content-between align-items-center flex-wrap">
        <h4 class="title fs-16px"><i class="fi-rr-settings-sliders me-2"></i>{{ get_phrase('Enroll History') }}</h4>
        <a href="{{ route('admin.teachers.enroll') }}" class="btn ol-btn-outline-secondary d-flex align-items-center cg-10px">
            <span class="fi-rr-plus"></span><span>{{ get_phrase('Add new enrollment') }}</span>
        </a>
    </div>
</div>

<div class="ol-card">
    <div class="ol-card-body p-3">
        <div class="filter-bar">
            <input type="text" id="search" class="form-control" placeholder="Search name or email">

            <select id="course_id" class="form-select">
                <option value="">All Courses</option>
                @foreach($courses as $course)
                    <option value="{{ $course->id }}">{{ $course->title }}</option>
                @endforeach
            </select>

            <select id="level" class="form-select">
                <option value="">All Levels</option>
                <!--@foreach($levels as $lvl)-->
                    <option value="beginner">Beginner</option>
                    <option value="intermediate">Intermediate</option>
                    <option value="advance">Advance</option>
                <!--@endforeach-->
            </select>

            <select id="language" class="form-select">
                <option value="">All Languages</option>
                @foreach($languages as $lang)
                    <option value="{{ strtolower($lang->name) }}">{{ ucfirst($lang->name) }}</option>
                @endforeach
            </select>

            <button class="btn ol-btn-primary" id="filterBtn">Filter</button>
            <button class="btn ol-btn-light" id="resetBtn">Reset</button>
        </div>

        <div id="enrollTableArea" class="table-responsive"></div>
    </div>
</div>
@endsection

@push('js')
<script>
"use strict";
$(document).ready(function(){
    function fetchData(page = 1) {
        let search = $('#search').val();
        let course_id = $('#course_id').val();
        let level = $('#level').val();
        let language = $('#language').val();

        $('#enrollTableArea').html('<div class="loading">Loading...</div>');

        $.ajax({
            url: "{{ route('admin.teacher_enroll.history.ajax') }}",
            type: "GET",
            data: { search, course_id, level, language, page },
            success: function(response){
                $('#enrollTableArea').html(response);
            },
            error: function(){
                $('#enrollTableArea').html('<div class="loading text-danger">Error loading data.</div>');
            }
        });
    }

    fetchData();

    $('#filterBtn').on('click', function(e){
        e.preventDefault();
        fetchData();
    });

    $('#resetBtn').on('click', function(){
        $('#search').val('');
        $('#course_id').val('');
        $('#level').val('');
        $('#language').val('');
        fetchData();
    });

    $('#search').on('keyup', function(){
        fetchData();
    });

    $(document).on('click', '.pagination a', function(e){
        e.preventDefault();
        let page = $(this).attr('href').split('page=')[1];
        fetchData(page);
    });
});
</script>
@endpush
