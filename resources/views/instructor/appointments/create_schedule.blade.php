@extends('layouts.instructor')
@push('title', get_phrase('Create Appointment'))
@push('meta')@endpush
@push('css')@endpush
@section('content')


<script src='https://cdn.jsdelivr.net/npm/fullcalendar-scheduler@6.1.11/index.global.min.js'></script>
<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.6.4/jquery.min.js"></script>


    <!-- Mani section header and breadcrumb -->
    <div class="ol-card radius-8px print-d-none">
        <div class="ol-card-body my-3 py-4 px-20px">
            <div class="d-flex align-items-center justify-content-between gap-3 flex-wrap flex-md-nowrap">
                <h4 class="title fs-16px">
                    <i class="fi-rr-settings-sliders me-2"></i>
                    <span>{{ get_phrase('Create Schedule') }}</span>
                </h4>
                <a href="{{route('instructor.manage_schedule')}}" class="btn ol-btn-outline-secondary d-flex align-items-center cg-10px">
                    <!-- <span class="fi-rr-plus"></span> -->
                    <span>All Schedules</span>
                </a>

            </div>
        </div>
    </div>
 


@if (session('msg'))
  <div class="alert alert-success">
      {{ session('msg') }}
  </div>
@endif

@if (session('msg2'))
  <div class="alert alert-danger">
      {{ session('msg2') }}
  </div>
@endif

<div class="card p-3 batches_form">

<div class="row">

<div class="col-md-6">


     <div class="form-group pb-3"> 
                
                 <label for="" class="form-label ol-form-label col-form-label">{{ get_phrase('Title') }}<span class="text-danger ms-1">*</span></label>
                 <div class="col-sm-10">
                     <input type="text" name="title" class="form-control" placeholder="Enter Title.." id="title" />
                </div>
    </div>



     <div class="form-group"> 
                
                 <label for="" class="form-label ol-form-label col-form-label">{{ get_phrase('Select Teacher') }}<span class="text-danger ms-1">*</span></label>
                 <div class="col-sm-10">
                     <select class="form-control ol-form-control ol-select2pk" name="teacher" id="wise" required style="width:100%">
                         <option value="date_wise">Date Wise</option>
                         <option value="day_wise">Day Wise</option>           
                    </select>
                </div>
    </div>


    <div class="form-group my-3" id="select_days_div" style="display:none;"> 
                
                 <label for="" class="form-label ol-form-label col-form-label">{{ get_phrase('Select Days') }}<span class="text-danger ms-1">*</span></label>
                 <div class="col-sm-10">
                     <select class="form-control ol-form-control ol-select2" name="select_days" id="select_days" style="width:100%">
                         <option value="">-- Select Day --</option>
                         <option value="Monday">Monday</option>
                         <option value="Tuesday">Tuesday</option>
                         <option value="Wednesday">Wednesday</option>
                         <option value="Thursday">Thursday</option>
                         <option value="Friday">Friday</option>
                         <option value="Saturday">Saturday</option>
                         <option value="Sunday">Sunday</option>           
                    </select>
                </div>
    </div>


<div class="calendarDiv my-3" style="margin-top:8px">
<label class="form-label ol-form-label col-form-label">
    Meeting Date<span class="text-danger ms-1">*</span>
</label>

<div class="container">
    <div id='calendar'></div>
</div>
</div>


<script>
    
$(document).ready(function(){

  $('#title').keyup(function(){
      let mtitle = $(this).val();
      $('#mtitle').val(mtitle);
  });

  $('#select_days').change(function(){
      let mdays = $(this).val();
      $('#mdays').val(mdays);
  });
   
  $('#wise').change(function(){
     let wise = $(this).val();
     $('#wisein').val(wise);

     if(wise == 'day_wise'){
        $('.calendarDiv').hide();
        $('#select_days_div').show();
     }
     else{
        $('.calendarDiv').show();
        $('#select_days_div').hide();
     }
  });

});

</script>

 
  
</div>


<div class="col-md-6">

               <form method="post" action="{{route('instructor.teacher_schedule_store')}}">
                 @csrf
                 
                 <input type="hidden" name="title" id="mtitle" />
                 <input type="hidden" name="wise" id="wisein" value="date_wise" />
                 <input type="hidden" name="mdays" id="mdays" />
                 <input type="hidden" name="meeting_date" id="meeting_date" />


