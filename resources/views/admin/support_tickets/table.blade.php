<table class="table eTable">
    <thead>
        <tr>
            <th>#</th>
            <th>User</th>
            <th>Subject</th>
            <th>Status</th>
            <th>Replied</th>
            <th>Options</th>
        </tr>
    </thead>
    <tbody>
        @forelse($tickets as $key=>$ticket)
        <tr>
            <td>{{ $key+1 }}</td>
            <td>
                <b>{{ $ticket->name }}</b><br>
                {{ $ticket->email }}
            </td>
            <td>{{ $ticket->subject }}</td>
            <td>
                <span class="badge bg-{{ $ticket->status=='open'?'success':'primary' }}">
                    {{ ucfirst($ticket->status) }}
                </span>
            </td>
            <td>{{ $ticket->reply }}</td>
            <td>
                <centers><a href="{{ route('admin.tickets.edit',$ticket->id) }}" class="" style="color:green"> <i class="fa fa-reply"></i> </a> &nbsp; 
                <a onclick="return confirm('Delete?')" href="{{ route('admin.tickets.delete',$ticket->id) }}" class="" style="color:red"><i class="fa-solid fa-trash"></i>
</a></centers>
            </td>
        </tr>
        @empty
        <tr>
            <td colspan="6" class="text-center">No tickets found</td>
        </tr>
        @endforelse
    </tbody>
</table>

{{ $tickets->links() }}






