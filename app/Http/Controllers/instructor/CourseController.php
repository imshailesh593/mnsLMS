<?php

namespace App\Http\Controllers\instructor;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Course;
use App\Models\FileUploader;
use App\Models\Section;
use App\Models\SeoField;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

use Illuminate\Support\Facades\Mail;
use App\Mail\AppointmentTeacherMail;
use App\Mail\AppointmentUserMail;

use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Yajra\DataTables\Facades\DataTables; 
use Auth;
use App\Models\Enrollment;
use App\Mail\CourseCreatedForReview;
use App\Mail\TicketReplyMail;
use App\Models\SupportTicket;
use App\Models\SupportTicketReply;
use App\Mail\UserTicketCreatedMail;
use App\Mail\AdminTicketCreatedMail;







class CourseController extends Controller
{
    
    
   
   public function course_video_upload(Request $request)
   {
       
       
    $request->validate([
        'preview' => 'required|mimes:mp4,mov,avi,webm|max:51200'
    ]);

    if ($request->hasFile('preview')) {

        $video = $request->file('preview');
        $fileName = Str::random(40) . '.' . $video->getClientOriginalExtension();

        $destinationPath = public_path('uploads/course-preview');
        
       

        // folder create if not exists
        if (!file_exists($destinationPath)) {
            mkdir($destinationPath, 0755, true);
        }

        $video->move($destinationPath, $fileName);

        return response()->json([
            'status' => true,
            'path'   => 'uploads/course-preview/' . $fileName,
            'url'    => asset('uploads/course-preview/' . $fileName)
        ]);
    }

    return response()->json(['status' => false], 500);
}

    
    
        
public function index2(Request $request)
{
    $tickets = SupportTicket::where('user_id', auth()->id())
        ->when($request->search, function ($q) use ($request) {
            $q->where(function ($sub) use ($request) {
                $sub->where('subject', 'like', '%'.$request->search.'%')
                    ->orWhere('email', 'like', '%'.$request->search.'%');
            });
        })
        ->latest()
        ->paginate(10);

    return view('instructor.support_tickets.index', compact('tickets'));
}



    public function create2()
    {
        return view('instructor.support_tickets.create');
    }

    public function store2(Request $request)
    {
        $request->validate([
            'name'=>'required',
            'email'=>'required|email',
            'subject'=>'required',
            'message'=>'required',
        ]);

        $ticket = SupportTicket::create([
            'name'    => $request->name,
            'email'   => $request->email,
            'subject' => $request->subject,
            'message' => $request->message,
            'user_id' => auth()->id(),
        ]);

        // 📧 Mail to User
        Mail::to($ticket->email)->send(new UserTicketCreatedMail($ticket));

        // 📧 Mail to Admin
        $adminEmail = config('mail.admin_email', env('ADMIN_EMAIL'));
        Mail::to($adminEmail)->send(new AdminTicketCreatedMail($ticket));

        return redirect()->route('instructor.support_tickets')->with('success','Ticket created');
    }
    
    

    public function edit2($id)
    {
        $ticket = SupportTicket::findOrFail($id);
        return view('instructor.support_tickets.edit', compact('ticket'));
    }

public function update2(Request $request, $id)
{
    $ticket = SupportTicket::findOrFail($id);

    // ✅ Validation
    $request->validate([
        'subject' => 'required|string|max:255',
        'message' => 'required|string',
    ]);

    // ✅ Update only editable fields
    $ticket->update([
        'subject' => $request->subject,
        'message' => $request->message,
    ]);

    return redirect()
        ->back()
        ->with('success', 'Ticket updated successfully');
}


    public function destroy2($id)
    {
        SupportTicket::where('id',$id)->delete();
        return back()->with('success','Ticket deleted');
    }
    
    
    
    public function reply2(Request $request)
    {
        $request->validate(['ticket_id' => 'required|integer|exists:support_tickets,id', 'message' => 'required|string|max:10000']);
        
    $reply = SupportTicketReply::create([
        'ticket_id' => $request->ticket_id,
        'sender' => 'instructor',
        'message' => $request->message
    ]);

    $ticket = SupportTicket::find($request->ticket_id);
    abort_unless($ticket, 404);

    Mail::to($ticket->email)->send(new TicketReplyMail($ticket,$reply));

    return response()->json(['status'=>true]);
    
   }
   
public function ajax2(Request $request)
{
    $tickets = SupportTicket::where('user_id', auth()->id())
        ->when($request->search, function ($q) use ($request) {
            $q->where(function ($sub) use ($request) {
                $sub->where('name', 'like', '%'.$request->search.'%')
                    ->orWhere('email', 'like', '%'.$request->search.'%')
                    ->orWhere('subject', 'like', '%'.$request->search.'%');
            });
        })
        ->when($request->status, function ($q) use ($request) {
            $q->where('status', $request->status);
        })
        ->latest()
        ->paginate(10);

    return view('instructor.support_tickets.table', compact('tickets'))->render();
}







        
public function index3(Request $request)
{
    $tickets = SupportTicket::where('user_id', auth()->id())
        ->when($request->search, function ($q) use ($request) {
            $q->where(function ($sub) use ($request) {
                $sub->where('subject', 'like', '%'.$request->search.'%')
                    ->orWhere('email', 'like', '%'.$request->search.'%');
            });
        })
        ->latest()
        ->paginate(10);
        
    $view_path = 'frontend.' . get_frontend_settings('theme') . '.student.support_tickets.index';    

    return view($view_path, compact('tickets'));
}



    public function create3()
    {
        $view_path = 'frontend.' . get_frontend_settings('theme') . '.student.support_tickets.create';  
        return view($view_path);
    }

    public function store3(Request $request)
    {
        $request->validate([
            'name'=>'required',
            'email'=>'required|email',
            'subject'=>'required',
            'message'=>'required',
        ]);

        $ticket = SupportTicket::create([
            'name'    => $request->name,
            'email'   => $request->email,
            'subject' => $request->subject,
            'message' => $request->message,
            'user_id' => auth()->id(),
        ]);

        // 📧 Mail to User
        Mail::to($ticket->email)->send(new UserTicketCreatedMail($ticket));

        // 📧 Mail to Admin
        $adminEmail = config('mail.admin_email', env('ADMIN_EMAIL'));
        Mail::to($adminEmail)->send(new AdminTicketCreatedMail($ticket));

        return redirect()->route('support_tickets')->with('success','Ticket created');
    }
    
    

    public function edit3($id)
    {
        $ticket = SupportTicket::where('user_id', auth()->id())->findOrFail($id);   // own tickets only
        $view_path = 'frontend.' . get_frontend_settings('theme') . '.student.support_tickets.edit';
        return view($view_path, compact('ticket'));
    }

public function update3(Request $request, $id)
{
    $ticket = SupportTicket::where('user_id', auth()->id())->findOrFail($id);

    // ✅ Validation
    $request->validate([
        'subject' => 'required|string|max:255',
        'message' => 'required|string',
    ]);

    // ✅ Update only editable fields
    $ticket->update([
        'subject' => $request->subject,
        'message' => $request->message,
    ]);

    return redirect()
        ->back()
        ->with('success', 'Ticket updated successfully');
}


    public function destroy3($id)
    {
        SupportTicket::where('id',$id)->where('user_id', auth()->id())->delete();
        return back()->with('success','Ticket deleted');
    }
    
    
    
    public function reply3(Request $request)
    {
        $request->validate(['ticket_id' => 'required|integer|exists:support_tickets,id', 'message' => 'required|string|max:10000']);
        
    $reply = SupportTicketReply::create([
        'ticket_id' => $request->ticket_id,
        'sender' => 'instructor',
        'message' => $request->message
    ]);

    $ticket = SupportTicket::find($request->ticket_id);
    abort_unless($ticket, 404);

    Mail::to($ticket->email)->send(new TicketReplyMail($ticket,$reply));

    return response()->json(['status'=>true]);
    
   }
   
public function ajax3(Request $request)
{
    $tickets = SupportTicket::where('user_id', auth()->id())
        ->when($request->search, function ($q) use ($request) {
            $q->where(function ($sub) use ($request) {
                $sub->where('name', 'like', '%'.$request->search.'%')
                    ->orWhere('email', 'like', '%'.$request->search.'%')
                    ->orWhere('subject', 'like', '%'.$request->search.'%');
            });
        })
        ->when($request->status, function ($q) use ($request) {
            $q->where('status', $request->status);
        })
        ->latest()
        ->paginate(10);

    $view_path = 'frontend.' . get_frontend_settings('theme') . '.student.support_tickets.table';
    return view($view_path, compact('tickets'))->render();
}

















    


