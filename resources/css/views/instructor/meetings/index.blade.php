@extends('layouts.instructor')
@push('title', get_phrase('Manage Meetings'))
@push('meta')@endpush
@push('css')@endpush
@section('content')
    <!-- Mani section header and breadcrumb -->
    <div class="ol-card radius-8px print-d-none">
        <div class="ol-card-body my-3 py-4 px-20px">
            <div class="d-flex align-items-center justify-content-between gap-3 flex-wrap flex-md-nowrap">
                <h4 class="title fs-16px">
                    <i class="fi-rr-settings-sliders me-2"></i>
                    <span>{{ get_phrase('Manage Meetings') }}</span>
                </h4>

                @if(auth()->user()->role == 'instructor')
                <a href="{{route('instructor.meetings.create')}}" class="btn ol-btn-outline-secondary d-flex align-items-center cg-10px">
                    <span class="fi-rr-plus"></span>
                    <span>Add New Meeting</span>
                </a>
                @endif


                @if(auth()->user()->role == 'instructorpk')
                <a href="{{route('instructor.manage_schedule')}}" class="btn ol-btn-outline-secondary d-flex align-items-center cg-10px">
                    <span class="fi-rr-plus"></span>
                    <span>Manage Schedule</span>
                </a>
                @endif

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

                <div class="table-responsive overflow-auto course_list overflow-auto" id="course_list">
                        <table class="table eTable eTable-2 print-table">
                                        <thead>
                                            <tr>
                                                <th scope="col">S.No</th>
                                                <th scope="col">Title</th>
                                                <th scope="col">Course</th>
                                                <th scope="col">Meeting Date</th>
                                                <th scope="col">Meeting Start</th>
                                                <th scope="col">Meeting End</th>
                                                <th scope="col">Status</th>
                                                <th scope="col" class="print-d-none">Options</th>
                                            </tr>
                                        </thead>

<?php 

   $uname = '';

   $data = DB::table('meetings')->where('teachers_id', auth()->user()->id)->paginate(10);
   foreach($data as $key => $d){
    $status = $d->status;
    $colors = '';

    if($status == 1){
       $status = 'open';
       $colors = 'primary';
    }
    if($status == 0){      
        $status = 'close';
        $colors = 'dark';
    }

    $data2 = DB::table('courses')->where('id', $d->course_id)->get();
     foreach($data2 as $key2 => $d2){
         $course = $d2->title;
     }

?>
                                        <tbody>
                                            <td>{{$key+1}}</td>
                                            <td>{{$d->title}}</td>
                                            <td>{{$course}}</td>
                                            <td>{{$d->meeting_date}}</td>
                                            <td>{{$d->meeting_start}}</td>
                                            <td>{{$d->meeting_end}}</td>
                                            
                                           
                                          <td>
                                              <span class="badge bg-{{$colors}}" style="background: {{$colors}}; color:white">{{$status}}</span>
                                          </td>


                                            <td class="print-d-none">
                                               <center> 
                                                <div class="dropdown ol-icon-dropdown ol-icon-dropdown-transparent">
                                                    <button class="btn ol-btn-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                                        <span class="fi-rr-menu-dots-vertical"></span>
                                                    </button>
                                                    <ul class="dropdown-menu" >
                                                        <li>
                                                          <a class="dropdown-item" href="{{ route('instructor.meetings.edit', $d->id) }}">{{ get_phrase('View / Edit') }}</a>
                                                        </li>
                                                      
                                                      <?php 
                                                       
                                                       $startMetting = DB::table('appointments')->where('id', $d->id)->where('status', 3)->count();

                                                       if($startMetting == 1){

                                                      ?>

                                                        <li>
                                                          <a class="dropdown-item" href="{{ route('instructor.start_meeting', $d->id) }}">{{ get_phrase('Start Meeting') }}</a>
                                                        </li>

                                                      <?php } ?>

                                                        <li>
                                                            <a class="dropdown-item"
                                                                onclick="confirmModal('{{ route('instructor.meetings.delete', $d->id) }}')"
                                                                href="javascript:void(0)">{{ get_phrase('Delete') }}</a>
                                                        </li>
                                                    </ul>
                                                </div>
                                            </center>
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




@endsection
@push('js')@endpush
