@extends('layouts.instructor')
@push('title', get_phrase('Edit Meeting'))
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
                    <span>{{ get_phrase('Edit Meeting') }}</span>
                </h4>
                <a href="{{route('instructor.meetings')}}" class="btn ol-btn-outline-secondary d-flex align-items-center cg-10px">
                    <!-- <span class="fi-rr-plus"></span> -->
                    <span>All Meetings</span>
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


<?php 

   $data = DB::table('meetings')->where('id', $id)->get();
   foreach($data as $key => $d){
    $status = $d->status;
    $colors = '';

    if($status == 1){
       $status = 'open';
       $colors = 'primary';
    }
    if($status == 0){      
        $status = 'close';
        $colors = 'dark';
    }

    $data2 = DB::table('courses')->where('id', $d->course_id)->get();
     foreach($data2 as $key2 => $d2){
         $course = $d2->title;

     }

    $meeting_date = $d->meeting_date;
    $meeting_start = $d->meeting_start;
    $meeting_end = $d->meeting_end;
    $course_id = $d->course_id;
    $title = $d->title;
    $title = $d->title;


 }

?>
                                            




<div class="card p-3 batches_form">

<div class="row">

<div class="col-md-6">


<div class="form-group my-3">
    <label class="form-label ol-form-label col-form-label">
        Title<span class="text-danger ms-1">*</span>
    </label>
    <input type="text" id="mtitle" name="" class="form-control" value="{{$title}}" placeholder="Enter meeting title.." />
</div>


<label class="form-label ol-form-label col-form-label">
    Meeting Date<span class="text-danger ms-1">*</span>
</label>

<div class="container">
    <div id='calendar'></div>
</div>

 
  
</div>


<div class="col-md-6">

               <form method="post" action="{{route('instructor.meetings.update')}}">
                 @csrf
                 
                 <input type="hidden" name="meeting_date" id="meeting_date" value="{{$meeting_date}}" />
                 <input type="hidden" name="title" id="title" value="{{$title}}" />
                 <input type="hidden" name="id" id="ids" value="{{$id}}" />


                 <div class="form-group"> 
                
                 <label for="" class="form-label ol-form-label col-form-label">{{ get_phrase('Select Coarse') }}<span class="text-danger ms-1">*</span></label>
                 <div class="col-sm-10">
                     <select class="form-control ol-form-control ol-select2" name="course_id" id="course_id" required style="width:100%">
                         <option value="{{$course_id}}">{{$course}}</option>
            
                           <?php 
                                  $CourseArr = DB::table('courses')->where('status', 'active')
                                  ->where('user_id', auth()->user()->id)
                                  ->orderby('id', 'desc')->get();
                                  foreach($CourseArr as $CourseAr){
                                  ?>            
                                  <option value="{{$CourseAr->id}}">{{$CourseAr->title}}</option>                                  
                                  <?php } ?>
                    </select>
                </div>
            </div>

                
                 <div class="form-group my-3">
                     <label class="form-label ol-form-label col-form-label">
                         Meeting Start<span class="text-danger ms-1">*</span>
                     </label>
                     <input type="time" id="meeting_start" name="meeting_start" class="form-control"  required value="{{$meeting_start}}" />
                 </div>

                  <div class="form-group my-3">
                     <label class="form-label ol-form-label col-form-label">
                         Meeting End<span class="text-danger ms-1">*</span>
                     </label>
                     <input type="time" id="meeting_end" name="meeting_end" class="form-control"  required value="{{$meeting_end}}" />
                 </div>
<!-- 
                 <div id="getresponse" style="">
                   
                 </div>

                 <div class="form-group my-3">
                     <button type="button" id="check_availibility" class="btn btn-primary" style="float:right;">Check Avaibility</button>
                 </div><br/> -->

<script>
  
$(document).ready(function(){

  $('#mtitle').keyup(function(){
      let title = $(this).val();
      $('#title').val(title);
  });
  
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
                         Comments
                     </label>
                     <textarea name="comment" class="form-control"></textarea>
                 </div>
 -->
       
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

    events: [
{
title : 'Booked',
start : '{{$meeting_date}}',
end : '{{$meeting_date}}',
color : 'yellow',
textColor : 'black',
}
],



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