     function batches(Request $req){
        return view('instructor.batches.index');
    }

    function batches_create(Request $req){
        return view('instructor.batches.create');
    }
    
    
    
       
    function enroll_history_teachers_edit($id){
        return view('instructor.enroll.teacher_enroll_edit', ['id' => $id]);
    }
    
    
    public function getCourseDetails(Request $request)
{
    $course = DB::table('courses')
        ->where('id', $request->course_id)
        ->first();

    if ($course) {
        // Filter batches jo isi course se linked ho
        $batches = DB::table('batches')
            ->where('course_id', $course->id)
            ->select('id', 'slug', 'batch')
            ->orderBy('id', 'desc')
            ->get();

        return response()->json([
            'success'  => true,
            'level'    => $course->level,
            'language' => $course->language,
            'batches'  => $batches
        ]);
    }

    return response()->json(['success' => false, 'message' => 'Course not found']);
}




public function teachers_update(Request $request)
{
    // return 'hi';
    // 🔹 Validation
    $request->validate([
        'id'        => 'required|numeric',   // <- current record ID
        // 'user_id'   => 'required|array',
        // 'batch_id'  => 'required|array',
        'days'      => 'required|numeric',
        'level'     => 'nullable|string',
        'language'  => 'nullable|string',
    ]);

    foreach ($request->user_id as $userId) {
        foreach ($request->batch_id as $batchId) {

            // 🔹 Update record by `id`
            DB::table('enrollments2s')
                ->where('id', $request->id)
                ->update([
                    'user_id'    => $userId,
                    'slug'   => $batchId,
                    'course_id'   => $request->course_id,
                    'days'       => $request->days,
                    'level'      => $request->level,
                    'language'   => $request->language,
                    'entry_date' => time(),
                ]);
        }
    }

    Session::flash('success', get_phrase('Teacher updated successfully'));
    return redirect()->route('instructor.batches');
}



    



public function enrolled_students_old(Request $request)
{
    $instructor_id = auth()->user()->id;

    // Date range filter
    if ($request->eDateRange) {
        $date = explode('-', $request->eDateRange);
        $start_date = strtotime(trim($date[0]) . ' 00:00:00');
        $end_date   = strtotime(trim($date[1]) . ' 23:59:59');
    } else {
        $start_date = strtotime('first day of this month');
        $end_date   = strtotime('last day of this month');
    }

    /**
     * STEP 1:
     * Instructor ke assigned schedule details (course_id, level, language, batch)
     * ye enrollments2s table me stored hain (teacher-side table)
     */
    $teacher_assignments = DB::table('enrollments2s')
        ->where('user_id', $instructor_id)
        ->select('course_id', 'level', 'language', 'slug')
        ->get();

    if ($teacher_assignments->isEmpty()) {
        // agar koi assignment hi nahi mila, empty return karo
        return view('admin.enroll.enrolled_students', [
            'enroll_history' => collect([]),
            'start_date' => $start_date,
            'end_date' => $end_date
        ]);
    }

    /**
     * STEP 2:
     * students ke enrollments table me match karna
     * unhi rows ko dikhana jinke course_id, level, language, batch_id
     * teacher ke kisi assignment ke saath match karte hain
     */
    $query = DB::table('enrollments')
        // ->whereBetween('entry_date', [$start_date, $end_date])
        ->where(function ($q) use ($teacher_assignments) {
            foreach ($teacher_assignments as $assign) {
                $q->orWhere(function ($inner) use ($assign) {
                    $inner->where('course_id', $assign->course_id)
                          ->where('level', $assign->level)
                          ->where('language', $assign->language)
                          ->where('slug', $assign->slug);
                });
            }
        });

    $enroll_history = $query->paginate(10)->appends(request()->query());

    return view('admin.enroll.enrolled_students', [
        'enroll_history' => $enroll_history,
        'start_date' => $start_date,
        'end_date' => $end_date
    ]);
}



public function enrolled_students(Request $request)
{
    $courses = DB::table('courses')->get();
    $batches = DB::table('batches')->get();

    $enroll_history = $this->filterEnrollments($request);

    return view('admin.enroll.enrolled_students', compact('enroll_history', 'courses', 'batches'));
}

public function enrolled_students_ajax(Request $request)
{
    $enroll_history = $this->filterEnrollments($request);
    return view('admin.enroll.enrolled_student_table', compact('enroll_history'))->render();
}






private function filterEnrollments($request)
{
    $query = DB::table('enrollments')
        ->join('courses', 'enrollments.course_id', '=', 'courses.id')
        ->select('enrollments.*', 'courses.title');

    // Filters
    if ($request->course_id) {
        $query->where('enrollments.course_id', $request->course_id);
    }
    if ($request->level) {
        $query->where('enrollments.level', $request->level);
    }
    if ($request->language) {
        $query->where('enrollments.language', $request->language);
    }
    if ($request->batch_id) {
        $query->where('enrollments.slug', $request->batch_id);
    }

    // ⚠️ Removed date filter — no whereBetween condition now

    // Filter: only show students matching the teacher’s course, level, language, and batch
    $teacherEnrolls = DB::table('enrollments2s')
        ->where('user_id', auth()->id())
        ->select('course_id', 'level', 'language', 'slug')
        ->get();

    if ($teacherEnrolls->count() > 0) {
        $query->where(function ($q) use ($teacherEnrolls) {
            foreach ($teacherEnrolls as $en) {
                $q->orWhere(function ($sub) use ($en) {
                    $sub->where('enrollments.course_id', $en->course_id)
                        ->where('enrollments.level', $en->level)
                        ->where('enrollments.language', $en->language)
                        ->where('enrollments.slug', $en->slug);
                });
            }
        });
    } else {
        $query->whereRaw('1=0'); // show nothing if teacher has no enrollments
    }

    return $query->paginate(10);
}



    
    
    
    

    function batches_store(Request $req){

        $title = $req->title;
        $no_of_students = $req->no_of_students;
        $course_id = $req->course_id;
        $start = $req->start;
        $end = $req->end;

        $validated = $req->validate([
          'title'=>'required',
          'no_of_students'=>'required',
          'course_id' => 'required',
          'start' => 'required',
          'end' => 'required',
        ]);

        // $query = DB::table('batches')->insert([
        //   'batch' => $title,
        //   'number_od_students' => $no_of_students,
        //   'course_id' => $course_id,
        //   'start' => $start,
        //   'end' => $end,
        // ]);
        
        foreach ($req->course_id as $courseId) {
        DB::table('batches')->insert([
            'batch' => $title,
            'number_od_students' => $no_of_students, // same column name as in DB
            'course_id' => $courseId,
            'start' => $start,
            'end' => $end,
            'created_at' => now(),
            'slug' => $req->slug,
            'language' => $req->language,
            'level' => $req->level,
        ]);
    }
        
         $url = url('/').'/instructor/batches';
        
        if(auth()->user()->role == 'admin'){
             $url = url('/').'/admin/batches';
        }

        return redirect($url)->with('msg','Your data has been saved!');

    }

    function batches_edit(Request $req, $id){
        abort_unless(is_numeric($id) && \DB::table('batches')->where('id', $id)->exists(), 404);
        return view('instructor.batches.edit', ['id' => $id]);
    }

