@extends('layouts.default')

@if(auth()->user()->role == 'parent')
@push('title', get_phrase('Child courses'))
@endif

@if(auth()->user()->role == 'student')
@push('title', get_phrase('My courses'))
@endif

@push('meta')@endpush
@push('css')@endpush
@section('content')
 
 

    <section class="my-course-content">
        <div class="profile-banner-area"></div>
        <div class="container profile-banner-area-container">
            <div class="row">
                @include('frontend.default.student.left_sidebar')

                <div class="col-lg-9 px-4">

                    @if(auth()->user()->role == 'parent')
                    <h4 class="g-title">{{ get_phrase('Child Courses') }}</h4>
                    @endif

                    @if(auth()->user()->role == 'student')
                    <h4 class="g-title">{{ get_phrase('My Courses') }}</h4>
                    @endif



    <!-- Mani section header and breadcrumb -->
    <div class="ol-card radius-8px print-d-none">
        <div class="ol-card-body my-3 py-4 px-20px">
            <div class="d-flex align-items-center justify-content-between gap-3 flex-wrap flex-md-nowrap">
                <h4 class="title fs-16px">
                    <i class="fi-rr-settings-sliders me-2"></i>
                    <span>{{ get_phrase('Appointment') }}</span>
                </h4>

                @if(auth()->user()->role != 'instructor')

                @if(auth()->user()->role == 'parent')
                <a href="{{route('parent.appointments.create')}}" class="btn ol-btn-outline-secondary d-flex align-items-center cg-10px">
                    <span class="fi-rr-plus"></span>
                    <span>Add New Appointment</span>
                </a>
                @endif

                @if(auth()->user()->role == 'student')
                <a href="{{route('student.appointments.create')}}" class="btn ol-btn-outline-secondary d-flex align-items-center cg-10px">
                    <span class="fi-rr-plus"></span>
                    <span>Add New Appointment</span>
                </a>
                @endif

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
                                                <th scope="col">Date</th>
                                                <th scope="col">Start Time</th>
                                                <!--<th scope="col">End Time</th>-->
                                                <th scope="col">Status</th>
                                                <th scope="col" class="print-d-none">Options</th>
                                            </tr>
                                        </thead>

<?php 

   $uname = '';

   $data = DB::table('appointments')->where('user_id', auth()->user()->id)->paginate(10);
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
                                            <!--<td>{{$d->booking_time_end}}</td>-->
                                       
                                          <td>

                                              <span class="badge bg-{{$colors}}" style="background: {{$colors}}; color:white">{{$status}}</span>
                                              
                                          </td>

                                          <td>

                                               @if(auth()->user()->role == 'student')
                                               <a href="{{ route('student.appointments_edit.edit', $d->id) }}">Edit</a> &nbsp; 

                                               <a href="{{ route('student.appointments.delete', $d->id) }}">Delete</a> 
                                               @endif



                                               @if(auth()->user()->role == 'parent')
                                               <a href="{{ route('parent.appointments_edit.edit', $d->id) }}">Edit</a> &nbsp; 

                                               <a href="{{ route('parent.appointments.delete', $d->id) }}">Delete</a> 
                                               @endif

                                          </td>


                                            <td class="print-d-none" style="display:none;">
                                               <center> 
                                                <div class="dropdown ol-icon-dropdown ol-icon-dropdown-transparent">
                                                    <button class="btn ol-btn-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                                        <span class="fi-rr-menu-dots-vertical"></span>
                                                    </button>
                                                    <ul class="dropdown-menu" >
                                                        <li>
                                                          <a class="dropdown-item" href="{{ route('parent.appointments_edit.edit', $d->id) }}">{{ get_phrase('Edit') }}</a>
                                                        </li>
                                                        <li>
                                                            <a class="dropdown-item"
                                                                onclick="confirmModal('{{ route('admin.appointments.delete', $d->id) }}')"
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
@push('js')

@endpush