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


<form method="POST" action="{{ route('admin.tickets.reply') }}">
@csrf
<div class="ol-card">
    <div class="ol-card-body">
            <input type="hidden" name="ticket_id" value="{{ $ticket->id }}">
            <input type="hidden" name="user_id" value="{{ $ticket->user_id }}">
            <select name="status" class="form-control mb-2">
                <option value="{{$ticket->status}}" {{ $ticket->status=='open'?'selected':'' }}>{{ $ticket->status=='open'?'-- Select Status --':$ticket->status }}</option>
                <option value="pending">Pending</option>
                <option value="closed">Closed</option>
            </select>
        
<textarea name="message" class="form-control mb-2" placeholder="Reply">{{$ticket->reply}}</textarea>

        <button class="btn ol-btn-primary">Send</button>
    </div>
</div>
</form>
        
        

    </div>
</div>

@endsection
