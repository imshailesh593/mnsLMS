@extends('layouts.instructor')
@push('title', get_phrase('Appointment'))
@push('meta')@endpush
@push('css')@endpush
@section('content')
    <!-- Mani section header and breadcrumb -->
    <div class="ol-card radius-8px print-d-none">
        <div class="ol-card-body my-3 py-4 px-20px">
            <div class="d-flex align-items-center justify-content-between gap-3 flex-wrap flex-md-nowrap">
                <h4 class="title fs-16px">
                    <i class="fi-rr-settings-sliders me-2"></i>
                    <span>{{ get_phrase('Appointment') }}</span>
                </h4>

                @if(auth()->user()->role != 'instructor')
                <a href="{{route('instructor.appointments.create')}}" class="btn ol-btn-outline-secondary d-flex align-items-center cg-10px">
                    <span class="fi-rr-plus"></span>
                    <span>Add New Appointment</span>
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
                                                <th scope="col">Teachers Name</th>
                                                <th scope="col">Meeting Date</th>
                                                <th scope="col">Meeting Start Time</th>
                                                <th scope="col">Meeting End Time</th>
                                                <th scope="col">User's Name</th>
                                                <th scope="col">Reason For Meeting</th>
                                                <th scope="col">Status</th>
                                                <th scope="col" class="print-d-none">Options</th>
                                            </tr>
                                        </thead>

<?php 

   $uname = '';

   $data = DB::table('appointments')->where('teachers', auth()->user()->id)->paginate(10);
   foreach($data as $key => $d){
    $reason = $d->reason;
    $status = $d->status;

    if($status == 1){
       $status = 'open';
       $colors = 'primary';
    }
    if($status == 2){      
        $status = 'close';
        $colors = 'dark';
    }
    if($status == 3){
        $status = 'approved';
        $colors = 'success';
    }
    if($status == 4){
        $status = 'reject';
        $colors = 'danger';
    }

    $data2 = DB::table('users')->where('id', $d->teachers)->get();
     foreach($data2 as $key2 => $d2){
         $Tname = $d2->name;
     }

     $data3 = DB::table('users')->where('id', $d->user_id)->get();
     foreach($data3 as $key3 => $d3){
         $uname = $d3->name;
     }
?>
                                        <tbody>
                                            <td>{{$key+1}}</td>
                                            <td>{{$Tname}}</td>
                                            <td>{{$d->booking_date}}</td>
                                            <td>{{$d->booking_time}}</td>
                                            <td>{{$d->booking_time_end}}</td>
                                            
                                            <td>{{$uname}}</td>


                                          <td>
                                              {{$reason}}  
                                          </td>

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
                                                          <a class="dropdown-item" href="{{ route('instructor.appointments_edit.edit', $d->id) }}">{{ get_phrase('View / Edit') }}</a>
                                                        </li>
                                                      
                                                      <?php 
                                                       
                                                       $startMetting = DB::table('appointments')->where('id', $d->id)->where('status', 3)->count();

                                                       if($startMetting == 1){

                                                      ?>

                                                        <li>
                                                          <a class="dropdown-item" href="{{ route('instructor.start_meeting', $d->id) }}">{{ get_phrase('Start Meeting') }}</a>
                                                        </li>

                                                      <?php } ?>




                                                      <?php 
                                                       
                                                       $startMetting = DB::table('appointments')->where('id', $d->id)->where('status', '!=', 3)->where('status', '!=', 2)->count();

                                                       if($startMetting == 1){

                                                      ?>


                                                        <li>
                                                          <a class="dropdown-item" href="{{ route('instructor.appointments_approved.approved', $d->id) }}">{{ get_phrase('Approved') }}</a>
                                                        </li>

                                                        <?php } ?>



                                                      <?php 
                                                       
                                                       $startMetting = DB::table('appointments')->where('id', $d->id)->where('status', '!=', 3)->where('status', '!=', 2)->count();

                                                       if($startMetting == 1){

                                                      ?>


                                                        <li>
                                                          <a class="dropdown-item" href="{{ route('instructor.appointments_reject.reject', $d->id) }}">{{ get_phrase('Reject') }}</a>
                                                        </li>

                                                        <?php } ?>
                                                        

                                                        <li>
                                                            <a class="dropdown-item"
                                                                onclick="confirmModal('{{ route('instructor.appointments.delete', $d->id) }}')"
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
