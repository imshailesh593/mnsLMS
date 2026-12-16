@extends('layouts.' . get_frontend_settings('theme'))
@push('title', get_phrase('Sign Up'))
@push('meta')@endpush
@push('css')
    <style>
        .form-icons .right {
            right: 20px;
            cursor: pointer !important;
        }
    </style>
@endpush

<link rel="stylesheet" type="text/css" href="http://localhost/shalesh/lms/public/assets/global/select2/select2.min.css" rel="stylesheet" type="text/css" />

<script src="http://localhost/shalesh/lms/public/assets/global/select2/select2.min.js"></script>

@section('content')
    <section class="login-area">
        <div class="container">
            <div class="row">
                <div class="col-lg-7 col-md-6">
                    <div class="login-img">
                        <img src="{{ asset('assets/frontend/' . get_frontend_settings('theme') . '/image/signup.gif') }}" alt="register-banner">
                    </div>
                </div>
                <div class="col-lg-5 col-md-6">

@if (session('msg2'))
<div class="alert alert-danger"> 
{{ session('msg2') }}
</div>
@endif
                    <form action="{{ route('register') }}" class="global-form login-form mt-25" id="login-form" method="post">@csrf
                        <h4 class="g-title">{{ get_phrase('Sign Up') }}</h4>
                        <p class="description">{{ get_phrase('See your growth and get consulting support! ') }}</p>



                        <div class="form-group mb-5">
                            <label for="" class="form-label">{{ get_phrase('Role') }}</label>
                            <select class="form-control" name="role" id="select_role" required>
                                <option value="student">Student</option>
                                <option value="instructor">Teacher</option>
                                <option value="parent">Parent</option>
                            </select>


                            @error('role')
                                <small class="text-danger">{{ $message }}</small>
                            @enderror
                        </div>

<script>

$(document).ready(function(){

  let select_role = $('#select_role').val();
  if(select_role == 'student'){
     $('#batch').show();
  }
  else{
     $('#batch').hide();
  }


  if(select_role == 'parent'){
     $('#student_id').show();
  }
  else{
     $('#student_id').hide();
  }


  $('#select_role').change(function(){

      let select_role = $(this).val();
      if(select_role == 'student'){
         $('#batch').show();
      }
      else{
         $('#batch').hide();
      }

     if(select_role == 'parent'){
       $('#student_id').show();
     }
     else{
       $('#student_id').hide();
     }

  });

});

</script> 


<style>

.dropdown-container {
position: relative;
width: 300px;
}
.dropdown {
width: 100%;
padding: 10px;
border: 1px solid #ccc;
background: white;
cursor: pointer;
border-radius: 5px;
display: flex;
justify-content: space-between;
align-items: center;
}
.dropdown-content {
display: none;
position: absolute;
width: 100%;
background: white;
border: 1px solid #ccc;
box-shadow: 0px 0px 10px rgba(0, 0, 0, 0.1);
border-radius: 5px;
z-index: 1000;
max-height: 200px;
overflow-y: auto;
}
.dropdown-content label {
display: block;
padding: 8px;
cursor: pointer;
}
.dropdown-content label:hover {
background: #f1f1f1;
}
.selected-items {
font-size: 14px;
color: #555;
overflow: hidden;
white-space: nowrap;
text-overflow: ellipsis;
max-width: 250px;
}

</style>

<input type="hidden" name="childs" id="childs">
<div class="dropdown-container" id="student_id" style="width:100%">
<div class="dropdown" id="multiSelectDropdown">
<span class="selected-items">Select Child</span>
▼
</div>
<div class="dropdown-content" id="dropdownOptions">

<?php 

    $studentCount = DB::table('users')
    ->where('role', 'student')->orderby('id', 'desc')->get();
    foreach($studentCount as $studentArr){ ?>
        <label><input type="checkbox" value="{{$studentArr->id}}" values="{{$studentArr->name}}"> {{$studentArr->name}}</label>
   <?php } ?>    


</div>
</div><br/>


                        <div class="form-group mb-5" id="batch" style="display:none;">
                            <label for="" class="form-label ol-form-label col-form-label">{{ get_phrase('Batch') }}</label>
                            <select class="form-control ol-form-control ol-select2" name="batch">
                                <option value="">-- Select Batch --</option>
                                <?php 

                                  $studentCount = DB::table('batches')->orderby('id', 'desc')->get();
                                  foreach($studentCount as $studentArr){

                                  ?>
                                <option value="{{$studentArr->batch}}">{{$studentArr->batch}}</option>

                                <?php } ?>

                            </select>


                            @error('batch')
                                <small class="text-danger">{{ $message }}</small>
                            @enderror
                        </div>



