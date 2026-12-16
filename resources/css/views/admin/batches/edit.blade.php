@extends('layouts.instructor')
@push('title', get_phrase('Edit Batches'))
@push('meta')@endpush
@push('css')@endpush
@section('content')
    <!-- Mani section header and breadcrumb -->
    <div class="ol-card radius-8px print-d-none">
        <div class="ol-card-body my-3 py-4 px-20px">
            <div class="d-flex align-items-center justify-content-between gap-3 flex-wrap flex-md-nowrap">
                <h4 class="title fs-16px">
                    <i class="fi-rr-settings-sliders me-2"></i>
                    <span>{{ get_phrase('Edit Batches') }}</span>
                </h4>
                <a href="{{route('instructor.batches')}}" class="btn ol-btn-outline-secondary d-flex align-items-center cg-10px">
                    <!-- <span class="fi-rr-plus"></span> -->
                    <span>All Batches</span>
                </a>

            </div>
        </div>
    </div>

                    

    <div class="row">
            <div class="col-md-6">
                
@if (session('msg'))
  <div class="alert alert-success">
      {{ session('msg') }}
  </div>
@endif

<?php 

   $data = DB::table('batches')->where('id', $id)->paginate(10);
   foreach($data as $key => $d){
      $title = $d->batch;
      $no_of_students = $d->number_od_students;
      
      $no_of_students = $d->number_od_students;
      $no_of_students = $d->number_od_students;
      $no_of_students = $d->number_od_students;
   }
?>



 <?php 
                                            
                                            $studentCount = DB::table('courses')->where('id', $d->course_id)->get();
                                             foreach($studentCount as $studentArr){
                                              } ?>
                                            
            <div class="card p-3 batches_form">
               <form method="post" action="{{route('instructor.batches.update')}}">
                 <input type="hidden" name="id" value="{{$id}}">
                 @csrf

                 <div class="form-group">
                     <label class="form-label">
                         Title
                     </label>
                     <input type="text" name="title" class="form-control" placeholder="title" value="{{$title}}" />
                 </div>

                 <div class="form-group my-3">
                     <label class="form-label">
                         Number of Students
                     </label>
                     <input type="number" name="no_of_students" class="form-control" placeholder="50" value="{{$no_of_students}}" />
                 </div>
                 
                 
                  <div class="form-group my-3"> 
                
                 <label for="" class="form-label ol-form-label col-form-label">{{ get_phrase('Select Course') }}<span class="text-danger ms-1">*</span></label>
                 <div class="col-sm-10">
                     <select class="form-control ol-form-control ol-select2" name="course_id" id="course_id" required style="width:100%">
                         <option value="{{$d->course_id}}">{{$studentArr->title}}</option>
            
                           <?php 
                                  $studentCount = DB::table('courses')->orderby('id', 'desc')->get();
                                  foreach($studentCount as $studentArr){
                                  ?>            
                                  <option value="{{$studentArr->id}}">{{$studentArr->title}}</option>                                  
                                  <?php } ?>
                    </select>
                </div>
            </div>
            
            
              <div class="form-group my-3">
                     <label class="form-label">
                         Start
                     </label>
                     <input type="date" name="start" class="form-control" placeholder="50" value="{{$d->start}}" />
              </div>
                 
                 
               <div class="form-group my-3">
                     <label class="form-label">
                         End
                     </label>
                     <input type="date" name="end" class="form-control" placeholder="50" value="{{$d->end}}"  />
               </div>




                 <div class="form-group my-3">
                     <button class="btn btn-primary" type="submit">Save</button>
                 </div>


               </form>
            </div>
            </div>
    </div>


<style>

.batches_form{
    widths:50%;
}

</style>


@endsection
@push('js')@endpush
