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
                    <div class="mns-auth-side">
                        <a href="{{ route('home') }}" class="mns-brand"><img src="{{ asset('assets/frontend/default/image/mns-logo.png') }}" alt="MNS Institute"><span><b style="color:#fff">MNS Institute</b><small style="color:#93a3d1">{{ get_phrase('Go Global') }}</small></span></a>
                        <h2>{{ get_phrase('Your next band score starts here.') }}</h2>
                        <ul>
                            <li><i class="fa-solid fa-circle-check"></i>{{ get_phrase('Timed IELTS, OET & PTE mock tests') }}</li>
                            <li><i class="fa-solid fa-circle-check"></i>{{ get_phrase('Writing & Speaking marked by examiners') }}</li>
                            <li><i class="fa-solid fa-circle-check"></i>{{ get_phrase('Expert-led courses and live tutors') }}</li>
                        </ul>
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
                                <option value="student">--Select role--</option>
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
                        
                        {{-- ✅ Checkbox for age confirmation --}}
<div class="form-group form-check mb-4">
    <input type="checkbox" class="form-check-input" id="ageCheck">
    <label class="form-check-label" for="ageCheck">
        I am above 13 years
    </label>
</div>
                        

                     @if(get_frontend_settings('recaptcha_status'))
    <button 
        class="eBtn gradient w-100 g-recaptcha" 
        id="submitBtn" 
        data-sitekey="{{ get_frontend_settings('recaptcha_sitekey') }}" 
        data-callback='onLoginSubmit' 
        data-action='submit'
        disabled
    >
        {{ get_phrase('Sign Up') }}
    </button>
@else
    <button 
        type="submit" 
        id="submitBtn" 
        class="eBtn gradient w-100" 
        disabled
    >
        {{ get_phrase('Sign Up') }}
    </button>
@endif


                        <p class="mt-20">{{ get_phrase('Already have account.') }} <a href="{{ route('login') }}">{{ get_phrase('Sign in') }}</a></p>
                    </form>


<style>
    /* ✅ Disabled button look */
    #submitBtn:disabled {
        background: #ccc !important;
        cursor: not-allowed;
        color: #666 !important;
        border: none;
        box-shadow: none;
        opacity: 0.9;
        transition: background 0.3s ease, color 0.3s ease;
    }

    /* Optional hover guard */
    #submitBtn:disabled:hover {
        background: #ccc !important;
        color: #666 !important;
    }
</style>

                    
                    {{-- ✅ Small JS to enable button only when checkbox checked --}}
<script>
document.addEventListener('DOMContentLoaded', function() {
    const ageCheck = document.getElementById('ageCheck');
    const submitBtn = document.getElementById('submitBtn');

    ageCheck.addEventListener('change', function() {
        submitBtn.disabled = !this.checked;
    });
});
</script>

                    
                    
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