    function batches_update(Request $req){
        $id = $req->id;
        $title = $req->title;
        $no_of_students = $req->no_of_students;
        
        $course_id = $req->course_id;
        $start = $req->start;
        $end = $req->end;

        $validated = $req->validate([
          'title'=>'required',
          'no_of_students'=>'required',
        ]);

        $query = DB::table('batches')->where('id', $id)->update([
           'batch' => $title,
           'number_od_students' => $no_of_students,
           'course_id' => $course_id,
           'start' => $start,
           'end' => $end,
           
            'language' => $req->language,
            'level' => $req->level,
        ]);

        return back()->with('msg','Your data has been saved!');
    }

    function batches_delete(Request $req, $id){
        
        $query = DB::table('batches')->where('id', $id)->delete();
        return back()->with('msg','Your data has been deleted!');
    }




    // Classes


    function classes(Request $req){
        return view('instructor.classes.index');
    }

    function classes_create(Request $req){
        return view('instructor.classes.create');
    }

    function classes_store(Request $req){

        $title = $req->title;
        $no_of_students = $req->no_of_students;
        $course_id = $req->course_id;
        $start = $req->start;
        $end = $req->end;

        $validated = $req->validate([
          'title'=>'required',
          'no_of_students'=>'required',
          'course_id' => 'required',
          'start' => 'required',
          'end' => 'required',
        ]);

        $query = DB::table('classes')->insert([
           'class' => $title,
           'number_od_students' => $no_of_students,
           'course_id' => $course_id,
           'start' => $start,
           'end' => $end,
        ]);

        $url = url('/').'/instructor/classes';

        return redirect($url)->with('msg','Your data has been saved!');

    }

    function classes_edit(Request $req, $id){
        abort_unless(is_numeric($id) && \DB::table('batches')->where('id', $id)->exists(), 404);
        return view('instructor.classes.edit', ['id' => $id]);
    }

    function classes_update(Request $req){
        $id = $req->id;
        $title = $req->title;
        $no_of_students = $req->no_of_students;
        
        $course_id = $req->course_id;
        $start = $req->start;
        $end = $req->end;

        $validated = $req->validate([
          'title'=>'required',
          'no_of_students'=>'required',
        ]);

        $query = DB::table('classes')->where('id', $id)->update([
           'batch' => $title,
           'number_od_students' => $no_of_students,
           'course_id' => $course_id,
           'start' => $start,
           'end' => $end,
        ]);

        return back()->with('msg','Your data has been saved!');
    }

    function classes_delete(Request $req, $id){
        
        $query = DB::table('classes')->where('id', $id)->delete();
        return back()->with('msg','Your data has been deleted!');
    }





    
    // schedule

    function manage_schedule(Request $req)
    {
        return view('instructor.appointments.manage_schedule');
    }

    function create_schedule(){
        return view('instructor.appointments.create_schedule');
    }
    
    function teacher_editrecord_schedule($id){
        
          $schedules = DB::table('schedules')
        ->where('id', $id)
        ->get();

        
        return view('instructor.appointments.teacher_edit_schedule', compact('schedules'));
    }
    
    
    function teacher_create_schedule(Request $req)
    {
        return view('instructor.appointments.teacher_create_schedule');
    }

    function teacher_manage_schedule(){
        return view('instructor.appointments.teacher_manage_schedule');
    }
    
    
    
    
    

    function teacher_schedule_store(Request $req){
        $req->validate(['title' => 'required|string|max:255', 'wise' => 'required|string|max:50', 'mdays' => 'nullable|string|max:255',
            'meeting_date' => 'nullable|date', 'meeting_time' => 'nullable|string|max:20', 'meeting_time_end' => 'nullable|string|max:20']);
        $title = $req->title;
        $wise = $req->wise;
        $mdays = $req->mdays;
        $meeting_date = $req->meeting_date;
        $meeting_time = $req->meeting_time;
        $meeting_time_end = $req->meeting_time_end;

        DB::table('teachers_schedule')->insert([
            'title' => $title,
            'wise' => $wise,
            'teachers_id' => auth()->user()->id,
            'date' => $meeting_date,
            'days' => $mdays,
            'start_time' => $meeting_time,
            'end_time' => $meeting_time_end,
        ]);

        return back()->with('msg', 'Data Saved Successfully');
    }
    
    
    
    function teacher_schedule_updaterecord_old(Request $req){
        $title = $req->title;
        $wise = $req->wise;
        $mdays = $req->mdays;
        $id = $req->id;
        $meeting_date = $req->meeting_date;
        $meeting_time = $req->meeting_time;
        $meeting_time_end = $req->meeting_time_end;
        
        // die();

        DB::table('schedules')->where('id', $id)->update([
            'title' => $title,
            'wise' => $wise,
            'teachers_id' => auth()->user()->id,
            'date' => $meeting_date,
            'days' => $mdays,
            'start_time' => $meeting_time,
            'end_time' => $meeting_time_end,
        ]);

        return back()->with('msg', 'Data Saved Successfully');
    }
    
    
    
  public function teacher_schedule_updaterecord(Request $request)
    {
        
        try {

            // Validation
            $request->validate([
                'title' => 'required|string|max:255',
                'wise' => 'required|string|in:date_wise,day_wise,weekly',
                'meeting_time' => 'required',
                'meeting_time_end' => 'required',
            ]);
            
            // echo "<pre>";
            // print_r($request);

            // Common data
            $teacher_id = Auth::id();
            $title = $request->title;
            $wise = $request->wise;
            // die();
            $id = $request->sid;
            // die();
            $meeting_time = $request->meeting_time;
            $meeting_time_end = $request->meeting_time_end;
            $created_at = now();
            
            

            // Insert logic based on schedule type
            if ($wise == 'date_wise') {
                if (empty($request->meeting_date)) {
                    return response()->json(['error' => 'Please select a meeting date.']);
                }

                DB::table('schedules')->where('id', $id)->update([
                    'teacher_id' => $teacher_id,
                    'title' => $title,
                    'schedule_type' => $wise,
                    'meeting_date' => $request->meeting_date,
                    'meeting_time' => $meeting_time,
                    'meeting_time_end' => $meeting_time_end,
                    'created_at' => $created_at,
                ]);

                return response()->json(['success' => 'Date-wise schedule created successfully.']);

            } elseif ($wise == 'day_wise' || $wise == 'weekly') {

                if (empty($request->mdays)) {
                    return response()->json(['error' => 'Please select one or more days.']);
                }

                // Multiple days handle (comma-separated string)
                $days = explode(',', $request->mdays);

                foreach ($days as $day) {
                    DB::table('schedules')->where('id', $id)->update([
                        'teacher_id' => $teacher_id,
                        'title' => $title,
                        'schedule_type' => $wise,
                        'day' => trim($day),
                        'meeting_time' => $meeting_time,
                        'meeting_time_end' => $meeting_time_end,
                        'created_at' => $created_at,
                    ]);
                }

                return response()->json(['success' => ucfirst($wise).' schedule created successfully.']);

            } else {
                return response()->json(['error' => 'Invalid schedule type.']);
            }

        } catch (\Exception $e) {
            return response()->json(['error' => 'Something went wrong: '.$e->getMessage()]);
        }
    }


    
    


