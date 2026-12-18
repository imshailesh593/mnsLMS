<?php

namespace App\Http\Controllers\student;

use App\Http\Controllers\Controller;
use App\Models\FileUploader;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use DB;
use Auth;
use App\Models\Enrollment;
use Carbon\Carbon;

use Illuminate\Support\Facades\Mail;
use App\Mail\AppointmentTeacherMail;
use App\Mail\AppointmentUserMail;

class MyProfileController extends Controller
{


    
    public function appointments()
{
    // Fetch the list of teachers
    $teachers = DB::table('users')->where('role', 'instructor')->get();

    return view('frontend.default.student.child.appointments.index', compact('teachers'));
}






    function appointments_create(Request $req){
        
        $teachers = DB::table('users')->where('role', 'instructor')->orderBy('id', 'desc')->get();
        return view('frontend.default.student.child.appointments.create', compact('teachers'));
        
    }
    
    
    
    

    function appointments_store(Request $req){
       
     
    }

    function check_availibility(Request $req){
        $meeting_time = $req->meeting_time;

        $count = DB::table('appointments')->where('teachers', $req->teacher)
        ->where('booking_date', $req->meeting_date)
        ->whereTime('booking_time','<=', $req->meeting_time)
        ->whereTime('booking_time_end', '>=', $req->meeting_time_end)
        ->count();

        if($count > 0){
            echo '<span style="color:red">This schedule is unavailable. You can book other schudule.</span>';
        }
        else{
            echo '<span style="color:green">This schedule is available</span>';
        }
    }



    function parent_check_availibility(Request $req){
        $meeting_time = $req->meeting_time;

        $count = DB::table('appointments')->where('teachers', $req->teacher)
        ->where('booking_date', $req->meeting_date)
        ->whereTime('booking_time', $req->meeting_time)
        // ->whereTime('booking_time_end', '>=', $req->meeting_time_end)
        ->count();


        if($count > 0){
            echo '<span style="color:red">This schedule is unavailable. You can book other schudule.</span>';
        }
        else{
            echo '<span style="color:green">This schedule is available</span>';
        }
    }

  
  
    
    
    public function appointments_edit($id)
    {
        $user_id = auth()->user()->id;

        // Fetch the appointment for the logged-in user
        $appointment = DB::table('appointments')
            ->where('id', $id)
            ->where('user_id', $user_id)
            ->first();

        if (!$appointment) {
            return redirect()->back()->with('msg2', 'Appointment not found.');
        }

        // Fetch all teachers for dropdown
        $teachers = User::where('role', 'teacher')->select('id', 'name', 'email')->get();

        // Pass data to the edit view
        return view('frontend.default.student.child.appointments.edit', compact('appointment', 'teachers'));
    }
    
    

    function appointments_update_old(Request $req){
        
        $meeting_time_end = $req->meeting_time_end;
        $id = $req->id;

        $count = DB::table('appointments')->where('teachers', $req->teacher)
        ->where('booking_date', $req->meeting_date)
        ->whereTime('booking_time','<=', $req->meeting_time)
        // ->whereTime('booking_time_end', '>=', $meeting_time_end)
        ->where('user_id', '!=', auth()->user()->id)
        ->count();

        if($count){
            return back()->with('msg2', 'This schedule is already booked ! Kindly choose other time slot');
        }

        DB::table('appointments')->where('id', $id)->update([
            'reason' => $req->reason,
            'teachers' => $req->teacher,
            'booking_date' => $req->meeting_date,
            'booking_time' => $req->meeting_time,
            'booking_time_end' => $req->meeting_time_end,
            'status' => 1,
            'user_id' => auth()->user()->id,
        ]);

        return back()->with('msg', 'Appointment Updated successfully');

    }
    
    
    
