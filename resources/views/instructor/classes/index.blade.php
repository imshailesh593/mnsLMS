@extends('layouts.admin')
@push('title', get_phrase('Classes'))
@push('meta')@endpush
@push('css')@endpush
@section('content')
    <!-- Mani section header and breadcrumb -->
    <div class="ol-card radius-8px print-d-none">
        <div class="ol-card-body my-3 py-4 px-20px">
            <div class="d-flex align-items-center justify-content-between gap-3 flex-wrap flex-md-nowrap">
                <h4 class="title fs-16px">
                    <i class="fi-rr-settings-sliders me-2"></i>
                    <span>{{ get_phrase('Classes') }}</span>
                </h4>
                <a href="{{route('admin.batches.create')}}" class="btn ol-btn-outline-secondary d-flex align-items-center cg-10px">
                    <span class="fi-rr-plus"></span>
                    <span>Add New Class</span>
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
                                                <th scope="col">Class</th>
                                                <th scope="col">Batches</th>
                                                <th scope="col">Number of Students</th>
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

                                            <td class="print-d-none">
                                               <center> 
                                                <div class="dropdown ol-icon-dropdown ol-icon-dropdown-transparent">
                                                    <button class="btn ol-btn-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                                        <span class="fi-rr-menu-dots-vertical"></span>
                                                    </button>
                                                    <ul class="dropdown-menu" >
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
