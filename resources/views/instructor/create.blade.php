@extends('layouts.admin')
@section('content')

<form method="POST" action="{{ route('admin.tickets.store') }}">
@csrf
<div class="ol-card">
    <div class="ol-card-body">

        <input class="form-control mb-2" name="name" placeholder="Name">
        <input class="form-control mb-2" name="email" placeholder="Email">
        <input class="form-control mb-2" name="subject" placeholder="Subject">
        <textarea class="form-control mb-2" name="message" placeholder="Message"></textarea>

        <button class="btn ol-btn-primary">Create Ticket</button>
    </div>
</div>
</form>

@endsection
