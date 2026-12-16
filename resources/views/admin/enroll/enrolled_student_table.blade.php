<table class="table table-bordered table-hover align-middle">
    <thead>
        <tr>
            <th>#</th>
            <th>Student Info</th>
            <th>Course</th>
            <th>Level</th>
            <th>Language</th>
            <th>Batch</th>
            <th>Enrollment Date</th>
        </tr>
    </thead>
    <tbody>
        @forelse($enroll_history as $row)
            @php
                $user = get_user_info($row->user_id);
                $course = DB::table('courses')->where('id', $row->course_id)->first();
                $batch_name = DB::table('batches')->where('id', $row->batch_id)->value('batch') ?? '-';
            @endphp
            <tr>
                <td>{{ $loop->iteration }}</td>
                <td>
                    <strong>{{ $user->name ?? 'Unknown' }}</strong><br>
                    <small>{{ $user->email ?? '-' }}</small>
                </td>
                <td>{{ $course->title ?? 'N/A' }}</td>
                <td>{{ ucfirst($row->level ?? 'N/A') }}</td>
                <td>{{ ucfirst($row->language ?? 'N/A') }}</td>
                <td>{{ $batch_name }}</td>
                <td>{{ \Carbon\Carbon::parse($row->created_at)->format('d M Y') }}</td>
            </tr>
        @empty
            <tr><td colspan="7" class="text-center">No students found.</td></tr>
        @endforelse
    </tbody>
</table>

<div class="mt-3">
    {{ $enroll_history->links() }}
</div>