    /**
     * Handle the AJAX request to save the schedule using Query Builder.
     */
    public function saveSchedule_old(Request $request)
    {
        // Validate the incoming request
        $validated = $request->validate([
            'teacher_id' => 'required|exists:users,id', // Validate teacher exists
            'title' => 'required|string|max:255',       // Title is required
            'wise' => 'required|in:date_wise,day_wise,weekly', // Schedule type
            'meeting_time' => 'required|date_format:H:i', // Valid time format
            'meeting_time_end' => 'required|date_format:H:i', // Valid end time format
            'meeting_date' => 'nullable|date', // Valid date for date-wise
            'mdays' => 'nullable|array',  // Days array for weekly
        ]);

        try {
            // Prepare the schedule data
            $scheduleData = [
                'teacher_id' => $request->teacher_id,
                'title' => $request->title,
                'meeting_time' => $request->meeting_time,
                'meeting_time_end' => $request->meeting_time_end,
                'meeting_date' => $request->meeting_date ? Carbon::parse($request->meeting_date)->format('Y-m-d') : null,
                'created_at' => now(),
                'updated_at' => now(),
            ];

            // Handling day-wise schedule
            if ($request->wise == 'day_wise') {
                $scheduleData['schedule_type'] = 'day_wise';
                $scheduleData['day'] = json_encode($request->mdays); // Store selected day(s) as a JSON array
                $this->saveScheduleToDatabase($scheduleData);

            }
            // Handling date-wise schedule
            elseif ($request->wise == 'date_wise') {
                $scheduleData['schedule_type'] = 'date_wise';
                $scheduleData['day'] = null; // No need for day in date-wise
                $this->saveScheduleToDatabase($scheduleData);
            }
            // Handling weekly schedule
            elseif ($request->wise == 'weekly') {
                $scheduleData['schedule_type'] = 'weekly';
                $scheduleData['day'] = json_encode($request->mdays); // Store selected weekly days (array) as JSON
                $this->saveScheduleToDatabase($scheduleData);
            }

            return response()->json(['success' => 'Schedule saved successfully!']);
        } catch (\Exception $e) {
            return response()->json(['error' => 'An error occurred: ' . $e->getMessage()]);
        }
    }

    /**
     * Save the schedule data to the database using Query Builder.
     */
    private function saveScheduleToDatabase($scheduleData)
    {
        // Insert the data using the Query Builder
        DB::table('schedules')->insert($scheduleData);
    }
    
    
    
    
    public function getExistingSchedules(Request $request)
{
    $teacher_id = Auth::id();
    $wise = $request->wise;
    $schedules = [];

    if ($wise === 'date_wise' && $request->date) {
        $schedules = DB::table('schedules')
            ->where('teacher_id', $teacher_id)
            ->whereDate('meeting_date', $request->date)
            ->get();
    } elseif (($wise === 'day_wise' || $wise === 'weekly') && $request->days) {
        $days = explode(',', $request->days);
        $schedules = DB::table('schedules')
            ->where('teacher_id', $teacher_id)
            ->whereIn('day', $days)
            ->get();
    }

    if (empty($schedules) || (is_object($schedules) && $schedules->isEmpty())) {
        return response()->json(['html' => '']);
    }

    // Build HTML list
    $html = '<ul class="mb-0">';
    foreach ($schedules as $sch) {
        $start = date('h:i A', strtotime($sch->meeting_time));
        $end = date('h:i A', strtotime($sch->meeting_time_end));
        $html .= "<li><strong>{$sch->title}</strong> — {$start} to {$end}</li>";
    }
    $html .= '</ul>';

    return response()->json(['html' => $html]);
}


    public function getCalendarSchedules()
    {
        $teacher_id = Auth::id();

        $schedules = DB::table('schedules')
            ->where('teacher_id', $teacher_id)
            ->whereNotNull('meeting_date')
            ->select('title', 'meeting_date as start')
            ->get();

        return response()->json($schedules);
    }
    
    
    

    /**
     * Save instructor schedule (AJAX)
     */
    public function saveSchedule(Request $request)
    {
        try {

            // Validation
            $request->validate([
                'title' => 'required|string|max:255',
                'wise' => 'required|string|in:date_wise,day_wise,weekly',
                'meeting_time' => 'required',
                'meeting_time_end' => 'required',
            ]);

            // Common data
            $teacher_id = Auth::id();
            $title = $request->title;
            $wise = $request->wise;
            $meeting_time = $request->meeting_time;
            $meeting_time_end = $request->meeting_time_end;
            $created_at = now();

            // Insert logic based on schedule type
            if ($wise == 'date_wise') {
                if (empty($request->meeting_date)) {
                    return response()->json(['error' => 'Please select a meeting date.']);
                }

                DB::table('schedules')->insert([
                    'teacher_id' => $teacher_id,
                    'title' => $title,
                    'schedule_type' => $wise,
                    'meeting_date' => $request->meeting_date,
                    'meeting_time' => $meeting_time,
                    'meeting_time_end' => $meeting_time_end,
                    'created_at' => $created_at,
                ]);

                return response()->json(['success' => 'Date-wise schedule created successfully.']);

            } elseif ($wise == 'day_wise' || $wise == 'weekly') {

                if (empty($request->mdays)) {
                    return response()->json(['error' => 'Please select one or more days.']);
                }

                // Multiple days handle (comma-separated string)
                $days = explode(',', $request->mdays);

                foreach ($days as $day) {
                    DB::table('schedules')->insert([
                        'teacher_id' => $teacher_id,
                        'title' => $title,
                        'schedule_type' => $wise,
                        'day' => trim($day),
                        'meeting_time' => $meeting_time,
                        'meeting_time_end' => $meeting_time_end,
                        'created_at' => $created_at,
                    ]);
                }

                return response()->json(['success' => ucfirst($wise).' schedule created successfully.']);

            } else {
                return response()->json(['error' => 'Invalid schedule type.']);
            }

        } catch (\Exception $e) {
            return response()->json(['error' => 'Something went wrong: '.$e->getMessage()]);
        }
    }






    // Appointment

    function appointments_old(Request $req){
        return view('instructor.appointments.index');
    }
    
    
public function appointments()
{
    $schedules = DB::table('schedules')
        ->where('teacher_id', auth()->id())
        ->orderBy('id', 'desc')
        ->paginate(10);

    return view('instructor.appointments.index', compact('schedules'));
}


    function appointments_create(Request $req){
        return view('instructor.appointments.create');
    }

    function appointments_store(Request $req){


    }

