@if(count($enroll_history) > 0)
<table class="table eTable eTable-2">
    <thead>
        <tr>
            <th>#</th>
            <th>{{ get_phrase('Name') }}</th>
            <th>{{ get_phrase('Course') }}</th>
            <th>{{ get_phrase('Level') }}</th>
            <th>{{ get_phrase('Language') }}</th>
            <!--<th>{{ get_phrase('Batch') }}</th>-->
            <th>{{ get_phrase('Duration of batch') }}</th>
            <th>{{ get_phrase('Enrolled Date') }}</th>
            <th>{{ get_phrase('Option') }}</th>
        </tr>
    </thead>
    <tbody>
        @foreach($enroll_history as $key => $row)
            @php
                $batch = DB::table('batches')->where('slug', $row->slug)->first();
                $course = DB::table('courses')->where('id', $row->course_id)->where('status', 'active')->first();
                $user = get_user_info($row->user_id);
            @endphp
            <tr>
                <td>{{ ++$key }}</td>
                <td>
                    <div class="d-flex align-items-center">
                        
                        <div>
                            <strong>{{ $user->name }}</strong><br>
                            <small>{{ $user->email }}</small>
                        </div>
                    </div>
                </td>
                <td>{{ $course->title ?? 'N/A' }}</td>
                <td>{{ ucfirst($row->level ?? 'N/A') }}</td>
                <td>{{ ucfirst($row->language ?? 'N/A') }}</td>
                <td>{{ $batch->batch ?? 'N/A' }}</td>
                <td>{{ date('F d, Y', $row->entry_date) }}</td>
                <td>
                    <div class="adminTable-action">
                        <button type="button" class="btn ol-btn-light ol-icon-btn"
                            onclick="confirmModal('{{ route('admin.teachers_enroll.history.delete', $row->id) }}')">
                            <i class="fi-rr-trash"></i>
                        </button>
                        <a href="{{ route('admin.enroll_teachers.history.edit', $row->id) }}" class="btn ol-btn-light ol-icon-btn">
                            <i class="fi-rr-pencil"></i>
                        </a>
                    </div>
                </td>
            </tr>
        @endforeach
    </tbody>
</table>

<div class="mt-3">
    {!! $enroll_history->links() !!}
</div>
@else
    <div class="text-center py-4 text-muted">{{ get_phrase('No enrollments found.') }}</div>
@endif
