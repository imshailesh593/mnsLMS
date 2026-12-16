@extends('layouts.default')
@push('title', get_phrase('Child Details'))
@push('meta')@endpush
@push('css')@endpush
@section('content')

    <section class="course-content">
        <div class="profile-banner-area"></div>
        <div class="container profile-banner-area-container">
            <div class="row">
                @include('frontend.default.student.left_sidebar')
                
                <div class="col-lg-9">
                   <h4 class="g-title mb-5">Child Information</h4>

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
                        
                        <div class="form-group">
                            <label class="form-label">Biography:</label>
                            <p>{{$biography}}</p>
                        </div>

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
