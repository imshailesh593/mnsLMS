<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Mail\Mailer;
use App\Models\Category;
use App\Models\Course;
use App\Models\FileUploader;
use App\Models\Section;
use App\Models\SeoField;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use App\Mail\AppointmentTeacherMail;
use App\Mail\AppointmentUserMail;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Auth;
use Carbon\Carbon;

class CourseController extends Controller
{

    function batches(Request $req){
        return view('admin.batches.index');
    }

    function batches_create(Request $req){
        return view('admin.batches.create');
    }
    
    
    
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


public function course_thumbnails_upload(Request $request)
{
    $request->validate(['thumbnail' => 'required|file|mimes:jpeg,jpg,png,gif,webp|max:5120']);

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



    
    
    
    function batches_store(Request $req){
                                          

    // ✅ Validation
    $validated = $req->validate([
        'title' => 'required',
        'no_of_students' => 'required|integer',
        'course_id' => 'required|array', // array validation
        'start' => 'required|date',
        'duration' => 'required',
        'duration_of_batch' => 'required',
        
        // ✅ NEW
        'batch_days' => 'required|array',
        'batch_days.*' => 'in:monday,tuesday,wednesday,thursday,friday,saturday,sunday',
    
    ]);

    // ✅ Variables
    $title = $req->title;
    $no_of_students = $req->no_of_students;
    $start = $req->start;
    $end = $req->end;
    $batchDays = json_encode($req->batch_days);

    // ✅ Loop through all selected courses
    foreach ($req->course_id as $courseId) {
        DB::table('batches')->insert([
            'batch' => $title,
            'number_od_students' => $no_of_students, // same column name as in DB
            'course_id' => $courseId,
            'start' => $start,
            'end' => $end,
            'slug' => $req->slug,
            'created_at' => now(),
            'language' => $req->language,
            'level' => $req->level,
            'starttime' => $req->start_time,
            'duration' => $req->duration,
            // ✅ NEW FIELD
            'batch_days' => $batchDays,
            'duration_of_batch' => $req->duration_of_batch,
            
        ]);
    }

    // ✅ Redirect logic (same as your original)
    $url = url('/') . '/instructor/batches';

    if (auth()->user()->role == 'admin') {
        $url = url('/') . '/admin/batches';
    }

    return redirect($url)->with('msg', 'Your data has been saved!');

    }
    
    
    
   
   public function searchindex(Request $request)
{
    $query = DB::table('batches')->orderBy('id','desc');

    if ($request->has('search') && !empty($request->search)) {
        $search = $request->search;
        $query->where(function($q) use ($search) {
            $q->where('batch','like',"%$search%")
              ->orWhere('level','like',"%$search%")
              ->orWhere('language','like',"%$search%");
        });
    }

    if ($request->has('course_id') && !empty($request->course_id)) {
        $query->where('course_id', $request->course_id);
    }

    if ($request->has('level') && !empty($request->level)) {
        $query->where('level', $request->level);
    }

    if ($request->has('language') && !empty($request->language)) {
        $query->where('language', $request->language);
    }

    $data = $query->paginate(10)->appends($request->query());
    $courses = DB::table('courses')->get();

    // 🔥 Agar AJAX request hai to sirf table body return kare
    if ($request->ajax()) {
        return view('admin.batches.partials.table', compact('data'))->render();
    }

    return view('admin.batches.index', compact('data', 'courses'));
}


public function filter_old(Request $request)
{
    $query = DB::table('batches')->orderBy('id', 'desc');

    if ($request->search) {
        $query->where('batch', 'like', '%' . $request->search . '%');
    }
    if ($request->course_id) {
        $query->where('course_id', $request->course_id);
    }
    if ($request->level) {
        $query->where('level', $request->level);
    }
    if ($request->language) {
        $query->where('language', $request->language);
    }

    $data = $query->paginate(10);

    return view('admin.batches.table', compact('data'))->render();
}



// BatchesController.php
public function filter(Request $request)
{
    $query = DB::table('batches')->orderBy('id', 'desc');

    if ($request->search) {
        $query->where('batch', 'like', '%' . $request->search . '%');
    }
    if ($request->course_id) {
        $query->where('course_id', $request->course_id);
    }
    if ($request->level) {
        $query->where('level', $request->level);
    }
    if ($request->language) {
        $query->where('language', $request->language);
    }

    $data = $query->paginate(10);

    return view('admin.batches._table', compact('data'))->render();
}


    
    
    

    function batches_edit(Request $req, $id){
        abort_unless(is_numeric($id) && \DB::table('batches')->where('id', $id)->exists(), 404);
        return view('admin.batches.edit', ['id' => $id]);
    }

    function batches_update(Request $req){
        $id = $req->id;
        $title = $req->title;
        $no_of_students = $req->no_of_students;
        
        // return $id;
        
        $course_id = $req->course_id;
        $start = $req->start;
        $end = $req->end;

        $validated = $req->validate([
          'title'=>'required',
          'no_of_students'=>'required',
        ]);
        
        $batchDays = json_encode($req->batch_days);

        $query = DB::table('batches')->where('id', $id)->update([
           'batch' => $title,
           'number_od_students' => $no_of_students,
           'course_id' => $course_id,
           'start' => $start,
           'end' => $end,
           'language' => $req->language,
            'level' => $req->level,
            'starttime' => $req->start_time,
            'endtime' => $req->end_time,
            'duration' => $req->duration,
            'batch_days' => $batchDays,
            'duration_of_batch' => $req->duration_of_batch, 
        ]);

        return back()->with('msg','Your data has been saved!');
    }
    
    
    
    

    function batches_delete(Request $req, $id){
        
        $query = DB::table('batches')->where('id', $id)->delete();
        return back()->with('msg','Your data has been deleted!');
    }






    function appointments_old(Request $req){
        return view('admin.appointments.index');
    }
    
    
    
    
    public function appointments()
{
    $data = DB::table('appointments')->orderBy('id', 'desc')->paginate(10);
    return view('admin.appointments.index', compact('data'));
}

public function search(Request $request)
{
    $query = DB::table('appointments');

    if ($request->search) {
        $search = $request->search;
        $query->where(function($q) use ($search) {
            $q->where('reason', 'LIKE', "%{$search}%")
              ->orWhereIn('teachers', DB::table('users')->where('name', 'LIKE', "%{$search}%")->pluck('id'))
              ->orWhereIn('user_id', DB::table('users')->where('name', 'LIKE', "%{$search}%")->pluck('id'));
        });
    }

    if ($request->status) {
        $query->where('status', $request->status);
    }

    $data = $query->orderBy('id', 'desc')->paginate(10);

    return view('admin.appointments.table', compact('data'))->render();
}

    
    
    
    
    

    function appointments_create(Request $req){
        
        $teachers = DB::table('users')->where('role', 'instructor')->orderBy('id', 'desc')->get();
        return view('admin.appointments.create', compact('teachers'));
        
        
    }

    function appointments_store(Request $req){


    }

    function check_availibility(Request $req){
        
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
    
    
    
    
    

    function appointments_edit_old(Request $req, $id){
        return view('admin.appointments.edit', ['id' => $id]);
    }
    
    
    
public function appointments_edit($id)
{
        abort_unless(is_numeric($id) && \DB::table('appointments')->where('id', $id)->exists(), 404);
     $teachers = DB::table('users')->where('role', 'instructor')->orderBy('id', 'desc')->get();
     return view('admin.appointments.edit', compact('teachers', 'id'));
    
    // return view('admin.appointments.edit', compact('id'));
}

public function appointments_update(Request $req)
{
    $req->validate([
        'meeting_time' => 'required',
        // 'meeting_date' => 'required',
        'teacher' => 'required',
        'reason' => 'required'
    ]);

    $meeting_time = \Carbon\Carbon::parse($req->meeting_time);
    $meeting_time_end = $meeting_time->copy()->addMinutes(30)->format('H:i:s');

    // Check overlapping booking
    $exists = DB::table('appointments')
        ->where('teachers', $req->teacher)
        ->where('booking_date', $req->meeting_date)
        ->where('id', '!=', $req->id)
        ->where(function($query) use ($meeting_time, $meeting_time_end) {
            $query->whereBetween('booking_time', [$meeting_time->format('H:i:s'), $meeting_time_end])
                  ->orWhereBetween('booking_time_end', [$meeting_time->format('H:i:s'), $meeting_time_end]);
        })
        ->exists();

    if ($exists) {
        return back()->with('msg2', 'This schedule is already booked! Kindly choose another time slot.');
    }

    DB::table('appointments')->where('id', $req->id)->update([
        'teachers' => $req->teacher,
        'booking_date' => $req->meeting_date,
        'booking_time' => $meeting_time->format('H:i:s'),
        'booking_time_end' => $meeting_time_end,
        'reason' => $req->reason,
        'updated_at' => now(),
    ]);

    return back()->with('msg', 'Appointment updated successfully!');
}
    
    

    function appointments_update_old(Request $req){
        
        $meeting_time_end = $req->meeting_time_end;
        $id = $req->id;

        $count = DB::table('appointments')->where('teachers', $req->teacher)
        ->where('booking_date', $req->meeting_date)
        ->whereTime('booking_time','<=', $req->meeting_time)
        ->whereTime('booking_time_end', '>=', $meeting_time_end)
        ->where('user_id', '!=', auth()->user()->id)
        ->count();

        if($count){
            return back()->with('msg2', 'This schedule is already booked ! KIndly choose other time slot');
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





    function appointments_delete(Request $req, $id){
        
        $query = DB::table('appointments')->where('id', $id)->delete();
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
    //   'meeting_date' => 'required',
       'teacher' => 'required',
    ]);

    $meeting_time = Carbon::parse($req->meeting_time);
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

    $appointment_id = DB::table('appointments')->insertGetId([
        'reason' => $req->reason,
        'teachers' => $req->teacher,
        'booking_date' => $req->meeting_date,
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
        'meeting_date' => $req->meeting_date,
        'meeting_time' => $meeting_time->format('H:i'),
        'meeting_time_end' => Carbon::parse($meeting_time_end)->format('H:i'),
    ];

    if (!empty($teacher->email)) {
        Mail::to($teacher->email)->send(new AppointmentTeacherMail($appointment));
    }

    Mail::to($user->email)->send(new AppointmentUserMail($appointment));

    return back()->with('msg', 'Appointment booked successfully! Emails sent.');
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







    public function index(Request $request)
    {
        $category   = 'all';
        $status     = 'all';
        $instructor = 'all';
        $price      = 'all';

        $query  = Course::query();
        $query1 = Course::query();

        if (isset($request->category) && $request->category != '' && $request->category != 'all') {

            $category_details = Category::where('slug', $request->category)->first();
            if ($category_details->parent_id > 0) {
                $page_data['child_cat'] = $request->category;
                $query                  = $query->where('category_id', $category_details->id);
            } else {
                $sub_cat_id              = Category::where('parent_id', $category_details->id)->pluck('id')->toArray();
                $sub_cat_id[] = $category_details->id;
                $query                   = $query->whereIn('category_id', $sub_cat_id);
                $page_data['parent_cat'] = $request->category;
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
        $page_data['pending_courses']  = Course::where('status', 'pending')->count();
        $page_data['active_courses']   = Course::where('status', 'active')->count();
        $page_data['upcoming_courses'] = Course::where('status', 'upcoming')->count();
        $page_data['paid_courses']     = Course::where('is_paid', 1)->count();
        $page_data['free_courses']     = Course::where('is_paid', 0)->count();

        return view('admin.course.index', $page_data);
    }

    public function create()
    {
        return view('admin.course.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title'                 => 'required|max:255',
            'category_id'           => 'required|numeric|min:1',
            'course_type'           => 'required|in:general,scorm',
            'status'                => 'required|in:active,pending,draft,private,upcoming,inactive',
            'level'                 => 'required|in:everyone,beginner,intermediate,advanced',
            'language'              => 'required',
            'is_paid'               => Rule::in(['0', '1']),
            'price'                 => 'required_if:is_paid,1|min:1|nullable|numeric',
            'discount_flag'         => Rule::in(['', '1']),
            'discounted_price'      => 'required_if:discount_flag,1|min:1|nullable|numeric',
            'enable_drip_content'   => Rule::in(['0', '1']),
            'requirements'          => 'array',
            'outcomes'              => 'array',
            'faqs'                  => 'array',
            'instructors'           => 'required|array|min:1',
        ]);
        //for normal form submission

        $data['title']                 = $request->title;
        $data['slug']                  = slugify($request->title);
        $data['user_id']               = auth()->user()->id;
        $data['category_id']           = $request->category_id;
        $data['course_type']           = $request->course_type;
        $data['status']                = $request->status;
        $data['level']                 = $request->level;
        $data['language']              = strtolower($request->language);
        $data['is_paid']               = $request->is_paid;
        $data['price']                 = $request->price;
        $data['discount_flag']         = $request->discount_flag;
        $data['discounted_price']      = $request->discounted_price;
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

        //Course expiry period
        if ($request->expiry_period == 'limited_time' && is_numeric($request->number_of_month) && $request->number_of_month > 0) {
            $data['expiry_period'] = $request->number_of_month;
        } else {
            $data['expiry_period'] = null;
        }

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
            FileUploader::upload($request->banner, $data['banner'], 1400, null, 300, 300);
        }

        if ($request->preview) {
            $data['preview'] = "uploads/course-preview/" . nice_file_name($request->title, $request->preview->extension());
            FileUploader::upload($request->preview, $data['preview']);
        }

        $course_id = Course::insertGetId($data);
        Course::where('id', $course_id)->update(['slug' => slugify($request->title . '-' . $course_id)]);

        //for normal form submission
        return redirect(route('admin.course.edit', ['id' => $course_id]))->with('success', get_phrase('Course added successfully'));
    }

    public function edit($course_id = "", Request $request)
    {

        $data['course_details'] = Course::where('id', $course_id)->first();
        abort_unless($data['course_details'], 404);
        $data['sections']       = Section::where('course_id', $course_id)->orderBy('sort')->get();
        return view('admin.course.edit', $data);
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

    public function delete($id)
    {
        $query = Course::where('id', $id);
        remove_file($query->first()->thumbnail);
        remove_file($query->first()->banner);
        remove_file($query->first()->preview);
        $query->delete();
        return redirect(route('admin.courses'))->with('success', get_phrase('Course deleted successfully'));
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

        // insert as new course
        $course_id  = Course::insertGetId($data);
        Course::where('id', $course_id)->update(['slug' => slugify($data['title']).'-'.$course_id]);

        // go to edit
        Session::flash('success', get_phrase('Course duplicated.'));
        return redirect()->route('admin.course.edit', $course_id);
    }

    function approval(Request $request, $id)
    {
        $course = Course::where('id', $id)->firstOrFail();
        Course::where('id', $id)->update(['status' => 'active']);
        $course->refresh();

        config([
            'mail.mailers.smtp.transport'  => get_settings('protocol'),
            'mail.mailers.smtp.host'       => get_settings('smtp_host'),
            'mail.mailers.smtp.port'       => get_settings('smtp_port'),
            'mail.mailers.smtp.encryption' => get_settings('smtp_crypto'),
            'mail.mailers.smtp.username'   => get_settings('smtp_from_email'),
            'mail.mailers.smtp.password'   => get_settings('smtp_pass'),
            'mail.from.address'            => get_settings('smtp_from_email'),
            'mail.from.name'               => get_settings('smtp_user'),
        ]);

        $mail_data['subject']     = $request->subject;
        $mail_data['description'] = $request->message;

        try {
            Mail::to($course->creator->email)->send(new Mailer($mail_data));
        } catch (Exception $e) {
            
        }

        Session::flash('success', get_phrase('Course activated successfully'));
        return redirect()->route('admin.courses');
    }
}
