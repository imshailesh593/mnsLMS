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





  <div class="ol-card radius-8px">
        <div class="ol-card-body my-3 py-18px px-20px">
            <div class="d-flex align-items-center justify-content-between gap-3 flex-wrap flex-md-nowrap">
                <h4 class="title fs-16px">
                    <i class="fi-rr-settings-sliders me-2"></i>
                    {{ get_phrase('Support Tickets Create') }}
                </h4>
            </div>
        </div>
    </div>

<form method="POST" action="{{ route('tickets.store') }}">
@csrf
<div class="ol-card">
    <div class="ol-card-body">
        <input type="hidden" name="user_id" value="{{auth()->user()->id}}" />
        <input class="form-control mb-2" name="name" placeholder="Name" style="background:#f7f7f7" value="{{auth()->user()->name}}" readonly>
        <input class="form-control mb-2" name="email" placeholder="Email" style="background:#f7f7f7" value="{{auth()->user()->email}}" readonly>
        <input class="form-control mb-2" name="subject" placeholder="Subject">
        <textarea class="form-control mb-2" name="message" placeholder="Message"></textarea>
        <hr/>
        <button class="eBtn gradient">Create Ticket</button>
    </div>
</div>
</form>

@endsection