    function check_availibility_old(Request $req){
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



public function filterSchedules(Request $request)
{
    $query = DB::table('schedules')
        ->where('teacher_id', auth()->id());

    if($request->search){
        $query->where('title', 'like', '%'.$request->search.'%');
    }

    if($request->status){
        $query->where('schedule_type', $request->status);
    }

    if($request->date){
        $query->where('meeting_date', $request->date);
    }

    $schedules = $query->orderBy('id', 'desc')->paginate(10);

    return view('instructor.appointments.schedules_table', compact('schedules'))->render();
}





    function check_availibility(Request $req){
        // $meeting_time = $req->meeting_time;

        // $count = DB::table('appointments')->where('teachers', $req->teacher)
        // ->where('booking_date', $req->meeting_date)
        // ->whereTime('booking_time','<=', $req->meeting_time)
        // ->whereTime('booking_time_end', '>=', $req->meeting_time_end)
        // ->count();

        // if($count > 0){
        //     echo '<span style="color:red">This schedule is unavailable. You can book other schudule.</span>';
        // }
        // else{
        //     echo '<span style="color:green">This schedule is available</span>';
        // }
        
        
        // Start time from request
    $meeting_start = Carbon::parse($req->meeting_time);
    // End time = start + 30 minutes
    $meeting_end = $meeting_start->copy()->addMinutes(30);

    // Check if any appointment overlaps with this 30 min slot
    $count = DB::table('appointments')
        ->where('teachers', $req->teacher)
        ->where('booking_date', $req->meeting_date)
        ->where(function($query) use ($meeting_start, $meeting_end) {
            $query->whereBetween('booking_time', [$meeting_start, $meeting_end])
                  ->orWhereBetween('booking_time_end', [$meeting_start, $meeting_end])
                  ->orWhere(function($q) use ($meeting_start, $meeting_end) {
                      $q->where('booking_time', '<=', $meeting_start)
                        ->where('booking_time_end', '>=', $meeting_end);
                  });
        })
        ->count();

    if($count > 0){
        echo '<span style="color:red">This 30 minute slot is unavailable. Please choose another.</span>';
    } else {
        echo '<span style="color:green">This slot is available.</span>';
    }
        
        
    }
    
    






    function appointments_edit(Request $req, $id){
        abort_unless(is_numeric($id) && \DB::table('appointments')->where('id', $id)->exists(), 404);
        return view('instructor.appointments.edit', ['id' => $id]);
    }

    function appointments_reject(Request $req, $id){

        DB::table('appointments')->where('id', $id)->update([
            'status' => 4,
        ]);
        return back()->with('msg', 'Appointment Rejected Successfully');
    }

    function appointments_approved($id){

        DB::table('appointments')->where('id', $id)->update([
            'status' => 3,
        ]);
        return back()->with('msg', 'Appointment Approved Successfully');
    }


    function appointments_update(Request $req){
        
        $meeting_time_end = $req->meeting_time_end;
        $id = $req->id;

        // $count = DB::table('appointments')->where('teachers', $req->teacher)
        // ->where('booking_date', $req->meeting_date)
        // ->whereTime('booking_time','<=', $req->meeting_time)
        // ->whereTime('booking_time_end', '>=', $meeting_time_end)
        // ->where('user_id', '!=', auth()->user()->id)
        // ->count();

        // if($count){
        //     return back()->with('msg2', 'This schedule is already booked ! KIndly choose other time slot');
        // }

        DB::table('appointments')->where('id', $id)->update([
            'reason' => $req->reason,
            'teachers' => $req->teacher,
            'booking_date' => $req->meeting_date,
            'booking_time' => $req->meeting_time,
            'booking_time_end' => $req->meeting_time_end,
            'status' => 3,
            'user_id' => auth()->user()->id,
        ]);

        return back()->with('msg', 'Appointment Updated successfully');

    }





    function appointments_delete(Request $req, $id){
        
        $query = DB::table('appointments')->where('id', $id)->delete();
        return back()->with('msg','Your data has been deleted!');
    }
    
    function teacher_deleterecord_schedule($id){
        $query = DB::table('schedules')->where('id', $id)->delete();
        return back()->with('msg','Your data has been deleted!');
        
    }
    
    

    function appointment_store_old(Request $req){
        $req->validate([
           'meeting_time' => 'required',
           'meeting_date' => 'required',
           'teacher' => 'required',
        ]);

        $meeting_time_end = $req->meeting_time_end;

        $count = DB::table('appointments')->where('teachers', $req->teacher)
        ->where('booking_date', $req->meeting_date)
        ->whereTime('booking_time','<=', $req->meeting_time)
        ->whereTime('booking_time_end', '>=', $meeting_time_end)
        ->count();

        if($count){
            return back()->with('msg2', 'This schedule is already booked ! KIndly choose other time slot');
        }

        DB::table('appointments')->insert([
            'reason' => $req->reason,
            'teachers' => $req->teacher,
            'booking_date' => $req->meeting_date,
            'booking_time' => $req->meeting_time,
            'booking_time_end' => $req->meeting_time_end,
            'status' => 1,
            'user_id' => auth()->user()->id,
        ]);

        return back()->with('msg', 'Appointment booked successfully');
    }
    
    
    
    
    public function appointment_store(Request $req)
{
    $req->validate([
       'meeting_time' => 'required',
       'meeting_date' => 'required',
       'teacher' => 'required',
    ]);

    // Convert meeting_time to Carbon instance
    $meeting_time = Carbon::parse($req->meeting_time);

    // Auto calculate meeting end time (30 mins later)
    $meeting_time_end = $meeting_time->copy()->addMinutes(30)->format('H:i:s');

    // Check overlapping booking
    $count = DB::table('appointments')
        ->where('teachers', $req->teacher)
        ->where('booking_date', $req->meeting_date)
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

    // Save appointment
    $appointment_id = DB::table('appointments')->insertGetId([
        'reason' => $req->reason,
        'teachers' => $req->teacher,
        'booking_date' => $req->meeting_date,
        'booking_time' => $meeting_time->format('H:i:s'),
        'booking_time_end' => $meeting_time_end,
        'status' => 1,
        'user_id' => $user->id,
        'created_at' => now(),
        // 'updated_at' => now(),
    ]);

    // Appointment data object for email
    $appointment = (object) [
        'user_name' => $user->name,
        'teacher_name' => $teacher->name ?? 'N/A',
        'reason' => $req->reason,
        'meeting_date' => $req->meeting_date,
        'meeting_time' => $meeting_time->format('H:i'),
        'meeting_time_end' => Carbon::parse($meeting_time_end)->format('H:i'),
    ];

    // Send mail to teacher
    if (!empty($teacher->email)) {
        Mail::to($teacher->email)->send(new AppointmentTeacherMail($appointment));
    }

    // Send thank-you mail to user
    Mail::to($user->email)->send(new AppointmentUserMail($appointment));

    return back()->with('msg', 'Appointment booked successfully! Emails sent.');
}





    
    // meetings

    function start_meeting($id){
        echo $id;
    }

    function manage_meetings(){
        return view('instructor.meetings.index');
    }

    function meetings_create(){
        return view('instructor.meetings.create');
    }

    function meetings_store(Request $req){
        $req->validate(['title' => 'required|string|max:255', 'meeting_date' => 'required|date', 'meeting_start' => 'required|string|max:20',
            'meeting_end' => 'required|string|max:20', 'course_id' => 'nullable|integer']);

        $meeting_date = $req->meeting_date;
        $title = $req->title;
        $teacher_id = $req->teacher_id;
        $meeting_start = $req->meeting_start;
        $meeting_end = $req->meeting_end;
        $course_id = $req->course_id;

        $count = DB::table('meetings')->where('teachers_id', auth()->user()->id)
        ->where('meeting_date', $req->meeting_date)
        ->whereTime('meeting_start','<=', $meeting_start)
        ->whereTime('meeting_end', '>=', $meeting_end)
        ->count();

        if($count){
            return back()->with('msg2', 'This schedule is already booked ! Kindly choose other time slot');
        }

        DB::table('meetings')->insert([
            'title' => $title,
            'meeting_date' => $meeting_date,
            'teachers_id' => auth()->user()->id,
            'meeting_start' => $meeting_start,
            'course_id' => $course_id,
            'meeting_end' => $meeting_end,
        ]);

        return back()->with('msg', 'Data Saved Successfully');
    }

    function meetings_edit($id){
        abort_unless(is_numeric($id) && \DB::table('meetings')->where('id', $id)->exists(), 404);
        return view('instructor.meetings.edit', ['id' => $id]);
    }



    function meetings_update(Request $req){

        $meeting_date = $req->meeting_date;
        $title = $req->title;
        $teacher_id = $req->teacher_id;
        $meeting_start = $req->meeting_start;
        $meeting_end = $req->meeting_end;
        $course_id = $req->course_id;
        $id = $req->id;

        DB::table('meetings')->where('id', $id)->update([
            'title' => $title,
            'meeting_date' => $meeting_date,
            'teachers_id' => auth()->user()->id,
            'meeting_start' => $meeting_start,
            'course_id' => $course_id,
            'meeting_end' => $meeting_end,
        ]);

        return back()->with('msg', 'Data Saved Successfully');
    }


    function meetings_delete($id){
        
        DB::table('meetings')->where('id', $id)->delete();

        return back()->with('msg', 'Data Deleted Successfully');
    } 





    public function index(Request $request)
    {
        $category   = 'all';
        $status     = 'all';
        $instructor = 'all';
        $price      = 'all';

        $query = Course::where('user_id', '!=', 0);
            // where('user_id', auth()->user()->id);

        if (isset($request->category) && $request->category != '' && $request->category != 'all') {

            $category_details = Category::where('slug', $request->category)->first();
            if ($category_details->parent_id == 0) {
                $sub_cat_id              = Category::where('parent_id', $category_details->id)->pluck('id');
                $query                   = $query->whereIn('category_id', $sub_cat_id->toArray());
                $page_data['parent_cat'] = $request->category;
            } else {
                $page_data['child_cat'] = $request->category;
                $query                  = $query->where('category_id', $category_details->id);
            }
        }

        // search filter
        if (isset($_GET['search']) && $_GET['search'] != '') {
            $query = $query->where('title', 'LIKE', '%' . $_GET['search'] . '%');
        }

        // selected price
        if (isset($_GET['price']) && $_GET['price'] != '' && $_GET['price'] != 'all') {
            $search_price = 2;
            if ($_GET['price'] == 'free') {
                $search_price = 0;
            } elseif ($_GET['price'] == 'paid') {
                $search_price = 1;
            }
            $query = $query->where('is_paid', $search_price);
            $price = $_GET['price'];
        }
        // selected instructor
        if (isset($_GET['instructor']) && $_GET['instructor'] != '' && $_GET['instructor'] != 'all') {
            $query      = $query->where('user_id', $_GET['instructor']);
            $instructor = $_GET['instructor'];
        }

        // status filter
        if (isset($_GET['status']) && $_GET['status'] != '' && $_GET['status'] != 'all') {

            if ($_GET['status'] == 'active') {
                $search_status = 'active';
                $query         = $query->where('status', $search_status);
            } elseif ($_GET['status'] == 'inactive') {
                $search_status = 'inactive';
                $query         = $query->where('status', $search_status);
            } elseif ($_GET['status'] == 'pending') {
                $search_status = 'pending';
                $query         = $query->where('status', $search_status);
            } elseif ($_GET['status'] == 'private') {
                $search_status = 'private';
                $query         = $query->where('status', $search_status);
            } elseif ($_GET['status'] == 'upcoming') {
                $search_status = 'upcoming';
                $query         = $query->where('status', $search_status);
            } elseif ($_GET['status'] == 'draft') {
                $search_status = 'draft';
                $query         = $query->where('status', $search_status);
            }
            $status = $_GET['status'];
        }
        $page_data['status']           = $status;
        $page_data['instructor']       = $instructor;
        $page_data['price']            = $price;
        $page_data['courses']          = $query->paginate(20)->appends(request()->query());
        $page_data['pending_courses']  = Course::where('user_id', auth()->user()->id)->where('status', 'pending')->count();
        $page_data['active_courses']   = Course::where('user_id', auth()->user()->id)->where('status', 'active')->count();
        $page_data['upcoming_courses'] = Course::where('user_id', auth()->user()->id)->where('status', 'upcoming')->count();
        $page_data['paid_courses']     = Course::where('user_id', auth()->user()->id)->where('is_paid', 1)->count();
        $page_data['free_courses']     = Course::where('user_id', auth()->user()->id)->where('is_paid', 0)->count();

        return view('instructor.course.index', $page_data);
    }

    public function create()
    {
        return view('instructor.course.create');
    }

  
  
  
  
  
  
  
    public function store(Request $request)
    {
        $rules = [
            'title'            => 'required|max:255',
            'category_id'      => 'required|numeric|min:1',
            'course_type'      => 'required|in:general,scorm',
            'level'            => 'required|in:everyone,beginner,intermediate,advanced',
            'language'         => 'required',
            'is_paid'          => Rule::in(['0', '1']),
            'price'            => 'required_if:is_paid,1|min:1|nullable|numeric',
            'discount_flag'    => Rule::in(['', '1']),
            'discounted_price' => 'required_if:discount_flag,1|min:1|nullable|numeric',
            'requirements'     => 'array',
            'outcomes'         => 'array',
            'faqs'             => 'array',
            'instructors'      => 'required|array|min:1',
        ];
        
        

        //For ajax form submission
        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            //return form validation error as json formate for ajaxForm submission
            return json_encode(array('validationError' => $validator->getMessageBag()->toArray()));
        }
        //for normal form submission

        $data['title']            = $request->title;
        $data['slug']             = slugify($request->title);
        $data['user_id']          = auth()->user()->id;
        $data['category_id']      = $request->category_id;
        $data['course_type']      = $request->course_type;
        $data['status']           = 'pending';
        $data['level']            = $request->level;
        $data['language']         = strtolower($request->language);
        $data['is_paid']          = $request->is_paid;
        $data['price']            = $request->price;
        $data['discount_flag']    = $request->discount_flag;
        $data['discounted_price'] = $request->discounted_price;
        
        

        $data['enable_drip_content']   = $request->enable_drip_content;
        
        


        $drip_content_settings = '{"lesson_completion_role":"percentage","minimum_duration":15,"minimum_percentage":"30","locked_lesson_message":"&lt;h3 xss=&quot;removed&quot; style=&quot;text-align: center; &quot;&gt;&lt;span xss=&quot;removed&quot;&gt;&lt;strong&gt;Permission denied!&lt;\/strong&gt;&lt;\/span&gt;&lt;\/h3&gt;&lt;p xss=&quot;removed&quot; style=&quot;text-align: center; &quot;&gt;&lt;span xss=&quot;removed&quot;&gt;This course supports drip content, so you must complete the previous lessons.&lt;\/span&gt;&lt;\/p&gt;"}';

        $data['drip_content_settings'] = $drip_content_settings;

        $meta_keywords     = '';
        $meta_keywords_arr = json_decode($request->meta_keywords, true);
        if (is_array($meta_keywords_arr)) {
            foreach ($meta_keywords_arr as $key => $keyword) {
                if ($key > 0) {
                    $meta_keywords .= ',' . $keyword['value'];
                } else {
                    $meta_keywords .= $keyword['value'];
                }
            }
        }
        $data['meta_keywords']    = $meta_keywords;
        $data['meta_description'] = $request->meta_description;

        $data['short_description'] = $request->short_description;
        $data['description']       = $request->description;
        
        

        //Remove empty value by using array filter function
        if (isset($request->requirements) && $request->requirements != '') {

            $data['requirements'] = json_encode(array_filter($request->requirements, fn ($value) => !is_null($value) && $value !== ''));
        }
        if (isset($request->outcomes) && $request->outcomes != '') {

            $data['outcomes'] = json_encode(array_filter($request->outcomes, fn ($value) => !is_null($value) && $value !== ''));
        }

        if (isset($request->faq_title) && $request->faq_title != '') {

            $faqs = [];
            foreach ($request->faq_title as $key => $title) {
                if ($title != '') {
                    $faqs[] = ['title' => $title, 'description' => $request->faq_description[$key]];
                }
            }
            $data['faqs'] = json_encode($faqs);
        }

        $data['instructor_ids'] = json_encode($request->instructors);
        $data['created_at']  = date('Y-m-d H:i:s');
        $data['updated_at']  = date('Y-m-d H:i:s');

        if ($request->thumbnail) {
            $data['thumbnail'] = "uploads/course-thumbnail/" . nice_file_name($request->title, $request->thumbnail->extension());
            FileUploader::upload($request->thumbnail, $data['thumbnail'], 400, null, 200, 200);
        }

        if ($request->banner) {
            $data['banner'] = "uploads/course-banner/" . nice_file_name($request->title, $request->banner->extension());
            FileUploader::upload($request->banner, $data['banner'], 400, null, 200, 200);
        }

        if ($request->preview) {
            $data['preview'] = "uploads/course-preview/" . nice_file_name($request->title, $request->preview->extension());
            FileUploader::upload($request->preview, $data['preview']);
        }

        $course_id = Course::insertGetId($data);
        Course::where('id', $course_id)->update(['slug' => slugify($request->title . '-' . $course_id)]);

        
        $adminEmails = DB::table('users')
        ->where('role', 'admin')
        ->pluck('email'); // collection of emails
    
 
        $course =  Course::find($course_id);
        if ($adminEmails->isNotEmpty()) {
            // return 'hi';
            Mail::to($adminEmails)->send(
                new CourseCreatedForReview($course, auth()->user())
            );
        }

  
        

        // //For ajax form submission
        Session::flash('success', get_phrase('Course added successfully'));
        return [
            'redirectTo' => route('instructor.course.edit', ['id' => $course_id]),
        ];
    }
    
    
    
    
    
    
    
    
    
    
    
    
    

