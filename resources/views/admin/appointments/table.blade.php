<table class="table eTable eTable-2 print-table">
    <thead>
        <tr>
            <th>S.No</th>
            <th>Teacher Name</th>
            <th>Meeting Date / Day</th>
            <th>Start Time</th>
            <th>User Name</th>
            <th>Reason</th>
            <th>Status</th>
            <th class="print-d-none">Options</th>
        </tr>
    </thead>
    <tbody>
        @php $i = 1; @endphp
        @foreach($data as $d)
            @php
                $teacher = DB::table('users')->where('id', $d->teachers)->first();
                $user = DB::table('users')->where('id', $d->user_id)->first();
                $statusText = ['1'=>'open','2'=>'close','3'=>'approved','4'=>'reject'][$d->status] ?? 'unknown';
                $colors = ['1'=>'primary','2'=>'dark','3'=>'success','4'=>'danger'][$d->status] ?? 'secondary';

                // If booking_date missing, show weekday name
                $displayDate = $d->booking_date ?: \Carbon\Carbon::parse($d->created_at)->format('l');
            @endphp
            <tr>
                <td>{{ $i++ }}</td>
                <td>{{ $teacher->name ?? 'N/A' }}</td>
                <td>{{ $displayDate }}</td>
                <td>{{ $d->booking_time }}</td>
                <td>{{ $user->name ?? 'N/A' }}</td>
                <td>{{ $d->reason }}</td>
                <td>
                    <span class="badge bg-{{ $colors }}">{{ ucfirst($statusText) }}</span>
                </td>
                <td class="print-d-none">
                    <div class="dropdown ol-icon-dropdown ol-icon-dropdown-transparent">
                        <button class="btn ol-btn-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                            <span class="fi-rr-menu-dots-vertical"></span>
                        </button>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="{{ route('admin.appointments_edit.edit', $d->id) }}">Edit</a></li>
                            <li><a class="dropdown-item" href="javascript:void(0)" onclick="confirmModal('{{ route('admin.appointments.delete', $d->id) }}')">Delete</a></li>
                        </ul>
                    </div>
                </td>
            </tr>
        @endforeach
    </tbody>
</table>

<div class="mt-3">
    {{ $data->links('pagination::bootstrap-4') }}
</div>
