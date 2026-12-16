@extends('layouts.instructor')
@push('title', get_phrase('Batches'))
@push('meta')@endpush
@push('css')@endpush
@section('content')
    <!-- Mani section header and breadcrumb -->
    <div class="ol-card radius-8px print-d-none">
        <div class="ol-card-body my-3 py-4 px-20px">
            <div class="d-flex align-items-center justify-content-between gap-3 flex-wrap flex-md-nowrap">
                <h4 class="title fs-16px">
                    <i class="fi-rr-settings-sliders me-2"></i>
                    <span>{{ get_phrase('Batches') }}</span>
                </h4>
 
 

            </div>
        </div>
    </div>

                    

    <div class="row">
            <div class="col-md-12">
                
                                      
@if (session('msg'))
  <div class="alert alert-success">
      {{ session('msg') }}
  </div>
@endif




<!-- Filters -->
<div class="card mb-3">
    <div class="card-body">
        <form id="filterForm" class="row g-3">
            <div class="col-md-3">
                <input type="text" id="search" name="search" class="form-control" placeholder="Search batches...">
            </div>
            <div class="col-md-3">
                <select name="course_id" id="course_id" class="form-control">
                    <option value="">All Courses</option>
                    @foreach(DB::table('courses')->get() as $course)
                        <option value="{{ $course->id }}">{{ $course->title }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <select name="level" id="level" class="form-control">
                    <option value="">All Levels</option>
                    <option value="beginner">Beginner</option>
                    <option value="intermediate">Intermediate</option>
                    <option value="advanced">Advanced</option>
                </select>
            </div>
            <div class="col-md-2">
                <select name="language" id="language" class="form-control">
                    <option value="">All Languages</option>
                    <option value="english">English</option>
                    <option value="hindi">Hindi</option>
                    <option value="other">Other</option>
                </select>
            </div>
            <div class="col-md-2">
                <button type="button" id="resetFilters" class="btn btn-secondary w-100">Reset</button>
            </div>
        </form>
    </div>
</div>





                <div class="table-responsive overflow-auto course_list overflow-auto" id="batchTable">
                        <table class="table eTable eTable-2 print-table">
                                        <thead>
                                            <tr>
                                                <th scope="col">Teacher's Name</th>
                                                <th scope="col">Batches</th>
                                                <th scope="col">Total Students</th>
                                                <th scope="col">Course</th>
                                                
                                                <th scope="col">Level</th>
                                                <th scope="col">Language</th>
                                                
                                                <th scope="col">Start Date</th>
                                                <th scope="col">Start Time</th>
                                                
                                                <th scope="col">Duration</th>
                                                <th>Duration of batch</th>
                                                <th scope="col">Days</th>
                                                <!--<th scope="col" class="print-d-none">Options</th>-->
                                            </tr>
                                        </thead>

<?php 

   $data = DB::table('batches')->paginate(10);
   
   $data = DB::table('enrollments2s')->where('user_id', auth()->user()->id)->orderby('id', 'desc')->paginate(10);
   foreach($data as $key => $d){
?>
                                        <tbody>
                                           
                                            
                                            <?php 
                                            
                                              $batchesdetails = DB::table('batches')->where('slug', $d->slug)->get();
                                              $batchh = '';
                                              $noOfStudent = '';
                                              $start = '';
                                              $end = '';
                                              $starttime = '';
                                              $endtime = '';
                                              $duration_of_batch = 'N/A';
                                              
                                              foreach($batchesdetails as $batchesdetail){
                                                  $batchh = $batchesdetail->batch;
                                                  $noOfStudent = $batchesdetail->number_od_students;
                                                  $start = $batchesdetail->start;
                                                  $end = $batchesdetail->end;
                                                  
                                                  $starttime = $batchesdetail->starttime;
                                                  $endtime = $batchesdetail->endtime;
                                                  $duration_of_batch = $d->duration_of_batch;
                                              }
                                            
                                            ?>
                                            
                                             <td style="background:#f4f4f4">{{auth()->user()->name}} ({{auth()->user()->email}})</td>
                                            
                                            <td style="background:#f4f4f4">{{$batchh}}</td>
                                            
                                            
                                            <td style="background:#f4f4f4">{{$noOfStudent}}</td>
                                            
                                            <?php 
                                            
                                            $studentCount = DB::table('courses')->where('id', $d->course_id)->get();
                                             foreach($studentCount as $studentArr){
                                             ?> 
                                  
                                            <td style="background:#f4f4f4">{{$studentArr->title}}</td>
                                            
                                            <?php } ?>
                                            
                                            
                                            <td style="background:#f4f4f4"><?php echo ucfirst($d->level); ?></td>
                                            <td style="background:#f4f4f4"><?php echo ucfirst($d->language); ?></td>
                                            
                                            <td style="background:#f4f4f4">{{ date('d F, Y', strtotime($start)) }}</td>
                                            <td style="background:#f4f4f4">{{ date('h:i A', strtotime($starttime)) }}</td>
                                            
                                            
                                            <td style="background:#f4f4f4">{{ $d->duration }} Minutes</td>
                                            <td style="background:#f4f4f4">{{$duration_of_batch}} Days</td>
                                            <td style="background:#f4f4f4">
                                                <?php 
                                if ($d->batch_days) {
        $days = json_decode($d->batch_days, true);
        echo implode(', ', array_map('ucfirst', $days));
    } else {
        echo '--';
    }
                            ?>
                                                </td>

                                            <!--<td style="background:#f4f4f4">-->
                                            <!--    <a href="{{ route('instructor.enroll_teachers.history.edit', $d->id) }}" class="btn ol-btn-light ol-icon-btn">-->
                                            <!--         <i class="fi-rr-pencil"></i>-->
                                            <!--    </a>-->
                                            <!--</td>-->
                                     

                                        </tbody>
<?php } ?>





<?php 

   $data = DB::table('batches')->paginate(10);
   
   $data = DB::table('enrollments2s')->where('user_id', '!=', auth()->user()->id)->orderby('id', 'desc')->paginate(10);
   foreach($data as $key => $d){
?>
                                        <tbody>

                                            
                                            <?php 
                                            
                                              $batchesdetails = DB::table('batches')->where('slug', $d->slug)->get();
                                              $batchh = '';
                                              $noOfStudent = '';
                                              $start = '';
                                              $end = '';
                                              $userid = $d->user_id;
                                              $starttime = '';
                                              $endtime = '';
                                              $duration_of_batch = 'N/A';
                                              
                                              foreach($batchesdetails as $batchesdetail){
                                                  $batchh = $batchesdetail->batch;
                                                  $noOfStudent = $batchesdetail->number_od_students;
                                                  $start = $batchesdetail->start;
                                                  $end = $batchesdetail->end;
                                                //   $userid = $batchesdetail->user_id;
                                                
                                                  $starttime = $batchesdetail->starttime;
                                                  $endtime = $batchesdetail->endtime;
                                                  $duration_of_batch = $d->duration_of_batch;
                                              }
                                              
                                              $ud = DB::table('users')->where('id', $userid)->get();
                                              $uname = '';
                                              $uemail = '';
                                              
                                              foreach($ud as $udd){
                                                  $uname = $udd->name;
                                                  $uemail = $udd->email;
                                              }
                                            
                                            ?>
                                            
                                            
                                            <td>{{$uname}} ({{$uemail}})</td>
                                            
                                            <td>{{$batchh}}</td>
                                            
                                            
                                            <td>{{$noOfStudent}}</td>
                                            
                                            <?php 
                                            
                                            $studentCount = DB::table('courses')->where('id', $d->course_id)->get();
                                             foreach($studentCount as $studentArr){
                                             ?> 
                                  
                                            <td>{{$studentArr->title}}</td>
                                            
                                            <?php } ?>
                                            
                                            
                                            <td><?php echo ucfirst($d->level); ?></td>
                                            <td><?php echo ucfirst($d->language); ?></td>
                                            
                                            <td>{{ date('d F, Y', strtotime($start)) }}</td>
                                            <td>{{ date('h:i A', strtotime($starttime)) }}</td>
                                            
                                            <td>{{ $d->duration }} Minutes</td>
                                            <td>{{$duration_of_batch}} Days</td>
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
                                            
                                            

                                            <td>
                                                
                                            </td>
                                     
                                     

                                        </tbody>
<?php } ?>



                                    </table>

                   {{$data->links('pagination::bootstrap-4')}}

                                </div>
                          
                                                    
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>




<style>

td, th{
    text-align:center;
}

</style>    

<script>
$(document).ready(function () {
    function loadData(page = 1) {
        let search = $('#search').val();
        let course_id = $('#course_id').val();
        let level = $('#level').val();
        let language = $('#language').val();

        $.ajax({
            url: "{{ route('admin.batches.filter') }}",
            method: "GET",
            data: {
                search: search,
                course_id: course_id,
                level: level,
                language: language,
                page: page
            },
            success: function (res) {
                $('#batchTable').html(res);
            }
        });
    }

    // Search input
    $('#search').on('keyup', function () {
        loadData();
    });

    // Dropdown filters
    $('#course_id, #level, #language').on('change', function () {
        loadData();
    });

    // Reset button
    $('#resetFilters').on('click', function () {
        $('#search').val('');
        $('#course_id').val('');
        $('#level').val('');
        $('#language').val('');
        loadData();
    });

    // Pagination links
    $(document).on('click', '.pagination a', function (e) {
        e.preventDefault();
        let page = $(this).attr('href').split('page=')[1];
        loadData(page);
    });
});
</script>


@endsection
@push('js')@endpush
