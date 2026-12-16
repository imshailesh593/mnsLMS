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
                                  $studentCount = DB::table('courses')->where('status', 'active')->orderby('id', 'desc')->get();
                                  foreach($studentCount as $studentArr){
                                  ?>            
                                  <option value="{{$studentArr->id}}">{{$studentArr->title}}</option>                                  
                                  <?php } ?>
                    </select>
                </div>
            </div>
            
            
             
                                    <div class="form-group mb-3">
                                        <label for="level" class="form-label ol-form-label">{{ get_phrase('Course level') }}<span class="text-danger ms-1">*</span></label>
                                        <select class="ol-select2" name="level" id="level" required>
                                            <option value="{{$d->level}}">{{ ucfirst($d->level) }}</option>
                                            <option value="beginner">{{ get_phrase('Beginner') }}</option>
                                            <option value="intermediate">{{ get_phrase('Intermediate') }}</option>
                                            <option value="advanced">{{ get_phrase('Advanced') }}</option>
                                        </select>
                                    </div>
                                    
                                    
                     <div class="form-group mb-3">
                                        <label for="language" class="form-label ol-form-label">{{ get_phrase('Made in') }}
                                            <span class="text-danger ms-1">*</span></label>
                                        <select class="ol-select2" name="language" id="language" required>
                                            <option value="{{$d->language}}">{{ ucfirst($d->language) }}</option>
                                            @foreach (App\Models\Language::get() as $language)
                                                <option value="{{ strtolower($language->name) }}" class="text-capitalize">{{ ucfirst($language->name) }}</option>
                                            @endforeach
                                        </select>
                                    </div>                        
                                    
            
            
      
               
                             <br/><hr/>
              <div class="form-group my-3">
                     <label class="form-label">
                         Start Date
                     </label>
                     <input type="date" name="start" class="form-control" placeholder="50" value="{{$d->start}}" required />
              </div>
              
              <div class="form-group my-3">
                     <label class="form-label">
                         Start Time
                     </label>
                     <input type="time" name="start_time" class="form-control" placeholder="50" value="{{$d->starttime}}" required />
              </div>
              
              
              
        
        <?php 
        
        $selectedDays = [];

if (!empty($d->batch_days)) {
    $selectedDays = json_decode($d->batch_days, true);
}

        
        ?>




<hr/>

<div class="form-group my-3">
    <label class="form-label">
        Batch Days
        <span class="text-danger">*</span>
    </label>

    <div class="d-flex flex-wrap gap-3 mt-2">
        @php
            $days = [
                'monday'    => 'Monday',
                'tuesday'   => 'Tuesday',
                'wednesday' => 'Wednesday',
                'thursday'  => 'Thursday',
                'friday'    => 'Friday',
                'saturday'  => 'Saturday',
                'sunday'    => 'Sunday',
            ];
        @endphp

        @foreach($days as $key => $day)
            <div class="form-check">
                <input 
                    class="form-check-input"
                    type="checkbox"
                    name="batch_days[]"
                    value="{{ $key }}"
                    id="day_{{ $key }}"
                    {{ in_array($key, $selectedDays) ? 'checked' : '' }}
                >
                <label class="form-check-label" for="day_{{ $key }}">
                    {{ $day }}
                </label>
            </div>
        @endforeach
    </div>
</div>


              
     
 <div class="form-group my-3">
 <label class="form-label">
     Duration (in minutes)
 </label>
 <input type="text" name="duration" class="form-control" value="{{$d->duration}}" required />
 </div>  
 
 
  <div class="form-group my-3">
 <label class="form-label">
     Duration of batch (in days)
 </label>
 <input type="text" name="duration_of_batch" class="form-control" value="{{$d->duration_of_batch}}" required />
 </div>  
 
              
             
                 
              <!-- <br/><hr/>     -->
              <!-- <div class="form-group my-3">-->
              <!--       <label class="form-label">-->
              <!--           End Date-->
              <!--       </label>-->
              <!--       <input type="date" name="end" class="form-control" placeholder="50" value="{{$d->end}}" required />-->
              <!-- </div>-->
               
               
              <!-- <div class="form-group my-3">-->
              <!--       <label class="form-label">-->
              <!--           End Time-->
              <!--       </label>-->
              <!--       <input type="time" name="end_time" class="form-control" placeholder="50" value="{{$d->endtime}}" required />-->
              <!--</div><br/>-->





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
