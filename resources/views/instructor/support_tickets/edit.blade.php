@extends('layouts.instructor')

@push('title', get_phrase('Support'))

@push('meta')
@endpush

@push('css')
@endpush




@section('content')

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" integrity="sha512-DTOQO9RWCH3ppGqcWaEA1BIZOC6xxalwEsw9c2QQeAIftl+Vegovlnee1c9QX4TctnWMn13TZye+giMm8e2LwA==" crossorigin="anonymous" referrerpolicy="no-referrer" />


  <div class="ol-card radius-8px">
        <div class="ol-card-body my-3 py-18px px-20px">
            <div class="d-flex align-items-center justify-content-between gap-3 flex-wrap flex-md-nowrap">
                <h4 class="title fs-16px">
                    <i class="fi-rr-settings-sliders me-2"></i>
                    {{ get_phrase('Support Tickets Update') }}
                </h4>
            </div>
        </div>
    </div>
        

<div class="ol-card">
    <div class="ol-card-body">


        <form method="POST" action="{{ route('instructor.tickets.update',$ticket->id) }}">
@csrf
<div class="ol-card">
    <div class="ol-card-body">

        <input class="form-control mb-2" name="name" placeholder="Name" style="background:#f7f7f7" value="{{auth()->user()->name}}" readonly>
        <input class="form-control mb-2" name="email" placeholder="Email" style="background:#f7f7f7" value="{{auth()->user()->email}}" readonly>
        <input class="form-control mb-2" name="subject" placeholder="Subject" value="{{ $ticket->subject }}">
        <textarea class="form-control mb-2" name="message" placeholder="Message">{{ $ticket->message }}</textarea>

        <button class="btn ol-btn-primary">Update Ticket</button>
    </div>
</div>
</form>
        
        

    </div>
</div>

@endsection
