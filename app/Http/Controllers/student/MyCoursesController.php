<?php

namespace App\Http\Controllers\student;

use App\Http\Controllers\Controller;
use App\Models\Enrollment;
use DB;
use Auth;
use Hash;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Payment_history;
use Illuminate\Support\Facades\Session;


class MyCoursesController extends Controller
{
    public function index()
    {
        $page_data['my_courses'] = Enrollment::join('courses', 'enrollments.course_id', '=', 'courses.id')
            ->join('users', 'courses.user_id', '=', 'users.id')
            ->where('enrollments.user_id', auth()->user()->id)
            ->whereRaw('enrollments.id = (SELECT MAX(e.id) FROM enrollments e WHERE e.user_id = enrollments.user_id AND e.course_id = enrollments.course_id)')
            ->select('enrollments.*', 'courses.slug', 'courses.title', 'courses.thumbnail', 'users.name as user_name', 'users.photo as user_photo')
            ->paginate(6);

 
        $view_path = 'frontend.' . get_frontend_settings('theme') . '.student.my_courses.index';
        return view($view_path, $page_data);
    }
    
    
    public function purchase_history(Request $request)
    {
        if ($request->eDateRange) {
            $date                          = explode('-', $request->eDateRange);
            $start_date                    = strtotime($date[0] . ' 00:00:00');
            $end_date                      = strtotime($date[1] . ' 23:59:59');
            $page_data['start_date']       = $start_date;
            $page_data['end_date']         = $end_date;
            $page_data['reports'] = Payment_history::where('created_at', '>=', date('Y-m-d H:i:s', $start_date))
                ->where('created_at', '<=', date('Y-m-d H:i:s', $end_date))
                ->latest('id')->paginate(10)->appends($request->all());
        } else {
            $start_date              = strtotime('first day of this month');
            $end_date                = strtotime('last day of this month');
            $page_data['start_date'] = $start_date;
            $page_data['end_date']   = $end_date;
            // $page_data['reports']    = Payment_history::where('created_at', '>=', date('Y-m-d H:i:s', $start_date))
            //     ->where('created_at', '<=', date('Y-m-d H:i:s', $end_date))
            //     ->latest('id')->paginate(10);
            
            $page_data['reports']    = DB::table('payment_histories')->where('user_id', auth()->user()->id)
                ->latest('id')->paginate(10);
            
            
        }
        
        $view_path = 'frontend.' . get_frontend_settings('theme') . '.student.my_courses.Payment_history';
        return view($view_path, $page_data);
    }
    
    public function purchase_history_invoice($id = '')
    {
        $page_data['report'] = Payment_history::where('id', $id)->where('user_id', auth()->user()->id)->firstOrFail();
        $view_path = 'frontend.' . get_frontend_settings('theme') . '.student.my_courses.Payment_history_invoice';
        return view($view_path, $page_data);
    }
    
    
    
    public function add_child()
    {
        $page_data['my_courses'] = Enrollment::join('courses', 'enrollments.course_id', '=', 'courses.id')
            ->join('users', 'courses.user_id', '=', 'users.id')
            ->where('enrollments.user_id', auth()->user()->id)
            ->whereRaw('enrollments.id = (SELECT MAX(e.id) FROM enrollments e WHERE e.user_id = enrollments.user_id AND e.course_id = enrollments.course_id)')
            ->select('enrollments.*', 'courses.slug', 'courses.title', 'courses.thumbnail', 'users.name as user_name', 'users.photo as user_photo')
            ->paginate(6);

 
        $view_path = 'frontend.' . get_frontend_settings('theme') . '.student.my_courses.add_child';
        return view($view_path, $page_data);
    }
    
    

    public function register_child(Request $request)
    {
        // Only parents can add a child account, and a child is always a plain student
        // (the role used to be taken from the request, letting any user create an admin).
        abort_unless(auth()->user()->role === 'parent', 403);
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:6|max:255|confirmed',
            'phone' => 'nullable|string|max:50',
            'skills' => 'nullable|string|max:1000',
            'biography' => 'nullable|string|max:5000',
            'course_id' => 'required|integer|exists:courses,id',
        ]);
        
        $cArr2 = DB::table('batches')->where('course_id', $request->course_id)->get();
        
        $batch_id = '';
        foreach($cArr2 as $cAr){
            $batch_id = $cAr->id;
        }    
        
        if($batch_id == ''){
            Session::flash('error', get_phrase('Kindly assign any batch to this course'));
            return redirect()->back();
            // return back()->with('error', 'Kindly assign any batch to this course');
        }
        
        
 
        // Create new user
        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'phone' => $request->phone,
            'skills' => $request->skills,
            'biography' => $request->biography,
            // 'course_id' => $request->course_id,
            'password' => Hash::make($request->password),
            'role' => 'student',
        ]);
        
        $user_id = $user->id;
        
        DB::table('users')->where('id', auth()->user()->id)->update([
                'child_id' => $user_id,
            ]);
            
        $cArr = DB::table('courses')->where('id', $request->course_id)->get();
        
        foreach($cArr as $cAr){
            $level = $cAr->level;
            $language = $cAr->language;
        }
        
        
        // $cArr2 = DB::table('batches')->where('course_id', $request->course_id)->get();
        
        // // $batch_id = '';
        // // foreach($cArr2 as $cAr){
        // //     $batch_id = $cAr->id;
        // // }    
        
        // // if($batch_id == ''){
        // //     Session::flash('error', get_phrase('Kindly assign any batch to this course'));
        // //     return redirect()->back();
        // //     // return back()->with('error', 'Kindly assign any batch to this course');
        // // }
        
            
        DB::table('enrollments')->insert([
                'user_id' => $user_id,
                'course_id' => $request->course_id,
                'level' => $level,
                'language' => $language,
                'batch_id' => $batch_id
        ]);
        
        $inc = '';
        
        // DB::table('payment_histories')->where('user_id', $user_id)->where('course_id',  $request->course_id)->update([
        //         'used_course' => $inc,
        // ]);
        
        DB::table('payment_histories')
    ->where('user_id', auth()->user()->id)
    ->where('course_id', $request->course_id)
    ->increment('used_course', 1);
    
     

        // Redirect back with success message
        return back()->with('success', 'Registration successfull!');
    }


    
    
    
    
    
    
    
    
    
    
}
