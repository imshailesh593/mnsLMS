@extends('layouts.instructor')
@push('title', get_phrase('Create Appointment Schedule'))
@push('meta')@endpush
@push('css')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
@endpush

@section('content')

<script src="https://cdn.jsdelivr.net/npm/fullcalendar-scheduler@6.1.11/index.global.min.js"></script>
<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.6.4/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>

<div class="ol-card radius-8px print-d-none">
    <div class="ol-card-body my-3 py-4 px-20px">
        <div class="d-flex align-items-center justify-content-between gap-3 flex-wrap flex-md-nowrap">
            <h4 class="title fs-16px">
                <i class="fi-rr-settings-sliders me-2"></i>
                <span>{{ get_phrase('Create Schedule') }}</span>
            </h4>
            <a href="{{ route('instructor.manage_schedule') }}" class="btn ol-btn-outline-secondary d-flex align-items-center cg-10px">
                <span>All Schedules</span>
            </a>
        </div>
    </div>
</div>

<div class="card p-3 batches_form">
    <div class="row">
        <div class="col-md-6">
            <div class="form-group pb-3"> 
                <label class="form-label">{{ get_phrase('Title') }}<span class="text-danger ms-1">*</span></label>
                <input type="text" name="title" class="form-control" placeholder="Enter Title.." id="title" />
            </div>

            <div class="form-group"> 
                <label class="form-label">{{ get_phrase('Schedule Type') }}<span class="text-danger ms-1">*</span></label>
                <select class="form-control" name="teacher" id="wise" required>
                    <option value="date_wise">Date Wise</option>
                    <option value="day_wise">Day Wise</option> 
                    <option value="weekly">Weekly</option>         
                </select>
            </div>

            <div class="form-group my-3" id="select_days_div" style="display:none;"> 
                <label class="form-label">{{ get_phrase('Select Days') }}<span class="text-danger ms-1">*</span></label>
                <select class="form-control" name="select_days[]" id="select_days" multiple>
                    <option value="Monday">Monday</option>
                    <option value="Tuesday">Tuesday</option>
                    <option value="Wednesday">Wednesday</option>
                    <option value="Thursday">Thursday</option>
                    <option value="Friday">Friday</option>
                    <option value="Saturday">Saturday</option>
                    <option value="Sunday">Sunday</option>           
                </select>
            </div>

            <div class="calendarDiv">
                <label class="form-label">Meeting Date<span class="text-danger ms-1">*</span></label>
                <div class="container">
                    <div id='calendar'></div>
                </div>
            </div>
        </div>

        <div class="col-md-6">
           <form id="schedule_form">
               @csrf
               <input type="hidden" name="teacher_id" value="{{ Auth::id() }}">
               <input type="hidden" name="title" id="mtitle" />
               <input type="hidden" name="wise" id="wisein" value="date_wise" />
               <input type="hidden" name="mdays" id="mdays" />
               <input type="hidden" name="meeting_date" id="meeting_date" />

               <div id="existing_schedules_box" class="mb-3" style="display:none;">
                   <label class="form-label fw-bold">Existing Schedules for this selection:</label>
                   <div id="existing_schedules_list" class="border p-2 rounded bg-light"></div>
               </div>

               <div class="form-group my-3">
                   <label class="form-label">Meeting Start<span class="text-danger ms-1">*</span></label>
                   <input type="time" id="meeting_time" name="meeting_time" class="form-control" required />
               </div>

               <div class="form-group my-3">
                   <label class="form-label">Meeting End<span class="text-danger ms-1">*</span></label>
                   <input type="time" id="meeting_time_end" name="meeting_time_end" class="form-control" required />
               </div>

               <div class="form-group my-3">
                   <button class="btn btn-primary btn-large" type="submit" style="width:100%">Save</button>
               </div>
           </form>
        </div>
    </div>
</div>

<style>
.fc-day-selected { background-color:#ffe6f2!important; border:2px solid #e91e63!important; border-radius:6px; }
.fc-event { background-color:#b3e6b3 !important; border-color:#66cc66 !important; color:#000 !important; }
</style>

<script>
$(document).ready(function(){

  $('#select_days').select2({ placeholder: "Select Days", width: '100%' });

  $('#title').on('keyup', function(){ $('#mtitle').val($(this).val()); });
  $('#select_days').on('change', function(){
      $('#mdays').val($(this).val().join(','));
      fetchExistingSchedules();
  });

  $('#wise').change(function(){
     let wise = $(this).val();
     $('#wisein').val(wise);
     if(wise == 'day_wise' || wise == 'weekly'){
        $('.calendarDiv').hide();
        $('#select_days_div').show();
     } else {
        $('.calendarDiv').show();
        $('#select_days_div').hide();
     }
     $('#existing_schedules_box').hide();
  });

  var selectedDateEl = null;
  var calendarEl = document.getElementById('calendar');
  var calendar = new FullCalendar.Calendar(calendarEl, {
      validRange: { start: new Date() },
      initialView: 'dayGridMonth',
      dateClick: function(info) {
          $('#meeting_date').val(info.dateStr);

          if (selectedDateEl) selectedDateEl.classList.remove('fc-day-selected');
          selectedDateEl = info.dayEl;
          selectedDateEl.classList.add('fc-day-selected');

          fetchExistingSchedules();
          toastr.info('Selected date: ' + info.dateStr);
      },
      events: '{{ route("instructor.get_calendar_schedules") }}',
      eventBackgroundColor: '#b3e6b3',
      eventBorderColor: '#66cc66',
      eventTextColor: '#000'
  });
  calendar.render();

  function fetchExistingSchedules(){
      let wise = $('#wisein').val();
      let date = $('#meeting_date').val();
      let days = $('#mdays').val();

      $.ajax({
          url: '{{ route("instructor.get_existing_schedules") }}',
          type: 'POST',
          data: {
              _token: '{{ csrf_token() }}',
              wise: wise,
              date: date,
              days: days
          },
          success: function(res){
              if(res.html){
                  $('#existing_schedules_list').html(res.html);
                  $('#existing_schedules_box').show();
              } else {
                  $('#existing_schedules_box').hide();
              }
          }
      });
  }

  function highlightTodayIfHasMeeting() {
      const today = new Date().toISOString().slice(0,10);
      $('#meeting_date').val(today);
      fetchExistingSchedules();
  }
  highlightTodayIfHasMeeting();

  $('#schedule_form').submit(function(e){
      e.preventDefault();
      $.ajax({
          url: '{{ route("instructor.save_schedule") }}',
          type: 'POST',
          data: $(this).serialize(),
          success: function(response){
              if(response.success){
                  toastr.success(response.success);
                  $('#schedule_form')[0].reset();
                  $('#existing_schedules_box').hide();
                  calendar.refetchEvents();
              } else if(response.error){
                  toastr.error(response.error);
              }
          },
          error: function(){ toastr.error('Something went wrong!'); }
      });
  });
});
</script>

@endsection
@push('js')@endpush