    public function edit(Request $request, $course_id = "")
    {
        $data['course_details'] = Course::where('id', $course_id)->first();
        $data['sections']       = Section::where('course_id', $course_id)->orderBy('sort')->get();
        return view('instructor.course.edit', $data);
    }
    
    
    
    
    
    
    
     public function update(Request $request, $id)
    {
        $query = Course::where('id', $id);

        if ($request->tab == '') {
            Session::flash('error', get_phrase('Data not found.'));
            return redirect()->back();
        }

        $rules = $data = [];
        if ($request->tab == 'basic') {
            $rules = [
                'title'       => 'required|max:255',
                'category_id' => 'required|numeric|min:1',
                'level'       => 'required|in:everyone,beginner,intermediate,advanced',
                'language'    => 'required',
                'status'      => 'required|in:active,pending,draft,private,upcoming,inactive',
                'instructors' => 'required|array|min:1',
            ];

            $data['title']             = $request->title;
            $data['slug']              = slugify($request->title . '-' . $id);
            $data['short_description'] = $request->short_description;
            $data['description']       = removeScripts($request->description);
            $data['category_id']       = $request->category_id;
            $data['level']             = $request->level;
            $data['language']          = strtolower($request->language);
            $data['status']            = $request->status;
            $data['instructor_ids']       = json_encode($request->instructors);
        } elseif ($request->tab == 'pricing') {
            $rules = [
                'is_paid'          => Rule::in(['0', '1']),
                'price'            => 'required_if:is_paid,1|min:1|nullable|numeric',
                'discount_flag'    => Rule::in(['', '1']),
                'discounted_price' => 'required_if:discount_flag,1|min:1|nullable|numeric',
            ];

            $data['is_paid']          = $request->is_paid;
            $data['price']            = $request->price;
            $data['discount_flag']    = $request->discount_flag;
            $data['discounted_price'] = $request->discounted_price;

            //Course expiry period
            if ($request->expiry_period == 'limited_time' && is_numeric($request->number_of_month) && $request->number_of_month > 0) {
                $data['expiry_period'] = $request->number_of_month;
            } else {
                $data['expiry_period'] = null;
            }

        } elseif ($request->tab == 'info') {
            $rules = [
                'requirements' => 'array',
                'outcomes'     => 'array',
                'faqs'         => 'array',
            ];

            //Remove empty value by using array filter function
            $data['requirements'] = json_encode(array_filter($request->requirements, fn ($value) => !is_null($value) && $value !== ''));
            $data['outcomes']     = json_encode(array_filter($request->outcomes, fn ($value) => !is_null($value) && $value !== ''));

            $faqs = [];
            foreach ($request->faq_title as $key => $title) {
                if ($title != '') {
                    $faqs[] = ['title' => $title, 'description' => $request->faq_description[$key]];
                }
            }
            $data['faqs'] = json_encode($faqs);
        } elseif ($request->tab == 'media') {
            if ($request->uploadedThumbnail) {
                $data['thumbnail'] = $request->uploadedThumbnail;
                // FileUploader::upload($request->thumbnail, $data['thumbnail'], 400, null, 200, 200);
                // remove_file($query->first()->thumbnail);
            }

            if ($request->uploadedBanner) {
                $data['banner'] = $request->uploadedBanner;
                // FileUploader::upload($request->banner, $data['banner'], 1400, null, 300, 300);
                // remove_file($query->first()->banner);
            }
            
            

            if($request->preview_video_provider == 'link'){
                $data['preview'] = $request->preview_link;
            }elseif($request->preview_video_provider == 'file' && $request->preview){
                $data['preview'] = $request->preview;
                // FileUploader::upload($request->preview, $data['preview']);
                // remove_file($query->first()->preview);
            }
            
        } elseif ($request->tab == 'seo') {
            $course_details = $query->first();
            $SeoField = SeoField::where('name_route', 'course.details')->where('course_id', $course_details->id)->first();

            $seo_data['course_id'] = $id;
            $seo_data['route'] = 'Course Details';
            $seo_data['name_route'] = 'course.details';
            $seo_data['meta_title'] = $request->meta_title;
            $seo_data['meta_description'] = $request->meta_description;
            $seo_data['meta_robot'] = $request->meta_robot;
            $seo_data['canonical_url'] = $request->canonical_url;
            $seo_data['custom_url'] = $request->custom_url;
            $seo_data['json_ld'] = $request->json_ld;
            $seo_data['og_title'] = $request->og_title;
            $seo_data['og_description'] = $request->og_description;
            $seo_data['created_at'] = date('Y-m-d H:i:s');
            $seo_data['updated_at'] = date('Y-m-d H:i:s');


            $meta_keywords_arr = json_decode($request->meta_keywords, true);
            $meta_keywords = '';
            if (is_array($meta_keywords_arr)) {
                foreach ($meta_keywords_arr as $arr_key => $arr_val) {
                    $meta_keywords .= $meta_keywords == '' ? $arr_val['value'] : ', ' . $arr_val['value'];
                }
                $seo_data['meta_keywords'] = $meta_keywords;
            }


            if ($request->og_image) {
                $originalFileName = $course_details->id . '-' . $request->og_image->getClientOriginalName();
                $destinationPath = 'uploads/seo-og-images/' . $originalFileName;
                // Move the file to the destination path
                FileUploader::upload($request->og_image, $destinationPath, 600);
                $seo_data['og_image'] = $destinationPath;
            }

            if ($SeoField) {
                if ($request->og_image) {
                    remove_file($SeoField->og_image);
                }

                SeoField::where('name_route', 'course.details')->where('course_id', $course_details->id)->update($seo_data);
            } else {
                SeoField::insert($seo_data);
            }
        } elseif ($request->tab == 'drip-content') {
            $rules = [
                'enable_drip_content'   => Rule::in(['0', '1']),
            ];

            $data['enable_drip_content']   = $request->enable_drip_content;

            $lesson_completion_role = htmlspecialchars($request->input('lesson_completion_role'));
            $minimum_duration_input = htmlspecialchars($request->input('minimum_duration'));
            $minimum_percentage = htmlspecialchars($request->input('minimum_percentage'));
            $locked_lesson_message = htmlspecialchars($request->input('locked_lesson_message'));

            // Convert time (HH:MM:SS) to seconds
            $time_parts = explode(':', $minimum_duration_input);
            $seconds = ($time_parts[0] * 3600) + ($time_parts[1] * 60) + $time_parts[2];

            $drip_data = [
                'lesson_completion_role' => $lesson_completion_role,
                'minimum_duration'       => $seconds,
                'minimum_percentage'     => $minimum_percentage,
                'locked_lesson_message'  => $locked_lesson_message,
            ];

            $data['drip_content_settings'] = json_encode($drip_data);
        }

        //For ajax form submission
        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            return json_encode(array('validationError' => $validator->getMessageBag()->toArray()));
        }

