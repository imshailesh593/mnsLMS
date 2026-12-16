@extends('layouts.default')

@if(auth()->user()->role == 'parent')
@push('title', get_phrase('Child courses'))
@endif

@if(auth()->user()->role == 'student')
@push('title', get_phrase('Add Child'))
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

   




                    <div class="row" style="background:white">
                        
                        
                        <div class="container mt-5" style="max-width: 500px;">
    <h3 class="text-center mb-4">Student Registration</h3>

    @if (session('success'))
        <div class="alert alert-success text-center">
            {{ session('success') }}
        </div>
    @endif

    <form action="{{ route('register.student.submit') }}" method="POST">
        @csrf

        <div class="mb-3">
            <label for="name" class="form-label">Full Name</label>
            <input type="text" name="name" value="{{ old('name') }}" class="form-control" required>
            @error('name') <small class="text-danger">{{ $message }}</small> @enderror
        </div>

        <div class="mb-3">
            <label for="email" class="form-label">Email Address</label>
            <input type="email" name="email" value="{{ old('email') }}" class="form-control" required>
            @error('email') <small class="text-danger">{{ $message }}</small> @enderror
        </div>
        
        <div class="mb-3">
            <label for="name" class="form-label">Phone Number</label>
            <input type="number" name="phone" value="{{ old('phone') }}" class="form-control">
            @error('phone') <small class="text-danger">{{ $message }}</small> @enderror
        </div>

        <!--<div class="mb-3">-->
        <!--    <label for="email" class="form-label">Skills</label>-->
        <!--    <input type="text" name="skills" value="{{ old('skills') }}" class="form-control">-->
        <!--    @error('skills') <small class="text-danger">{{ $message }}</small> @enderror-->
        <!--</div>-->


        

        <div class="mb-3">
            <label for="password" class="form-label">Password</label>
            <input type="password" name="password" class="form-control" required>
            @error('password') <small class="text-danger">{{ $message }}</small> @enderror
        </div>

        <div class="mb-3">
            <label for="password_confirmation" class="form-label">Confirm Password</label>
            <input type="password" name="password_confirmation" class="form-control" required>
        </div>
        
        
        <!--<div class="mb-3">-->
        <!--    <label for="password" class="form-label">Biography</label>-->
        <!--    <textarea name="biography" class="form-control"></textarea>-->
        <!--    @error('biography') <small class="text-danger">{{ $message }}</small> @enderror-->
        <!--</div>-->
          <?php 
                                  $coursedetails = DB::table('payment_histories')
                                  ->where('user_id', auth()->user()->id)
                                  ->orderby('id', 'desc')
                                  ->limit(1)
                                  ->get();

                                  $cid = 0;
                                  $used_course = 0;
                                  $no_of_kids = 0;
                                  $total_attempt = 0;
                                  $dissabled = 'disabled';
                                  
                                  foreach($coursedetails as $coursedetailsAr){
                                      $cid = $coursedetailsAr->course_id;
                                      $used_course = $coursedetailsAr->used_course;
                                      $no_of_kids = $coursedetailsAr->no_of_kids;
                                      $total_attempt = $no_of_kids - $used_course;
                                  }
                                  
                                  ?>
        
                <br/>
                <div class="form-group mb-3">
                                        <label for="level" class="form-label ol-form-label">{{ get_phrase('Select Course') }}<span class="text-danger ms-1">*</span></label>
                        <select class="ol-select2" name="course_id" id="level" required>
                                                <option value="">-- Select Course --</option>
            
                         <?php
                                  
                                  if($total_attempt > 0){
                                      $dissabled = '';
                                      $studentCount = DB::table('courses')->where('id', $cid)->orderby('id', 'desc')->get();
                                  foreach($studentCount as $studentArr){
                                  ?>            
                                  <option value="{{$studentArr->id}}">{{$studentArr->title}}</option>                                  
                                  <?php  }
                                      
                                  }else{ ?>
                                        <option value="">Please Buy Course First</option> 
                                 <?php }
                                  
                                  
                                  ?>
                                  
                        </select>
                        
                           <?php
                                  
                                  if($total_attempt <= 0){
                                      echo "<span style='color:red; font-size:10px; font-weight:normal'>Buy new course</span>";
                                  }
                                  
                                  
                                ?>
                        
                        
                        
                        
                        @error('course_id') <small class="text-danger">{{ $message }}</small> @enderror
                </div><br/>
            
        

        <!-- Hidden role field -->
        <input type="hidden" name="role" value="student">

        <div class="d-grid">
            <button type="submit" class="eBtn gradient builder-editable" <?php echo $dissabled; ?>>Assign Course</button>
        </div>
    </form>
</div>
                        
   
                    </div>






                </div>
            </div>

     
     
        </div>
    </section>
    <!------------ My wishlist area End  ------------>


<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
    
    
jQuery(document).ready(function ($) {
    $('.ol-select2').select2({
        width: '100%',
        placeholder: 'Select Course'
    });
});

    
    
</script>



@endsection
@push('js')

@endpush