<!--                  <div class="form-group"> 
                
                 <label for="" class="form-label ol-form-label col-form-label">{{ get_phrase('Select Teacher') }}<span class="text-danger ms-1">*</span></label>
                 <div class="col-sm-10">
                     <select class="form-control ol-form-control ol-select2" name="teacher" id="teacher_id" required style="width:100%">
                         <option value="">-- Select Teacher --</option>
            
                           <?php 
                                  $studentCount = DB::table('users')->where('role', 'instructor')->orderby('id', 'desc')->get();
                                  foreach($studentCount as $studentArr){
                                  ?>            
                                  <option value="{{$studentArr->id}}">{{$studentArr->name}}</option>                                  
                                  <?php } ?>
                    </select>
                </div>
            </div>
 -->
                
                 <div class="form-group my-3">
                     <label class="form-label ol-form-label col-form-label">
                         Meeting Start<span class="text-danger ms-1">*</span>
                     </label>
                     <input type="time" id="meeting_time" name="meeting_time" class="form-control"  required />
                 </div>

                  <div class="form-group my-3">
                     <label class="form-label ol-form-label col-form-label">
                         Meeting End<span class="text-danger ms-1">*</span>
                     </label>
                     <input type="time" id="meeting_time_end" name="meeting_time_end" class="form-control"  required />
                 </div>

                 <div id="getresponse" style="">
                   
                 </div>
<!-- 
                 <div class="form-group my-3">
                     <button type="button" id="check_availibility" class="btn btn-primary" style="float:right;">Check Avaibility</button>
                 </div><br/> -->

<script>
  
$(document).ready(function(){
  
  $('#check_availibility').click(function(){
         let meeting_time = $('#meeting_time').val();
         let meeting_time_end = $('#meeting_time_end').val();
         let teacher_id = $('#teacher_id').val();
         let meeting_date = $('#meeting_date').val();
         // alert(meeting_time+teacher_id);

         $.ajax({
            url: "{{route('instructor.check_availibility')}}",
            type: 'POST',
            data: {meeting_time: meeting_time, teacher_id: teacher_id, meeting_time_end:meeting_time_end, meeting_date:meeting_date, _token: '{{csrf_token()}}'},
            
            beforeSend: function() {
                $('#check_availibility').text('Loading..');
            },

            success: function(data){
               $('#check_availibility').text('Check Avaibility');
               $('#getresponse').html(data);
            }

           });


});

});

</script>




<!-- 
                 <div class="form-group my-3">
                     <label class="form-label ol-form-label col-form-label">
                         Type Reason<span class="text-danger ms-1">*</span>
                     </label>
                     <textarea name="reason" class="form-control" required></textarea>
                 </div> -->

       
<br/>
                 <div class="form-group my-3">
                     <button class="btn btn-primary btn-large" type="submit" style="float:right; width:100%">Save</button>
                 </div>


               </form>
            </div>
            </div>
    </div>

<br/><br/>

<style>

.batches_form{
    widths:50%;
}

</style>





<script>

$(document).ready(function () {

    $('.fc .fc-daygrid-day-number').click(function(){
        let selectdata = $('.fc .fc-daygrid-day-top');
        let selected_val = $(this).attr('aria-label');
        console.log(selected_val);
        // $('#meeting_date').val(selected_val);
    });

});



</script>


<script>

document.addEventListener('DOMContentLoaded', function() {
  var calendarEl = document.getElementById('calendar');

  var calendar = new FullCalendar.Calendar(calendarEl, {
    // selectable:true,
    // selecHelper:true,
    validRange: {
    start: new Date() // Disables past dates
    },
    initialView: 'dayGridMonth',
    dateClick: function(info) {
      $('#meeting_date').val(info.dateStr);
    },



  });

  calendar.render();
});


$(document).ready(function(){

$('.fc .fc-daygrid-day-top').click(function(){
    $('.fc .fc-daygrid-day-top').css('background', '#fff');
    $(this).css('background', '#ffe6f2');
});



$.ajaxSetup({
headers: {
'X-CSRF-TOKEN' : $('meta[name="csrf-token"]').attr('content'),
}
});

});

</script>


<style>
    
.fc .fc-daygrid-day-top{
    cursor:pointer;
}

.fc .fc-daygrid-day-number {
    padding: 4px;
    position: relative;
    z-index: 4;
    font-size: 30px;
    text-align:center;
}

.fc-license-message{
    display:none;
}

</style>



@endsection
@push('js')@endpush