    public function appointments_update(Request $req, $id = null)
    {
        $id = $id ?? $req->input('id');   // the edit form posts the id in the body (route has no {id})
        abort_unless(is_numeric($id), 404);
        $req->validate([
            'meeting_time' => 'required',
            'teacher' => 'required',
            'reason' => 'required',
        ]);

        $user_id = auth()->user()->id;

        // Fetch the existing appointment
        $appointment = DB::table('appointments')
            ->where('id', $id)
            ->where('user_id', $user_id)
            ->first();

        if (!$appointment) {
            return redirect()->back()->with('msg2', 'Appointment not found.');
        }

        $meeting_time = Carbon::parse($req->meeting_time);
        $meeting_time_end = $meeting_time->copy()->addMinutes(30)->format('H:i:s');

        // Check for overlapping booking (excluding current one)
        $count = DB::table('appointments')
            ->where('teachers', $req->teacher)
            ->where('booking_date', $req->meeting_date)
            ->where('id', '!=', $id)
            ->where(function ($query) use ($meeting_time, $meeting_time_end) {
                $query->whereBetween('booking_time', [$meeting_time->format('H:i:s'), $meeting_time_end])
                      ->orWhereBetween('booking_time_end', [$meeting_time->format('H:i:s'), $meeting_time_end]);
            })
            ->count();

        if ($count) {
            return back()->with('msg2', 'This schedule is already booked! Kindly choose another time slot.');
        }

        // Update appointment
        DB::table('appointments')->where('id', $id)->update([
            'teachers' => $req->teacher,
            'reason' => $req->reason,
            'booking_date' => $req->meeting_date,
            'booking_time' => $meeting_time->format('H:i:s'),
            'booking_time_end' => $meeting_time_end,
            'day' => $req->select_day,
            'updated_at' => now(),
        ]);

        // Send emails
        $user = auth()->user();
        $teacher = User::find($req->teacher);

        $appointmentData = (object) [
            'user_name' => $user->name,
            'teacher_name' => $teacher->name ?? 'N/A',
            'reason' => $req->reason,
            'meeting_date' => Carbon::parse($req->meeting_date)->format('d F Y'),
            'meeting_time' => $meeting_time->format('h:i A'),
            'meeting_time_end' => Carbon::parse($meeting_time_end)->format('h:i A'),
        ];

        if (!empty($teacher->email)) {
            Mail::to($teacher->email)->send(new AppointmentTeacherMail($appointmentData));
        }

        Mail::to($user->email)->send(new AppointmentUserMail($appointmentData));

        return redirect()->route('student.appointment_edit', $id)->with('msg', 'Appointment updated successfully!');
    }






