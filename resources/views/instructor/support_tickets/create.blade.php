@extends('layouts.instructor')

@push('title', get_phrase('Support Tickets Create'))

@push('meta')
@endpush

@push('css')
@endpush




@section('content')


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

<form method="POST" action="{{ route('instructor.tickets.store') }}">
@csrf
<div class="ol-card">
    <div class="ol-card-body">
        <input type="hidden" name="user_id" value="{{auth()->user()->id}}" />
        <input class="form-control mb-2" name="name" placeholder="Name" style="background:#f7f7f7" value="{{auth()->user()->name}}" readonly>
        <input class="form-control mb-2" name="email" placeholder="Email" style="background:#f7f7f7" value="{{auth()->user()->email}}" readonly>
        <input class="form-control mb-2" name="subject" placeholder="Subject">
        <textarea class="form-control mb-2" name="message" placeholder="Message"></textarea>

        <button class="btn ol-btn-primary">Create Ticket</button>
    </div>
</div>
</form>

@endsection
