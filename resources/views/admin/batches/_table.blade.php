<table class="table eTable eTable-2 print-table">
    <thead>
        <tr>
            <th>S.No</th>
            <th>Batches</th>
            <th>Total Students</th>
            <th>Course</th>
            <th>Level</th>
            <th>Language</th>
            <th>Start</th>
            <th>Start Time</th>
            <th>Duration</th>
            <th>Days</th>
            <th class="print-d-none">Options</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($data as $key => $d)
        <tr>
            <td>{{ $key + 1 }}</td>
            <td>{{ $d->batch }}</td>
            <td>{{ $d->number_od_students }}</td>
            <td>{{ optional(DB::table('courses')->where('id', $d->course_id)->first())->title }}</td>
            <td>{{ ucfirst($d->level) }}</td>
            <td>{{ ucfirst($d->language) }}</td>
            <td>{{ date('d F, Y', strtotime($d->start)) }}</td>
            <td>{{ date('h:i A', strtotime($d->starttime)) }}</td>
            <td>{{ $d->duration }} Minutes</td>
            <td>
                
                 <?php 
                                if ($d->batch_days) {
        $days = json_decode($d->batch_days, true);
        echo implode(', ', array_map('ucfirst', $days));
    } else {
        echo '--';
    }
                            ?>
                
                
            </td>
            <td class="print-d-none">
                <center>
                    <div class="dropdown ol-icon-dropdown ol-icon-dropdown-transparent">
                        <button class="btn ol-btn-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                            <span class="fi-rr-menu-dots-vertical"></span>
                        </button>
                        <ul class="dropdown-menu">
                            <li>
                                <a class="dropdown-item" href="{{ route('admin.batches.edit', $d->id) }}">{{ get_phrase('Edit') }}</a>
                            </li>
                            <li>
                                <a class="dropdown-item"
                                   onclick="confirmModal('{{ route('admin.batches.delete', $d->id) }}')"
                                   href="javascript:void(0)">{{ get_phrase('Delete') }}</a>
                            </li>
                        </ul>
                    </div>
                </center>
            </td>
        </tr>
        @endforeach
    </tbody>
</table>

{{ $data->links('pagination::bootstrap-4') }}