    function appointments_delete(Request $req, $id){
        $appointment = DB::table('appointments')->where('id', $id)->first();
        if (!$appointment || $appointment->user_id !== auth()->id()) {
            abort(403);
        }
        DB::table('appointments')->where('id', $id)->delete();
        return back()->with('msg','Your data has been deleted!');
    }





public function appointment_store(Request $req)
{
    $req->validate([
        'meeting_time' => 'required',
        'teacher' => 'required',
    ]);

    $meeting_date = $req->meeting_date ?: now()->format('Y-m-d');

    $meeting_time = Carbon::parse($req->meeting_time);
    $meeting_time_end = $meeting_time->copy()->addMinutes(30)->format('H:i:s');

    // Check overlapping booking
    $count = DB::table('appointments')
        ->where('teachers', $req->teacher)
        ->where('booking_date', $meeting_date)
        ->where(function($query) use ($meeting_time, $meeting_time_end) {
            $query->whereBetween('booking_time', [$meeting_time->format('H:i:s'), $meeting_time_end])
                  ->orWhereBetween('booking_time_end', [$meeting_time->format('H:i:s'), $meeting_time_end]);
        })
        ->count();

    if ($count) {
        return back()->with('msg2', 'This schedule is already booked! Kindly choose another time slot.');
    }

    $user = auth()->user();
    $teacher = User::find($req->teacher);

    DB::table('appointments')->insert([
        'reason' => $req->reason,
        'teachers' => $req->teacher,
        'booking_date' => $meeting_date,
        'booking_time' => $meeting_time->format('H:i:s'),
        'booking_time_end' => $meeting_time_end,
        'day' => $req->select_day,
        'status' => 1,
        'user_id' => $user->id,
        'created_at' => now(),
    ]);

    $appointment = (object) [
        'user_name' => $user->name,
        'teacher_name' => $teacher->name ?? 'N/A',
        'reason' => $req->reason,
        'meeting_date' => $meeting_date,
        'meeting_time' => $meeting_time->format('H:i'),
        'meeting_time_end' => Carbon::parse($meeting_time_end)->format('H:i'),
    ];

    if (!empty($teacher->email)) {
        Mail::to($teacher->email)->send(new AppointmentTeacherMail($appointment));
    }

    Mail::to($user->email)->send(new AppointmentUserMail($appointment));

    return back()->with('msg', 'Appointment booked successfully! Emails sent.');
}




public function getTeacherSchedules_puranacode(Request $request)
{
    
    
    $teacher_id = $request->teacher_id;
    $wise = $request->wise;
    $date = $request->date;
    $selected_day = $request->selected_day;

    if (!$teacher_id) {
        return response()->json(['html'=>'','events'=>[],'availableDates'=>[]]);
    }
    
    

    // $schedules = DB::table('schedules')
    //     ->where('teacher_id', $teacher_id)
    //     ->when($wise == 'date_wise' && $date, function($q) use ($date){
    //         return $q->where('meeting_date', $date);
    //     })
    //     ->when($wise == 'day_wise' && $selected_day, function($q) use ($selected_day){
    //         return $q->whereRaw('DAYOFWEEK(meeting_date) = ?', [Carbon::parse($selected_day)->format('w') + 1]);
    //     })
    //     ->when($wise == 'weekly', function($q){
    //         return $q->whereRaw('WEEK(meeting_date) = WEEK(CURDATE())');
    //     })
    //     ->get();
        
        
       $schedules = DB::table('schedules')
    ->where('teacher_id', $teacher_id)

    // Date wise
    ->when($wise == 'date_wise' && $date, function($q) use ($date){
        return $q->where('schedule_type', 'date_wise')
                 ->where('meeting_date', $date);
    })

    // Day wise
    ->when($wise == 'day_wise' && $selected_day, function($q) use ($selected_day){
        return $q->where('schedule_type', 'day_wise')
                 ->where('day', $selected_day);
    })

    // Weekly schedules
    ->when($wise == 'weekly', function($q){
        return $q->where('schedule_type', 'weekly');
    })

    ->get();

        
        

    $booked = DB::table('appointments')
        ->where('teachers', $teacher_id)
        ->select('booking_date', 'booking_time')
        ->get()
        ->groupBy('booking_date')
        ->map(function($items){
            return $items->pluck('booking_time')->toArray();
        })
        ->toArray();

    $html = '';
    $events = [];
    $availableDates = [];

    foreach ($schedules as $s) {
        $slotStartH = date('H:i', strtotime($s->meeting_time));
        $slotStartDisplay = date('h:i A', strtotime($s->meeting_time));
        $slotEndDisplay = date('h:i A', strtotime($s->meeting_time_end));
        $slotDate = $s->meeting_date;

        $isBooked = false;
        if ($slotDate && isset($booked[$slotDate])) {
            $isBooked = in_array($slotStartH, $booked[$slotDate]);
        }

        $badgeClass = $isBooked ? 'booked' : 'available';
        $html .= '<span class="schedule-badge '.$badgeClass.'" data-start="'.$slotStartH.'" data-date="'.$slotDate.'" ';
        if ($isBooked) {
            $html .= 'style="cursor:not-allowed;" onclick="return false;"';
        }
        $html .= '>' . $slotStartDisplay . ' - ' . $slotEndDisplay . '</span>';

        if ($slotDate) {
            $events[] = [
                'title' => ($isBooked ? 'Booked' : 'Available'),
                'start' => $slotDate,
                'classNames' => [$isBooked ? 'booked' : 'available'],
                'display' => 'background',
                'backgroundColor' => $isBooked ? '#f0d9d9' : '#c8f7c5'
            ];
        }

        if ($slotDate && !$isBooked) {
            $availableDates[] = $slotDate;
        }
    }

    $availableDates = array_values(array_unique($availableDates));

    return response()->json([
        'html' => $html,
        'events' => $events,
        'availableDates' => $availableDates,
    ]);
}






public function getAppointments(Request $request)
{
    // Get the user ID
    $user_id = auth()->user()->id;

    // Fetch appointments with teacher's name using join
    $appointments = DB::table('appointments')
        ->leftJoin('users as teachers', 'appointments.teachers', '=', 'teachers.id')
        ->where('appointments.user_id', $user_id)
        ->when($request->status, function ($query) use ($request) {
            return $query->where('appointments.status', $request->status);
        })
        ->when($request->teacher, function ($query) use ($request) {
            return $query->where('appointments.teachers', $request->teacher);
        })
        ->select('appointments.*', 'teachers.name as teacher_name')  // Fetch teacher's name
        ->paginate(10);

    // Format the date and time
    $appointments->getCollection()->transform(function($appointment) {
        // Format booking_date to "26 June 2025"
        $appointment->booking_date = Carbon::parse($appointment->booking_date)->format('d F Y');
        // Format booking_time to "08:30 PM"
        $appointment->booking_time = Carbon::parse($appointment->booking_time)->format('h:i A');
        return $appointment;
    });

    // Return data with pagination links
    return response()->json([
        'data' => $appointments->items(),
        'links' => $appointments->links(), // Pagination links
    ]);
}






public function getTeacherSchedules(Request $request)
{
    $teacher_id = $request->teacher_id;
    $wise = $request->wise;
    $date = $request->date;
    $selected_day = $request->selected_day;

    if (!$teacher_id) {
        return response()->json(['html'=>'','events'=>[],'availableDates'=>[]]);
    }

    // Map day names to numeric values used by MySQL DAYOFWEEK()
    $dayMap = [
        'Sunday' => 1,
        'Monday' => 2,
        'Tuesday' => 3,
        'Wednesday' => 4,
        'Thursday' => 5,
        'Friday' => 6,
        'Saturday' => 7,
    ];

    $selected_day_num = $dayMap[$selected_day] ?? null;

    // $schedules = DB::table('schedules')
    //     ->where('teacher_id', $teacher_id)
    //     ->when($wise == 'date_wise' && $date, function($q) use ($date){
    //         return $q->whereDate('meeting_date', $date);
    //     })
    //     ->when($wise == 'day_wise' && $selected_day_num, function($q) use ($selected_day_num){
    //         return $q->whereRaw('DAYOFWEEK(meeting_date) = ?', [$selected_day_num]);
    //     })
    //     ->when($wise == 'weekly', function($q){
    //         return $q->whereRaw('WEEK(meeting_date) = WEEK(CURDATE())');
    //     })
    //     ->get();
    
    
    
    
    $schedules = DB::table('schedules')
    ->where('teacher_id', $teacher_id)

    // Date wise
    ->when($wise == 'date_wise' && $date, function($q) use ($date){
        return $q->where('schedule_type', 'date_wise')
                 ->where('meeting_date', $date);
    })

    // Day wise
    ->when($wise == 'day_wise' && $selected_day, function($q) use ($selected_day){
        return $q->where('schedule_type', 'day_wise')
                 ->where('day', $selected_day);
    })

    // Weekly schedules
    ->when($wise == 'weekly', function($q){
        return $q->where('schedule_type', 'weekly');
    })

    ->get();
    
    

    $booked = DB::table('appointments')
        ->where('teachers', $teacher_id)
        ->select('booking_date', 'booking_time')
        ->get()
        ->groupBy('booking_date')
        ->map(function($items){
            return $items->pluck('booking_time')->toArray();
        })
        ->toArray();

    $html = '';
    $events = [];
    $availableDates = [];

    foreach ($schedules as $s) {
        $slotStartH = date('H:i', strtotime($s->meeting_time));
        $slotStartDisplay = date('h:i A', strtotime($s->meeting_time));
        $slotEndDisplay = date('h:i A', strtotime($s->meeting_time_end));
        $slotDate = $s->meeting_date;

        $isBooked = false;
        if ($slotDate && isset($booked[$slotDate])) {
            $isBooked = in_array($slotStartH, $booked[$slotDate]);
        }

        $badgeClass = $isBooked ? 'booked' : 'available';
        $html .= '<span class="schedule-badge '.$badgeClass.'" data-start="'.$slotStartH.'" data-date="'.$slotDate.'" ';
        if ($isBooked) {
            $html .= 'style="cursor:not-allowed;" onclick="return false;"';
        }
        $html .= '>' . $slotStartDisplay . ' - ' . $slotEndDisplay . '</span>';

        if ($slotDate) {
            $events[] = [
                'title' => ($isBooked ? 'Booked' : 'Available'),
                'start' => $slotDate,
                'classNames' => [$isBooked ? 'booked' : 'available'],
                'display' => 'background',
                'backgroundColor' => $isBooked ? '#f0d9d9' : '#c8f7c5'
            ];
        }

        if ($slotDate && !$isBooked) {
            $availableDates[] = $slotDate;
        }
    }

    $availableDates = array_values(array_unique($availableDates));

    return response()->json([
        'html' => $html,
        'events' => $events,
        'availableDates' => $availableDates,
    ]);
}









