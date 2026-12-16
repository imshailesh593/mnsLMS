<table class="table table-borderedpk table-stripedpk">
    <thead>
        <tr>
            <th>S.No</th>
            <th>Title</th>
            <!--<th>Schedule Type</th>-->
            <th>Days / Date</th>
            <th>Schedule Type</th>
            <th>Start Time</th>
            <th>End Time</th>
            <th>Action</th>
        </tr>
    </thead>
    <tbody>
        @php $i = 1; @endphp
        @foreach($schedules as $s)
        <tr>
            <td>{{ $i++ }}</td>
            <td>{{ $s->title }}</td>
            <td style="display:none">{{ ucfirst($s->schedule_type) }}</td>
            <td>
                @if($s->schedule_type == 'date_wise')
                    {{ $s->meeting_date }}
                @else
                    {{ $s->day }}
                @endif
            </td>
            <td>
                
                
                @if($s->schedule_type == 'date_wise')
                    Date Wise
                @endif
                
                @if($s->schedule_type == 'day_wise')
                    Day Wise
                @endif
                
                @if($s->schedule_type == 'weekly')
                    Weekly
                @endif
                
                </td>
            <td>
                {{ \Carbon\Carbon::parse($s->meeting_time)->format('h:i A') }}
            </td>
            <td>
                {{ \Carbon\Carbon::parse($s->meeting_time_end)->format('h:i A') }}
            </td>
            
            
            
            <td class="print-d-none">
                <center>
                    <div class="dropdown ol-icon-dropdown ol-icon-dropdown-transparent">
                        <button class="btn ol-btn-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="true">
                            <span class="fi-rr-menu-dots-vertical"></span>
                        </button>
                        <ul class="dropdown-menu" data-popper-placement="bottom-end" style="position: absolute; inset: 0px 0px auto auto; margin: 0px; transform: translate(-31.1111px, 25.5556px);">
                            <li><a class="dropdown-item" href="/instructor/teacher-schedule/edit-record/{{$s->id}}">Edit</a></li>
                            <li><a class="dropdown-item" href="javascript:void(0)" onclick="confirmModal('/instructor/teacher-schedule/delete-record/{{$s->id}}')">Delete</a></li>
                        </ul>
                    </div>
                </center>
            </td>
            
            
            
        </tr>
        @endforeach
    </tbody>
</table>

<div class="mt-3">
    {{ $schedules->links('pagination::bootstrap-4') }}
</div>
