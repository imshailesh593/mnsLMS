@extends('layouts.admin')
@section('content')

<div class="ol-card">
    <div class="ol-card-body">

        <h5>{{ $ticket->subject }}</h5>
        <p>{{ $ticket->message }}</p>

        <form method="POST" action="{{ route('admin.tickets.update',$ticket->id) }}">
            @csrf
            <select name="status" class="form-control mb-2">
                <option value="open" {{ $ticket->status=='open'?'selected':'' }}>Open</option>
                <option value="pending">Pending</option>
                <option value="closed">Closed</option>
            </select>

            <button class="btn ol-btn-primary">Update</button>
        </form>

    </div>
</div>

@endsection
