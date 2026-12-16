<table class="table eTable">
    <thead>
        <tr>
            <th>#</th>
            <th>User</th>
            <th>Subject</th>
            <th>Status</th>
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
                <span class="badge bg-{{ $ticket->status=='open'?'success':'warning' }}">
                    {{ ucfirst($ticket->status) }}
                </span>
            </td>
            <td>
                <a href="{{ route('admin.tickets.edit',$ticket->id) }}" class="btn btn-sm btn-primary">Edit</a>
                <a onclick="return confirm('Delete?')" href="{{ route('admin.tickets.delete',$ticket->id) }}" class="btn btn-sm btn-danger">Delete</a>
            </td>
        </tr>
        @empty
        <tr>
            <td colspan="5" class="text-center">No tickets found</td>
        </tr>
        @endforelse
    </tbody>
</table>

{{ $tickets->links() }}
