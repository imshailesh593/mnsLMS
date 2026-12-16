<div class="table-responsive">
    <table class="table eTable eTable-2 align-middle">
        <thead>
            <tr>
                <th>#</th>
                <th>{{ get_phrase('Name') }}</th>
                <th>{{ get_phrase('Course') }}</th>
                <th>{{ get_phrase('Level') }}</th>
                <th>{{ get_phrase('Language') }}</th>
                <th>{{ get_phrase('Batch') }}</th>
                <th>{{ get_phrase('Enrolled Date') }}</th>
                <th>{{ get_phrase('Option') }}</th>
            </tr>
        </thead>
        <tbody>
            
            <?php 
            
                // echo "<pre>";
                // print_r($enroll_history);
            
            ?>
            
            
            @forelse ($enroll_history as $row)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>
                        <div>
                            <div class="title">{{ get_user_info($row->user_id)->name ?? 'N/A' }}</div>
                            <div class="sub-title2">{{ get_user_info($row->user_id)->email ?? 'N/A' }}</div>
                        </div>
                    </td>
                    
                    <?php 
                    
                    $coursedetails = DB::table('courses')->where('id', $row->course_id)->get();
                    foreach($coursedetails as $coursedetail){
                        ?>
                          <td>{{ $coursedetail->title ?? 'N/A' }}</td>
                        
                        <?php
                        
                        $bat = DB::table('batches')->where('slug', $row->slug)->get();
                        $batchname = 'N/A';
                        
                        foreach($bat as $b){
                            $batchname = $b->batch;
                        }
                    }
                    
                    ?>
                    
                    
                    <td>{{ $row->level ?? 'N/A' }}</td>
                    <td>{{ $row->language ?? 'N/A' }}</td>
                    <td>{{ $batchname ?? 'N/A' }}</td>
                    <td>{{ !empty($row->entry_date) ? date('F d, Y', strtotime($row->entry_date)) : 'N/A' }}</td>
                    <td>
                        <div class="d-flex gap-2">
                            <button type="button" class="btn ol-btn-light ol-icon-btn"
                                onclick="confirmModal('{{ route('admin.enroll.history.delete', $row->id) }}')">
                                <i class="fi-rr-trash"></i>
                            </button>
                            <a href="{{ route('admin.enroll.history.edit', $row->id) }}" class="btn ol-btn-light ol-icon-btn">
                                <i class="fi-rr-pencil"></i>
                            </a>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="text-center py-4">{{ get_phrase('No data found') }}</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

{{-- Pagination --}}
@if ($enroll_history->hasPages())
    <div class="d-flex justify-content-between align-items-center flex-wrap mt-3">
        <p class="admin-tInfo mb-0">
            {{ get_phrase('Showing') . ' ' . $enroll_history->count() . ' ' . get_phrase('of') . ' ' . $enroll_history->total() . ' ' . get_phrase('data') }}
        </p>
        {!! $enroll_history->links() !!}
    </div>
@endif