<script>
$(document).ready(function(){
// Toggle dropdown visibility
$("#multiSelectDropdown").click(function(){
$("#dropdownOptions").toggle();
});

// Handle checkbox selection
$("#dropdownOptions input[type='checkbox']").change(function(){
let selected = [];
let selectedVal = [];
$("#dropdownOptions input[type='checkbox']:checked").each(function(){
selected.push($(this).attr('values'));
selectedVal.push($(this).attr('value'));
});

if(selected.length > 0) {
$(".selected-items").text(selected.join(", "));
$('#childs').val(selected.join(", "));
$('#childs').val(selectedVal.join(", "));
} else {
$(".selected-items").text("Select Options");
$('#childs').val();
}
});

// Close dropdown if clicked outside
$(document).click(function(e){
if (!$(e.target).closest(".dropdown-container").length) {
$("#dropdownOptions").hide();
}
});
});
</script>




                        <div class="form-group mb-5" id="student_idpk" style="display:none;">
                            <label for="" class="form-label ol-form-label col-form-label">{{ get_phrase('Select Child') }}</label>
                            
                            <select class="form-control ol-form-control ol-select2" name="student_id">
                                <option value="">-- Select Students --</option>
                                <?php 

                                  $studentCount = DB::table('users')
                                  ->where('role', 'student')->orderby('id', 'desc')->get();
                                  foreach($studentCount as $studentArr){

                                  ?>
                                <option value="{{$studentArr->id}}">{{$studentArr->name}}</option>

                                <?php } ?>

                            </select>


                            @error('batch')
                                <small class="text-danger">{{ $message }}</small>
                            @enderror
                        </div>
                       

                        <div class="form-group mb-5">
                            <label for="" class="form-label">{{ get_phrase('Name') }}</label>
                            <input type="text" name="name" class="form-control" placeholder="Your Name">

                            @error('name')
                                <small class="text-danger">{{ $message }}</small>
                            @enderror
                        </div>


                        <div class="form-group mb-5">
                            <label for="" class="form-label">{{ get_phrase('Email') }}</label>
                            <input type="email" name="email" class="form-control" placeholder="Your Email">

                            @error('email')
                                <small class="text-danger">{{ $message }}</small>
                            @enderror
                        </div>
                        <div class="form-group mb-5">
                            <label for="" class="form-label">{{ get_phrase('Password') }}</label>
                            <input type="password" name="password" class="form-control" placeholder="*********">

                            @error('password')
                                <small class="text-danger">{{ $message }}</small>
                            @enderror
                        </div>

                        @if(get_frontend_settings('recaptcha_status'))
                            <button class="eBtn gradient w-100 g-recaptcha" data-sitekey="{{ get_frontend_settings('recaptcha_sitekey') }}" data-callback='onLoginSubmit' data-action='submit'>{{ get_phrase('Sign Up') }}</button>
                        @else
                            <button type="submit" class="eBtn gradient w-100">{{ get_phrase('Sign Up') }}</button>
                        @endif

                        <p class="mt-20">{{ get_phrase('Already have account.') }} <a href="{{ route('login') }}">{{ get_phrase('Sign in') }}</a></p>
                    </form>
                </div>
            </div>
        </div>
    </section>
@endsection
@push('js')
    <script>
        "use strict";

        $(document).ready(function() {
            $('#showpassword').on('click', function(e) {
                e.preventDefault();
                const type = $('#password').attr('type');

                if (type == 'password') {
                    $('#password').attr('type', 'text');
                } else {
                    $('#password').attr('type', 'password');
                }
            });
        });

        $(document).ready(function() {
            $('#showcpassword').on('click', function(e) {
                e.preventDefault();
                const type = $('#cpassword').attr('type');

                if (type == 'password') {
                    $('#cpassword').attr('type', 'text');
                } else {
                    $('#cpassword').attr('type', 'password');
                }
            });
        });

        function onLoginSubmit(token) {
            document.getElementById("login-form").submit();
        }

    </script>
@endpush
