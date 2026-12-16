@extends('layouts.default')

@push('title', get_phrase('Edit Appointment'))

@push('meta')@endpush
@push('css')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<link href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.11/main.min.css" rel="stylesheet" />
<style>
.fc .fc-daygrid-day-number { font-size: 15px; color: #000 !important; }
.fc-day-selected { background: #ffe6f2 !important; border: 2px solid #e91e63 !important; }

.fc-event.available { background: #c8f7c5 !important; border: 1px solid #77dd77 !important; color: #000 !important; }
.fc-event.booked { background: #f0d9d9 !important; border: 1px solid #e07a7a !important; color: #000 !important; }

.schedule-badge {
  display:inline-block; padding:6px 10px; margin:4px; border-radius:6px;
  background:#e9fbe9; border:1px solid #a3d6a3; color:#133; cursor:pointer; font-size:13px;
}
.schedule-badge.available { background:#c8f7c5; border-color:#77dd77; color:#000; }
.schedule-badge.booked { background:#ddd; border-color:#ccc; color:#777; cursor:not-allowed; }
.schedule-badge.active { background:#007bff; color:#fff; border-color:#007bff; }
</style>
@endpush


@section('content')
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.11/index.global.min.js"></script>
<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.6.4/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>


<section class="my-course-content">

  <div class="profile-banner-area"></div>
  <div class="container profile-banner-area-container">

    <div class="ol-card radius-8px print-d-none">
      <div class="ol-card-body my-3 py-4 px-20px">
        <div class="d-flex align-items-center justify-content-between flex-wrap">
          <h4 class="title fs-16px"><i class="fi-rr-edit me-2"></i>{{ get_phrase('Edit Appointment') }}</h4>
          <a href="{{ route('admin.appointments') }}" class="btn ol-btn-outline-secondary">All Appointments</a>
        </div>
      </div>
    </div>

    @if(session('msg')) <div class="alert alert-success">{{ session('msg') }}</div> @endif
    @if(session('msg2')) <div class="alert alert-danger">{{ session('msg2') }}</div> @endif

    <div class="row">
      @include('frontend.default.student.left_sidebar')

      <div class="col-lg-9 px-4">

        <div class="card p-3 batches_form">

          <form method="POST" action="{{ route('student.appointment_update', $appointment->id) }}">
            @csrf
            @method('PUT')
            <input type="hidden" name="meeting_date" id="meeting_date" value="{{ $appointment->booking_date }}">

            <div class="row">
              <!-- LEFT -->
              <div class="col-md-6" style="padding:18px">

                <div class="form-group mb-3">
                  <label>Select Teacher <span class="text-danger">*</span></label>
                  <select class="form-control select2" name="teacher" id="teacher_id" required>
                    <option value="">-- Select Teacher --</option>
                    @foreach($teachers as $t)
                      <option value="{{ $t->id }}" {{ $appointment->teacher_id == $t->id ? 'selected' : '' }}>
                        {{ $t->name }} ({{ $t->email }})
                      </option>
                    @endforeach
                  </select>
                </div>

                <div class="form-group mb-3">
                  <label>Schedule Type <span class="text-danger">*</span></label>
                  <select id="wise" name="wise" class="form-control">
                    <option value="date_wise" {{ $appointment->wise == 'date_wise' ? 'selected' : '' }}>Date Wise</option>
                    <option value="day_wise" {{ $appointment->wise == 'day_wise' ? 'selected' : '' }}>Day Wise</option>
                    <option value="weekly" {{ $appointment->wise == 'weekly' ? 'selected' : '' }}>Weekly</option>
                  </select>
                </div>

                <div id="day_selector" style="{{ $appointment->wise == 'day_wise' || $appointment->wise == 'weekly' ? 'display:block;' : 'display:none;' }}" class="form-group mb-3">
                  <label>Select Day</label>
                  <select id="select_day" name="select_day" class="form-control">
                    @foreach(['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'] as $day)
                      <option value="{{ $day }}" {{ $appointment->day == $day ? 'selected' : '' }}>{{ $day }}</option>
                    @endforeach
                  </select>
                </div>

                <label class="form-label dateLable" style="{{ $appointment->wise == 'date_wise' ? '' : 'display:none;' }}">Select Date <span class="text-danger">*</span></label>
                <div id="calendar" style="{{ $appointment->wise == 'date_wise' ? '' : 'display:none;' }}"></div>
              </div>

              <!-- RIGHT -->
              <div class="col-md-6">
                <div id="teacher_schedules_box" class="mb-3" style="display:none;">
                  <label>Teacher's Scheduled Meetings:</label>
                  <div id="teacher_schedules_list"></div>
                </div>

                <div class="form-group mt-3">
                  <label>Meeting Start <span class="text-danger">*</span></label>
                  <input type="time" id="meeting_time" name="meeting_time" class="form-control" value="{{ $appointment->booking_time }}" required>
                </div>

                <div class="form-group mt-3">
                  <label>Reason <span class="text-danger">*</span></label>
                  <textarea name="reason" class="form-control" required>{{ $appointment->reason }}</textarea>
                </div>

                <div class="form-group mt-4">
                  <button type="submit" class="btn btn-primary w-100">Update Appointment</button>
                </div>
              </div>
            </div>
          </form>
        </div>

      </div>
    </div>
  </div>
</section>


<script>
$(function(){
  $('.select2').select2();

  let calendar, selectedDateEl = null;
  let validDates = [];
  const today = new Date().toISOString().slice(0,10);
  const existingDate = "{{ $appointment->booking_date }}";

  function initCalendar(){
    const calEl = document.getElementById('calendar');
    calendar = new FullCalendar.Calendar(calEl, {
      initialView: 'dayGridMonth',
      selectable: true,
      validRange: { start: new Date() },
      headerToolbar: { left:'prev,next today', center:'title', right:'' },
      dateClick: function(info){
        const ds = info.dateStr;
        if(!validDates.includes(ds)){
          alert('Please select a valid available date for this teacher.');
          return;
        }
        $('#meeting_date').val(ds);
        if(selectedDateEl) selectedDateEl.classList.remove('fc-day-selected');
        selectedDateEl = info.dayEl;
        selectedDateEl.classList.add('fc-day-selected');
        fetchTeacherSchedules();
      },
      events: []
    });
    calendar.render();
  }

  function fetchTeacherSchedules(){
    const teacher_id = $('#teacher_id').val();
    const wise = $('#wise').val();
    const date = $('#meeting_date').val();
    const selected_day = $('#select_day').val();

    if(!teacher_id) {
      $('#teacher_schedules_box').hide();
      return;
    }

    $.ajax({
      url: '{{ route("student.get_teacher_schedules") }}',
      type: 'POST',
      data: {_token: '{{ csrf_token() }}', teacher_id, wise, date, selected_day},
      success: function(res){
        $('#teacher_schedules_list').html(res.html || '<small class="text-muted">No schedule found.</small>');
        $('#teacher_schedules_box').show();

        calendar.removeAllEvents();
        if(res.events && res.events.length){
          calendar.addEventSource(res.events);
        }

        validDates = res.availableDates || [];

        // highlight existing date if valid
        if(validDates.includes(existingDate)){
          const cell = document.querySelector('[data-date="'+existingDate+'"]');
          if(cell){
            if(selectedDateEl) selectedDateEl.classList.remove('fc-day-selected');
            selectedDateEl = cell;
            selectedDateEl.classList.add('fc-day-selected');
          }
        }

        $('.schedule-badge').off('click').on('click', function(){
          if($(this).hasClass('booked')){
            alert('This schedule has been booked already.');
            return;
          }
          $('.schedule-badge').removeClass('active');
          $(this).addClass('active');
          $('#meeting_time').val($(this).data('start'));
        });
      },
      error: function(){ alert('Could not fetch schedules.'); }
    });
  }

  $('#teacher_id').on('change', fetchTeacherSchedules);
  $('#wise').on('change', function(){
    const wise = $(this).val();
    if(wise == 'day_wise' || wise == 'weekly'){
      $('#day_selector').show();
      $('#calendar').hide();
      $('.dateLable').hide();
    } else {
      $('#day_selector').hide();
      $('#calendar').show();
      $('.dateLable').show();
    }
    fetchTeacherSchedules();
  });
  $('#select_day').on('change', fetchTeacherSchedules);

  initCalendar();
  fetchTeacherSchedules();
});
</script>
@endsection

@push('js')@endpush