    public function index()
    { 
        $page_data['user_details'] = User::find(auth()->user()->id);
        $view_path                 = 'frontend.' . get_frontend_settings('theme') . '.student.my_profile.index';
        return view($view_path, $page_data);
    }

    function child_details(){
       $page_data['user_details'] = User::find(auth()->user()->id);
        $view_path                 = 'frontend.' . get_frontend_settings('theme') . '.student.child.child_details';
        return view($view_path, $page_data);
    }

    function child_courses_details(){
    
        $page_data['my_courses'] = Enrollment::join('courses', 'enrollments.course_id', '=', 'courses.id')
            ->join('users', 'courses.user_id', '=', 'users.id')
            ->where('enrollments.user_id', auth()->user()->id)
            ->whereRaw('enrollments.id = (SELECT MAX(e.id) FROM enrollments e WHERE e.user_id = enrollments.user_id AND e.course_id = enrollments.course_id)')
            ->select('enrollments.*', 'courses.slug', 'courses.title', 'courses.thumbnail', 'users.name as user_name', 'users.photo as user_photo')
            ->paginate(6);

        $view_path = 'frontend.' . get_frontend_settings('theme') . '.student.child.courses';
        return view($view_path, $page_data);
    }
 
    public function update(Request $request, $user_id)
    {
        if ((int) $user_id !== auth()->id()) {
            abort(403);
        }

        $rules = [
            'name'  => 'required',
            'email' => 'required|email|unique:users,email,' . $user_id,
        ];
        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        $data['name']      = $request->name;
        $data['email']     = $request->email;
        $data['phone']     = $request->phone;
        $data['website']   = $request->website;
        $data['facebook']  = $request->facebook;
        $data['twitter']   = $request->twitter;
        $data['linkedin']  = $request->linkedin;
        $data['skills']    = $request->skills;
        $data['biography'] = $request->biography;

        User::where('id', $user_id)->update($data);
        Session::flash('success', get_phrase('Profile updated successfully.'));
        return redirect()->back();
    }

    public function update_profile_picture(Request $request)
    {
        $request->validate([
            'photo' => 'required|image|mimes:jpeg,png,jpg,webp,tiff|max:3072',
        ]);

        // process file
        $file      = $request->photo;
        $file_name = Str::random(20) . '.' . $file->extension();
        $path      = 'uploads/users/' . auth()->user()->role . '/' . $file_name;
        FileUploader::upload($file, $path, null, null, 300);

        User::where('id', auth()->user()->id)->update(['photo' => $path]);
        Session::flash('success', get_phrase('Profile picture updated.'));
        return redirect()->back();
    }
}
