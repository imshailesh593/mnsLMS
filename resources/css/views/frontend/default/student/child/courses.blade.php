@extends('layouts.default')
@push('title', get_phrase('Child Courses'))
@push('meta')@endpush
@push('css')@endpush
@section('content')

    <section class="course-content">
        <div class="profile-banner-area"></div>
        <div class="container profile-banner-area-container">
            <div class="row">
                @include('frontend.default.student.left_sidebar')
                
                <div class="col-lg-9">
                   <h4 class="g-title mb-5">Child Courses Information</h4>

<?php 

$details = DB::table('users')->where('id', auth()->user()->id)->get();

foreach($details as $detail){
   $child_ids = $detail->child_id;
}

$array_child = explode(",",$child_ids);

// Remove empty values (including null, false, empty strings)
$filteredArray = array_filter($array_child, function ($value) {
return !empty($value) || $value === 0; // Keep 0 as it's a valid number
});

foreach ($filteredArray as $key => $childs) {
    $Child_details = DB::table('users')->where('id', $childs)->get();

    foreach($Child_details as $Child_detail){
        $name = $Child_detail->name;
        $email = $Child_detail->email;
        $phone = $Child_detail->phone;
        $skills = $Child_detail->skills;
        $biography = $Child_detail->biography;
    


?>
                    
                    <!-- start -->

                    <div class="my-panel message-panel edit_profile" style="margin-bottom:20px">
                      
                     
                     <!-- section start -->
                    
                     <section style="margin-bottom:20px">
                      
                      <div class="row">

                      <div class="col-lg-6">
                        
                        <div class="form-group">
                            <label class="form-label">Child Name:</label>
                            <p>{{$name}}</p>
                        </div>

                      </div>

                      <div class="col-lg-6">
                        
                        <div class="form-group">
                            <label class="form-label">Child Email:</label>
                            <p>{{$email}}</p>
                        </div>

                      </div>


                      </div>

                    </section><hr/>

                    <!-- section end -->


                   <!-- section start -->

                     <section style="margin-bottom:20px">
                      
                      <div class="row">

                      <div class="col-lg-6">
                        
                        <div class="form-group">
                            <label class="form-label">Phone:</label>
                            <p>{{$phone}}</p>
                        </div>

                      </div>

                      <div class="col-lg-6">
                        
                        <div class="form-group">
                            <label class="form-label">Skills:</label>
                            <p>{{$skills}}</p>
                        </div>

                      </div>


                      </div>

                    </section><hr/>

                    <!-- section end -->


                        <!-- section start -->

                     <section style="margin-bottom:20px">
                      
                      <div class="row">

                      <div class="col-lg-12">
                        
                        
                         

                        @foreach ($my_courses as $row)
                            @php $course_progress = progress_bar($row->course_id); @endphp
                            <div class="col-lg-4 col-md-4 col-sm-6 mb-30">
                                <div class="card ol-card p-4 g-card c-card">
                                    <div class="card-head">
                                        <img src="{{ get_course_image($row->course_id) }}" alt="...">
                                    </div>
                                    <div class="card-body entry-details">
                                        <div class="info-card mb-15">
                                            <div class="creator">
                                                <img src="{{ get_image_by_id(course_by_instructor($row->course_id)->id) }}" alt="...">
                                                <h5>{{ course_by_instructor($row->course_id)->name }}</h5>
                                            </div>
                                        </div>
                                        <div class="entry-title">
                                            <h3 class="w-100 ellipsis-line-2">{{ ellipsis(get_course_info($row->course_id)->title, 160) }}</h3>
                                        </div>
                                        <div class="single-progress">
                                            <div class="d-flex justify-content-between align-items-center mb-10">
                                                <h5>{{ get_phrase('Progress') }}</h5>
                                                <p>{{ $course_progress }}%</p>
                                            </div>
                                            <div class="progress" role="progressbar" aria-label="Basic example" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100">
                                                <div class="progress-bar" style="width: {{ $course_progress }}%"></div>
                                            </div>
                                        </div>

                                        @if ($course_progress > 0)
                                            <a href="#" class="eBtn learn-btn w-100 text-center mt-20 f-500">{{ get_phrase('Continue') }}</a>
                                        @else
                                            <a href="#" class="eBtn learn-btn w-100 text-center mt-20 f-500">{{ get_phrase('Start Now') }}</a>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endforeach


                      </div>



                      </div>

                    </section>

                    <!-- section end -->


                    </div>

                    <!-- end -->


<?php } } ?>








               </div>


          </div>
        </div>

    </section>
@endsection
@push('js')

@endpush
