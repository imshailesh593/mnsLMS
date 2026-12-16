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
                <a href="{{route('instructor.batches.create')}}" class="btn ol-btn-outline-secondary d-flex align-items-center cg-10px">
                    <span class="fi-rr-plus"></span>
                    <span>Add New Batches</span>
                </a>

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
                                                <th scope="col">Batches</th>
                                                <th scope="col">Total Students</th>
                                                <th scope="col">Course</th>
                                                <th scope="col">Start</th>
                                                <th scope="col">End</th>
                                                <th scope="col" class="print-d-none">Options</th>
                                            </tr>
                                        </thead>

<?php 

   $data = DB::table('batches')->paginate(10);
   foreach($data as $key => $d){
?>
                                        <tbody>
                                            <td>{{$key+1}}</td>
                                            <td>{{$d->batch}}</td>
                                            <td>{{$d->number_od_students}}</td>
                                            
                                            <?php 
                                            
                                            $studentCount = DB::table('courses')->where('id', $d->course_id)->get();
                                             foreach($studentCount as $studentArr){
                                             ?> 
                                  
                                            <td>{{$studentArr->title}}</td>
                                            
                                            <?php } ?>
                                            
                                            <td>{{ date('d F, Y', strtotime($d->start)) }}</td>
                                            <td>{{ date('d F, Y', strtotime($d->end)) }}</td>

                                            <td class="print-d-none">
                                               <center> 
                                                <div class="dropdown ol-icon-dropdown ol-icon-dropdown-transparent">
                                                    <button class="btn ol-btn-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                                        <span class="fi-rr-menu-dots-vertical"></span>
                                                    </button>
                                                    <ul class="dropdown-menu" >
                                                        <li>
                                                          <a class="dropdown-item" href="{{ route('instructor.batches.edit', $d->id) }}">{{ get_phrase('Edit') }}</a>
                                                        </li>
                                                        <li>
                                                            <a class="dropdown-item"
                                                                onclick="confirmModal('{{ route('instructor.batches.delete', $d->id) }}')"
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
