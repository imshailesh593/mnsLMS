@extends('layouts.instructor')
@push('title', get_phrase('Edit Appointment Schedule'))

@push('css')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
@endpush

@section('content')

@php 
    $s = $schedules[0]; 
    $prefill_days = $s->day ? explode(',', $s->day) : [];
@endphp

<div class="ol-card radius-8px print-d-none">
    <div class="ol-card-body my-3 py-4 px-20px d-flex justify-content-between align-items-center">
        <h4 class="title fs-16px"><i class="fi-rr-settings-sliders me-2"></i>Edit Schedule</h4>
        <a href="{{ route('instructor.manage_schedule') }}" class="btn ol-btn-outline-secondary">All Schedules</a>
    </div>
</div>

    

<div class="card p-3 batches_form">
    <div class="row">
        
 


        {{-- LEFT SIDE --}}
        <div class="col-md-6">

            <div class="form-group pb-3">
                <label class="form-label">Title *</label>
                <input type="text" name="title" class="form-control" id="title" value="{{ $s->title }}">
            </div>

            <div class="form-group"> 
                <label class="form-label">Schedule Type<span class="text-danger ms-1">*</span></label>
                <select class="form-control" id="wise">
                    <option value="date_wise" {{ $s->schedule_type == 'date_wise' ? 'selected' : '' }}>Date Wise</option>
                    <option value="day_wise" {{ $s->schedule_type == 'day_wise' ? 'selected' : '' }}>Day Wise</option>
                    <option value="weekly" {{ $s->schedule_type == 'weekly' ? 'selected' : '' }}>Weekly</option>
                </select>
            </div>

            <div class="form-group my-3" id="select_days_div" style="display:none;">
                <label class="form-label">Select Days *</label>
                <select class="form-control" id="select_days" multiple>
                    @foreach(['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'] as $day)
                        <option value="{{ $day }}" {{ in_array($day, $prefill_days) ? 'selected' : '' }}>
                            {{ $day }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="calendarDiv">
                <label class="form-label">Meeting Date *</label>
                <div id="calendar"></div>
            </div>

        </div>

        {{-- RIGHT SIDE --}}
        <div class="col-md-6">
           <form id="schedule_form">
               @csrf

               <input type="hidden" name="sid" value="{{ $s->id }}">
               <input type="hidden" name="teacher_id" value="{{ Auth::id() }}">
               <input type="hidden" name="title" id="mtitle" value="{{ $s->title }}">
               <input type="hidden" name="wise" id="wisein" value="{{ $s->schedule_type }}">
               <input type="hidden" name="meeting_date" id="meeting_date" value="{{ $s->meeting_date }}">
               <input type="hidden" name="mdays" id="mdays" value="{{ $s->day }}">

               <div id="existing_schedules_box" class="mb-3" style="display:none;">
                   <label class="form-label fw-bold">Existing Schedules for this selection:</label>
                   <div id="existing_schedules_list" class="border p-2 bg-light rounded"></div>
               </div>

               <div class="form-group my-3">
                   <label class="form-label">Meeting Start *</label>
                   <input type="time" id="meeting_time" name="meeting_time"
                       value="{{ \Carbon\Carbon::parse($s->meeting_time)->format('H:i') }}"
                       class="form-control" required>
               </div>

               <div class="form-group my-3">
                   <label class="form-label">Meeting End *</label>
                   <input type="time" id="meeting_time_end" name="meeting_time_end"
                       value="{{ \Carbon\Carbon::parse($s->meeting_time_end)->format('H:i') }}"
                       class="form-control" required>
               </div>

               <button class="btn btn-primary w-100" type="submit">Save</button>
           </form>
        </div>

    </div>
</div>


<style>
.fc-day-selected{ background:#ffe6f2!important; border:2px solid #e91e63!important; border-radius:6px; }
.fc-event{ background-color:#b3e6b3!important; border-color:#66cc66!important; color:#000!important; }
</style>


<script>
$(document).ready(function(){

  $('#select_days').select2({ width:'100%' });

  // SYNC TITLE
  $('#title').keyup(() => $('#mtitle').val($('#title').val()));

  function toggleViews(){
      let wise = $('#wise').val();
      $('#wisein').val(wise);

      if(wise === 'date_wise'){
          $('.calendarDiv').show();
          $('#select_days_div').hide();
      } 
      else{
          $('.calendarDiv').hide();
          $('#select_days_div').show();
      }
  }
  toggleViews();

  $('#wise').change(function(){
      toggleViews();
      $('#existing_schedules_box').hide();
  });

  // CALENDAR
  var selectedDateEl = null;
  var calendar = new FullCalendar.Calendar(document.getElementById('calendar'), {
      initialView: 'dayGridMonth',
      validRange: { start: new Date() },
      dateClick: function(info) {
          $('#meeting_date').val(info.dateStr);

          if(selectedDateEl) selectedDateEl.classList.remove('fc-day-selected');
          selectedDateEl = info.dayEl;
          selectedDateEl.classList.add('fc-day-selected');

          fetchExistingSchedules();
      },
      events: '{{ route("instructor.get_calendar_schedules") }}',
  });
  calendar.render();

  function fetchExistingSchedules(){
      $.post('{{ route("instructor.get_existing_schedules") }}', {
          _token: '{{ csrf_token() }}',
          wise: $('#wisein').val(),
          date: $('#meeting_date').val(),
          days: $('#mdays').val()
      }, function(res){
          if(res.html){
              $('#existing_schedules_list').html(res.html);
              $('#existing_schedules_box').show();
          } else {
              $('#existing_schedules_box').hide();
          }
      });
  }

  $('#select_days').change(function(){
      let days = $(this).val() || [];
      $('#mdays').val(days.join(','));
      fetchExistingSchedules();
  });

  $('#schedule_form').submit(function(e){
      e.preventDefault();
      $.post('{{ route("instructor.teacher_schedule_updaterecord") }}', 
          $(this).serialize(),
          function(response){
              if(response.success){
                  toastr.success(response.success);
              } else {
                  toastr.error(response.error);
              }
          }
      );
  });

});
</script>


<script src="https://cdn.jsdelivr.net/npm/fullcalendar-scheduler@6.1.11/index.global.min.js"></script>
<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.6.4/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>

@endsection