        $query->update($data);

        //For ajax form submission
        return ['success' => get_phrase('Course updated successfully')];

    }

    
    
    public function course_thumbnails_upload(Request $request)
{
    if ($request->hasFile('thumbnail')) {
        $image = $request->file('thumbnail');
        $name = time().'.'.$image->getClientOriginalExtension();
        $destinationPath = public_path('uploads/course-preview');
        $image->move(public_path('uploads/course-preview'), $name);

        return response()->json([
            'status' => true,
            'file' => $name,
            'url' => asset('uploads/course-preview/' . $name),
        ]);
    }

    return response()->json(['status' => false], 400);
}

    
    
    
    
    
    
    

    public function update_old(Request $request, $id)
    {
        $query = Course::where('id', $id);

        if ($request->tab == '') {
            Session::flash('error', get_phrase('Data not found.'));
            return redirect()->back();
        }

        $rules = $data = [];
        if ($request->tab == 'basic') {
            $rules = [
                'title'       => 'required|max:255',
                'category_id' => 'required|numeric|min:1',
                'level'       => 'required|in:everyone,beginner,intermediate,advanced',
                'language'    => 'required',
                'status'      => 'required|in:active,pending,draft,private,upcoming,inactive',
                'instructors' => 'required|array|min:1',
            ];

            $data['title']             = $request->title;
            $data['slug']              = slugify($request->title . '-' . $id);
            $data['short_description'] = $request->short_description;
            $data['description']       = $request->description;
            $data['category_id']       = $request->category_id;
            $data['level']             = $request->level;
            $data['language']          = strtolower($request->language);
            $data['status']            = $request->status;
            $data['instructor_ids']       = json_encode($request->instructors);
        } elseif ($request->tab == 'pricing') {
            $rules = [
                'is_paid'          => Rule::in(['0', '1']),
                'price'            => 'required_if:is_paid,1|min:1|nullable|numeric',
                'discount_flag'    => Rule::in(['', '1']),
                'discounted_price' => 'required_if:discount_flag,1|min:1|nullable|numeric',
            ];

            $data['is_paid']          = $request->is_paid;
            $data['price']            = $request->price;
            $data['discount_flag']    = $request->discount_flag;
            $data['discounted_price'] = $request->discounted_price;
        } elseif ($request->tab == 'info') {
            $rules = [
                'requirements' => 'array',
                'outcomes'     => 'array',
                'faqs'         => 'array',
            ];

            //Remove empty value by using array filter function
            $data['requirements'] = json_encode(array_filter($request->requirements, fn ($value) => !is_null($value) && $value !== ''));
            $data['outcomes']     = json_encode(array_filter($request->outcomes, fn ($value) => !is_null($value) && $value !== ''));

            $faqs = [];
            foreach ($request->faq_title as $key => $title) {
                if ($title != '') {
                    $faqs[] = ['title' => $title, 'description' => $request->faq_description[$key]];
                }
            }
            $data['faqs'] = json_encode($faqs);
        } elseif ($request->tab == 'media') {
            if ($request->uploadedThumbnail) {
                $data['thumbnail'] = $request->uploadedThumbnail;
                // FileUploader::upload($request->thumbnail, $data['thumbnail'], 400, null, 200, 200);
                // remove_file($query->first()->thumbnail);
            }

            if ($request->uploadedBanner) {
                $data['banner'] = $request->uploadedBanner;
                // FileUploader::upload($request->banner, $data['banner'], 1400, null, 300, 300);
                // remove_file($query->first()->banner);
            }

            if ($request->preview_video_provider == 'link') {
                $data['preview'] = $request->preview_link;
            } elseif ($request->preview_video_provider == 'file' && $request->preview) {
                $data['preview'] = "uploads/course-preview/" . nice_file_name($request->title, $request->preview->extension());
                FileUploader::upload($request->preview, $data['preview']);
                remove_file($query->first()->preview);
            }
        } elseif ($request->tab == 'seo') {
            $course_details = $query->first();
            $SeoField = SeoField::where('name_route', 'course.details')->where('course_id', $course_details->id)->first();

            $seo_data['course_id'] = $id;
            $seo_data['route'] = 'Course Details';
            $seo_data['name_route'] = 'course.details';
            $seo_data['meta_title'] = $request->meta_title;
            $seo_data['meta_description'] = $request->meta_description;
            $seo_data['meta_robot'] = $request->meta_robot;
            $seo_data['canonical_url'] = $request->canonical_url;
            $seo_data['custom_url'] = $request->custom_url;
            $seo_data['json_ld'] = $request->json_ld;
            $seo_data['og_title'] = $request->og_title;
            $seo_data['og_description'] = $request->og_description;
            $seo_data['created_at'] = date('Y-m-d H:i:s');
            $seo_data['updated_at'] = date('Y-m-d H:i:s');


            $meta_keywords_arr = json_decode($request->meta_keywords, true);
            $meta_keywords = '';
            if (is_array($meta_keywords_arr)) {
                foreach ($meta_keywords_arr as $arr_key => $arr_val) {
                    $meta_keywords .= $meta_keywords == '' ? $arr_val['value'] : ', ' . $arr_val['value'];
                }
                $seo_data['meta_keywords'] = $meta_keywords;
            }


            if ($request->og_image) {
                $originalFileName = $course_details->id . '-' . $request->og_image->getClientOriginalName();
                $destinationPath = 'uploads/seo-og-images/' . $originalFileName;
                // Move the file to the destination path
                FileUploader::upload($request->og_image, $destinationPath, 600);
                $seo_data['og_image'] = $destinationPath;
            }

            if ($SeoField) {
                if ($request->og_image) {
                    remove_file($SeoField->og_image);
                }

                SeoField::where('name_route', 'course.details')->where('course_id', $course_details->id)->update($seo_data);
            } else {
                SeoField::insert($seo_data);
            }
        } elseif ($request->tab == 'drip-content') {
            $rules = [
                'enable_drip_content'   => Rule::in(['0', '1']),
            ];

            $data['enable_drip_content']   = $request->enable_drip_content;

            $lesson_completion_role = htmlspecialchars($request->input('lesson_completion_role'));
            $minimum_duration_input = htmlspecialchars($request->input('minimum_duration'));
            $minimum_percentage = htmlspecialchars($request->input('minimum_percentage'));
            $locked_lesson_message = htmlspecialchars($request->input('locked_lesson_message'));

            // Convert time (HH:MM:SS) to seconds
            $time_parts = explode(':', $minimum_duration_input);
            $seconds = ($time_parts[0] * 3600) + ($time_parts[1] * 60) + $time_parts[2];

            $drip_data = [
                'lesson_completion_role' => $lesson_completion_role,
                'minimum_duration'       => $seconds,
                'minimum_percentage'     => $minimum_percentage,
                'locked_lesson_message'  => $locked_lesson_message,
            ];

            $data['drip_content_settings'] = json_encode($drip_data);
        }

        //For ajax form submission
        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            return json_encode(array('validationError' => $validator->getMessageBag()->toArray()));
        }

        $query->update($data);

        //For ajax form submission
        return ['success' => get_phrase('Course updated successfully')];

        //for normal form submission
    }

    public function delete($id)
    {
        $query = Course::where('id', $id);
        remove_file($query->first()->thumbnail);
        remove_file($query->first()->banner);
        remove_file($query->first()->preview);
        $query->delete();
        return redirect(route('instructor.courses'))->with('success', get_phrase('Course deleted successfully'));
    }

    public function status($type, $id)
    {
        if ($type == 'active') {
            Course::where('id', $id)->update(['status' => 'active']);
        } elseif ($type == 'pending') {
            Course::where('id', $id)->update(['status' => 'pending']);
        } elseif ($type == 'inactive') {
            Course::where('id', $id)->update(['status' => 'inactive']);
        } elseif ($type == 'upcoming') {
            Course::where('id', $id)->update(['status' => 'upcoming']);
        } elseif ($type == 'private') {
            Course::where('id', $id)->update(['status' => 'private']);
        } else {
            Course::where('id', $id)->update(['status' => 'draft']);
        }

        return redirect(route('admin.courses'))->with('success', get_phrase('Course status changed successfully'));
    }

    public function draft($id)
    {
        $course = Course::where('id', $id)->first();
        if (!$course) {
            $response = [
                'error' => get_phrase('Data not found.'),
            ];
            return json_encode($response);
        }

        $status = $course->status == 'active' ? 'deactivate' : 'active';
        Course::where('id', $id)->update(['status' => $status]);
        $response = [
            'success' => get_phrase('Status has been updated.'),
        ];
        return json_encode($response);
    }

    public function duplicate($id)
    {
        $course = Course::where('id', $id);
        if (auth()->user()->role != 'admin') {
            $course = $course->where('user_id', auth()->user()->id);
        }

        // check course existence
        if ($course->doesntExist()) {
            Session::flash('error', get_phrase('Data not found.'));
            return redirect()->back();
        }

        // collect course and remove unnecessary fields
        $data = $course->first()->toArray();
        if (auth()->user()->role == 'admin') {
            $data['user_id'] = auth()->user()->id;
        }
        unset($data['id'], $data['created_at'], $data['updated_at']);
        $data['status'] = 'pending';

        // insert as new course
        $course_id  = Course::insertGetId($data);
        Course::where('id', $course_id)->update(['slug' => slugify($data['title']).'-'.$course_id]);

        // go to edit
        Session::flash('success', get_phrase('Course duplicated.'));
        return redirect()->route('instructor.course.edit', $course_id);
    }
}
