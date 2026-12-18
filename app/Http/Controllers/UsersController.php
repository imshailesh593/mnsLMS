<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\FileUploader;
use App\Models\Payout;
use App\Models\Permission;
use App\Models\Setting;
use App\Models\Message;
use App\Models\MessageThread;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash; 
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Str;
use App\Models\Enrollments2;
// use App\Models\Enrollment;
// use App\Models\User;
// use App\Models\Course;



class UsersController extends Controller
{

    public function admin_index(Request $request)
    {
        $query = User::where('role', 'admin');
        if (isset($_GET['search']) && $_GET['search'] != '') {
            $query = $query->where('name', 'LIKE', '%' . $_GET['search'] . '%')
                        ->orWhere('email', 'LIKE', '%' . $_GET['search'] . '%');
        }
        $page_data['admins'] = $query->paginate(10);
        $page_data['admins'] = $query->orderBy('id', 'desc')->paginate(10);
        return view('admin.admin.index', $page_data);
    }

    public function admin_create()
    {
        return view('admin.admin.create_admin');
    }
    public function admin_store(Request $request)
    {

        $validated = $request->validate([
            'name'     => "required",
            'email'    => 'required|email|unique:users',
            'password' => "required|min:8",
        ]);

        $data['name']     = $request->name;
        $data['about']    = $request->about;
        $data['phone']    = $request->phone;
        $data['address']  = $request->address;
        $data['email']    = $request->email;
        $data['password'] = Hash::make($request->password);
        $data['facebook'] = $request->facebook;
        $data['twitter']  = $request->twitter;
        $data['website']  = $request->website;
        $data['linkedin'] = $request->linkedin;
        $data['role']     = 'admin';
        $data['status']     = '1';

        if (isset($request->photo) && $request->hasFile('photo')) {
            $path = "uploads/users/instructor/" . nice_file_name($request->name, $request->photo->extension());
            FileUploader::upload($request->photo, $path, 400, null, 200, 200);
            $data['photo'] = $path;
        }

        $done = User::insert($data);

        if ($done) {
            $admin_id = User::latest('id')->first();
            Permission::insert(['admin_id' => $admin_id->id]);
        }
        Session::flash('success', get_phrase('Admin add successfully'));
        return redirect()->route('admin.admins.index');
    }

    public function admin_edit($id)
    {
        $page_data['admin'] = User::where('id', $id)->first();
        return view('admin.admin.edit_admin', $page_data);
    }
    public function admin_update(Request $request, $id)
    {

        $validated = $request->validate([
            'name'  => 'required|max:255',
            'email' => "required|email|unique:users,email,$id",
        ]);

        $data['name']     = $request->name;
        $data['about']    = $request->about;
        $data['phone']    = $request->phone;
        $data['address']  = $request->address;
        $data['email']    = $request->email;
        $data['facebook'] = $request->facebook;
        $data['twitter']  = $request->twitter;
        $data['website']  = $request->website;
        $data['linkedin'] = $request->linkedin;
        
        if (isset($request->photo) && $request->hasFile('photo')) {
            remove_file(User::where('id', $id)->first()->photo);
            $path = "uploads/users/instructor/" . nice_file_name($request->name, $request->photo->extension());
            FileUploader::upload($request->photo, $path, 400, null, 200, 200);
            $data['photo'] = $path;
        }

        User::where('id', $request->id)->update($data);
        Session::flash('success', get_phrase('Admin update successfully'));
        return redirect()->route('admin.admins.index');
    }

    public function admin_delete($id)
    {
        $threads = MessageThread::where('contact_one', $id)
                    ->orWhere('contact_two', $id)
                    ->pluck('id');

        if ($threads->isNotEmpty()) {
            Message::whereIn('thread_id', $threads)->delete();
            MessageThread::whereIn('id', $threads)->delete();
        }

        $done = User::where('id', $id)->delete();
        if ($done) {
            Permission::where('admin_id', $id)->delete();
        }
        Session::flash('success', get_phrase('Admin delete successfully'));
        return redirect()->back();
    }

    public function admin_permission($user_id)
    {
        $page_data['admin'] = User::where('id', $user_id)->firstOrNew();
        return view('admin.admin.permission', $page_data);
    }
    public function admin_permission_store(Request $request)
    {
        $request->validate(['user_id' => 'required|integer|exists:users,id', 'permission' => 'required|string|max:100']);
        $user_id = $request->user_id;

        $permission = Permission::where('admin_id', $user_id)->first();

        if ($permission) {
            $set_permission = json_decode($permission->permissions, true) ?? [];
            if (in_array($request->permission, $set_permission)) {
                $pos = array_search($request->permission, $set_permission);
                array_splice($set_permission, $pos, 1);
            } else {
                array_push($set_permission, $request->permission);
            }
            Permission::where('admin_id', $user_id)->update(['permissions' => $set_permission]);
            return true;
        } else {
            $set_per = json_encode([$request->permission]);
            Permission::insert(['admin_id' => $user_id, 'permissions' => $set_per]);
            return true;
        }
    }

    public function instructor_index()
    {
        $query = User::where('role', 'instructor');
        if (isset($_GET['search']) && $_GET['search'] != '') {
            $query = $query->where('name', 'LIKE', '%' . $_GET['search'] . '%')
                ->orWhere('email', 'LIKE', '%' . $_GET['search'] . '%');
        }
        $page_data['instructors'] = $query->paginate(10);
        $page_data['instructors'] = $query->orderBy('id', 'desc')->paginate(10);
        return view('admin.instructor.index', $page_data);
    }

    public function instructor_create()
    {
        return view('admin.instructor.create_instructor');
    }
    public function instructor_edit($id = '')
    {
        $page_data['instructor'] = User::where('id', $id)->first();
        return view('admin.instructor.edit_instructor', $page_data);
    }
    public function instructor_store(Request $request, $id = '')
    {
        $validated = $request->validate([
            'name'     => "required|max:255",
            'email'    => 'required|email|unique:users',
            'password' => "required|min:8",
        ]);

        if(get_settings('student_email_verification') != 1){
            $data['email_verified_at'] = date('Y-m-d H:i:s');
        }

        $data['name']        = $request->name;
        $data['about']       = $request->about;
        $data['phone']       = $request->phone;
        $data['address']     = $request->address;
        $data['email']       = $request->email;
        $data['facebook']    = $request->facebook;
        $data['twitter']     = $request->twitter;
        $data['website']     = $request->website;
        $data['linkedin']    = $request->linkedin;
        $data['paymentkeys'] = json_encode($request->paymentkeys);
        $data['status']     = '1';

        $data['password'] = Hash::make($request->password);
        $data['role']     = 'instructor';

        if (isset($request->photo) && $request->hasFile('photo')) {
            $path = "uploads/users/instructor/" . nice_file_name($request->name, $request->photo->extension());
            FileUploader::upload($request->photo, $path, 400, null, 200, 200);
            $data['photo'] = $path;
        }
        $user = User::create($data);

        if(get_settings('student_email_verification') == 1) {
            $user->sendEmailVerificationNotification();
        }

        Session::flash('success', get_phrase('Instructor add successfully'));

        return redirect()->route('admin.instructor.index');
    }

    public function instructor_update(Request $request, $id = '')
    {
        
        $validated = $request->validate([
            'name'  => 'required|max:255',
            'email' => "required|email|unique:users,email,$id",
        ]);

        $data['name']        = $request->name;
        $data['about']       = $request->about;
        $data['phone']       = $request->phone;
        $data['address']     = $request->address;
        $data['email']       = $request->email;
        $data['facebook']    = $request->facebook;
        $data['twitter']     = $request->twitter;
        $data['website']     = $request->website;
        $data['linkedin']    = $request->linkedin;
        $data['paymentkeys'] = json_encode($request->paymentkeys);

        if (isset($request->photo) && $request->hasFile('photo')) {
            remove_file(User::where('id', $id)->first()->photo);
            $path = "uploads/users/instructor/" . nice_file_name($request->name, $request->photo->extension());
            FileUploader::upload($request->photo, $path, 400, null, 200, 200);
            $data['photo'] = $path;
        }

        User::where('id', $id)->update($data);
        Session::flash('success', get_phrase('Instructor update successfully'));
        return redirect()->route('admin.instructor.index');
    }

    public function instructor_delete($id)
    {
        $threads = MessageThread::where('contact_one', $id)
                    ->orWhere('contact_two', $id)
                    ->pluck('id');

        if ($threads->isNotEmpty()) {
            Message::whereIn('thread_id', $threads)->delete();
            MessageThread::whereIn('id', $threads)->delete();
        }
        
        User::where('id', $id)->delete();
        Session::flash('success', get_phrase('Instructor delete successfully'));
        return redirect()->back();
    }

    public function instructor_view_course(Request $request)
    {
        $course = Course::where('user_id', $request->id)->get();
    }

    public function instructor_payout(Request $request)
    {
        $start_date                              = strtotime('first day of this month');
        $end_date                                = strtotime('last day of this month');
        $page_data['start_date']                 = $start_date;
        $page_data['end_date']                   = $end_date;
        $page_data['instructor_payout_complete'] = Payout::where('status', 1)->where('created_at', '>=', date('Y-m-d H:i:s', $start_date))
            ->where('created_at', '<=', date('Y-m-d H:i:s', $end_date))->paginate(10);
        $page_data['instructor_payout_incomplete'] = Payout::where('status', 0)->where('created_at', '>=', date('Y-m-d H:i:s', $start_date))
            ->where('created_at', '<=', date('Y-m-d H:i:s', $end_date))->paginate(10);
        return view('admin.instructor.payout', $page_data);
    }
    public function instructor_payout_filter(Request $request)
    {
        if (empty($request->eDateRange) || !str_contains($request->eDateRange, '-')) {
            return redirect()->route('admin.instructor.payout');
        }

        $date                    = explode('-', $request->eDateRange);
        $start_date              = strtotime($date[0] . ' 00:00:00');
        $end_date                = strtotime($date[1] . ' 23:59:59');
        $page_data['start_date'] = $start_date;
        $page_data['end_date']   = $end_date;

        $page_data['instructor_payout_complete'] = Payout::where('status', 1)->where('created_at', '>=', date('Y-m-d H:i:s', $start_date))
            ->where('created_at', '<=', date('Y-m-d H:i:s', $end_date))->paginate(10);
        $page_data['instructor_payout_incomplete'] = Payout::where('status', 0)->paginate(10);

        return view('admin.instructor.payout', $page_data);
    }

    public function instructor_payout_invoice($id = '')
    {
        if ($id != '') {
            $page_data['invoice_info'] = Payout::where('status', 1)->first();
            $page_data['invoice_data'] = Payout::where('status', 1)->get();
            $page_data['invoice_id']   = $id;

            return view('admin.instructor.instructor_invoice', $page_data);
        }
    }

    public function instructor_payment(Request $request)
    {
        $id              = $request->user_id;
        $payable_amount  = $request->amount;
        $start_timestamp = time();
        $end_timestamp   = time();

        $payment_details = [
            'items'          => [
                [
                    'id'                  => $id,
                    'title'               => get_phrase('Pay for instructor payout'),
                    'subtitle'            => get_phrase(''),
                    'price'               => $payable_amount,
                    'discount_price'      => $payable_amount,
                    'discount_percentage' => 0,
                ],
            ],
            'custom_field'   => [
                'start_date' => date('Y-m-d H:i:s', $start_timestamp),
                'end_date'   => date('Y-m-d H:i:s', $end_timestamp),
                'user_id'    => auth()->user()->id,
                'payout_id'  => $request->payout_id,

            ],
            'success_method' => [
                'model_name'    => 'InstructorPayment',
                'function_name' => 'instructor_payment',
            ],
            'tax'            => 0,
            'coupon'         => null,
            'payable_amount' => $payable_amount,
            'cancel_url'     => route('admin.instructor.payout'),
            'success_url'    => route('payment.success'),
        ];
        session(['payment_details' => $payment_details]);
        return redirect()->route('payment');
    }

    public function instructor_setting()
    {
        $page_data['allow_instructor']   = Setting::where('type', 'allow_instructor')->first();
        $page_data['application_note']   = Setting::where('type', 'instructor_application_note')->first();
        $page_data['instructor_revenue'] = Setting::where('type', 'instructor_revenue')->first();
        return view('admin.instructor.instructor_setting', $page_data);
    }

    public function instructor_setting_store(Request $request)
    {

        if ($request->first == 'item_1') {

            $key_found = Setting::where('type', 'instructor_application_note')->exists();
            if ($key_found) {
                $data['description'] = $request->instructor_application_note;

                Setting::where('type', 'instructor_application_note')->update($data);
            } else {
                $data['type']        = 'instructor_application_note';
                $data['description'] = $request->instructor_application_note;

                Setting::insert($data);
            }

            $key_founds = Setting::where('type', 'allow_instructor')->exists();
            if ($key_founds) {
                $data['description'] = $request->allow_instructor;

                Setting::where('type', 'allow_instructor')->update($data);
            } else {

                $data['type']        = 'allow_instructor';
                $data['description'] = $request->allow_instructor;

                Setting::insert($data);
            }
        }
        if ($request->second == 'item_2') {
            
            $condition_check = DB::table('instructor_revanue')->where('instructor_id', $request->instrcutor_id)->exists();
            $admin_revanue = 100 - $request->instructor_revenue;
            // return $admin_revanue;

            if($condition_check){
                DB::table('instructor_revanue')->where( 'instructor_id', $request->instrcutor_id)->update([
                      'instructor_revanue' => $request->instructor_revenue,
                      'admin_revanue' => $admin_revanue,
                ]);
                
            }else{
                DB::table('instructor_revanue')->insert([
                      'instructor_revanue' => $request->instructor_revenue,
                      'admin_revanue' => $admin_revanue,
                      'instructor_id' => $request->instrcutor_id,
                ]);
            }



            $key_found = Setting::where('type', 'instructor_revenue')->exists();
            if ($key_found) {
                $data['description'] = $request->instructor_revenue;

                Setting::where('type', 'instructor_revenue')->update($data);
            } else {
                $data['type']        = 'instructor_revenue';
                $data['description'] = $request->instructor_revenue;

                Setting::insert($data);
            }
        }

        Session::flash('success', get_phrase('Instructor setting updated'));
        return redirect()->back();
    }
    
    
    function instructor_revenue_setting(Request $req, $id){
         DB::table('instructor_revanue')->where( 'id', $id)->delete();
        Session::flash('success', get_phrase('Successfully Deleted !'));
        return redirect()->back();
    }
    
    

    public function instructor_application()
    {
        return view('admin.instructor.application');
    }
    public function instructor_application_approve($id)
    {
        $query         = Application::where('id', $id);
        $update_status = $query->update(['status' => 1]);
        if ($update_status) {
            $user_id = $query->first();
            User::where('id', $user_id->user_id)->update(['role' => 'instructor']);
            Session::flash('success', get_phrase('Application approve successfully'));
        }
        return redirect()->back();
    }
    public function instructor_application_delete($id)
    {
        Application::where('id', $id)->delete();
        Session::flash('success', get_phrase('Application delete successfully'));
        return redirect()->back();
    }
    public function instructor_application_download($id)
    {
        $path = Application::where('id', $id)->first();

        if (file_exists(public_path($path->document))) {
            return response()->download(public_path($path->document));
        } else {
            Session::flash('error', get_phrase('File does not exists'));
            return redirect()->back();
        }
    }

    public function student_index()
    {
        $query = User::where('role', 'student');
        if (isset($_GET['search']) && $_GET['search'] != '') {
            $query = $query->where('name', 'LIKE', '%' . $_GET['search'] . '%')
                ->orWhere('email', 'LIKE', '%' . $_GET['search'] . '%');
        }
        $page_data['students'] = $query->paginate(10);
        $page_data['students'] = $query->orderBy('id', 'desc')->paginate(10);
        return view('admin.student.index', $page_data);
    }

    public function student_create()
    {
        return view('admin.student.create_student');
    }
    public function student_edit($id = '')
    {
        $page_data['student'] = User::where('id', $id)->first();
        return view('admin.student.edit_student', $page_data);
    }
    public function student_store(Request $request, $id = '')
    {
        $validated = $request->validate([
            'name'     => 'required|max:255',
            'email'    => 'required|email|unique:users',
            'password' => 'required',
            'batch' => 'required',
        ]);

        if(get_settings('student_email_verification') != 1){
            $data['email_verified_at'] = date('Y-m-d H:i:s');
        }

        $data['name']        = $request->name;
        $data['batch']        = $request->batch;
        $data['about']       = $request->about;
        $data['phone']       = $request->phone;
        $data['address']     = $request->address;
        $data['email']       = $request->email;
        $data['facebook']    = $request->facebook;
        $data['twitter']     = $request->twitter;
        $data['website']     = $request->website;
        $data['linkedin']    = $request->linkedin;
        $data['paymentkeys'] = json_encode($request->paymentkeys);
        $data['status']     = '1';

        $data['password'] = Hash::make($request->password);
        $data['role']     = 'student';

        if (isset($request->photo) && $request->hasFile('photo')) {
            $path = "uploads/users/student/" . nice_file_name($request->name, $request->photo->extension());
            FileUploader::upload($request->photo, $path, 400, null, 200, 200);
            $data['photo'] = $path;
        }

        $user = User::create($data);

        if(get_settings('student_email_verification') == 1) {
            $user->sendEmailVerificationNotification();
        }

        Session::flash('success', get_phrase('Student add successfully'));

        return redirect()->route('admin.student.index');
    }

    public function student_update(Request $request, $id = '')
    {
        $validated = $request->validate([
            'name'  => 'required|max:255',
            'email' => "required|email|unique:users,email,$id",
        ]);

        $data['name']        = $request->name;
        $data['batch']        = $request->batch;
        $data['about']       = $request->about;
        $data['phone']       = $request->phone;
        $data['address']     = $request->address;
        $data['email']       = $request->email;
        $data['facebook']    = $request->facebook;
        $data['twitter']     = $request->twitter;
        $data['website']     = $request->website;
        $data['linkedin']    = $request->linkedin;
        $data['paymentkeys'] = json_encode($request->paymentkeys);

        if (isset($request->photo) && $request->hasFile('photo')) {
            remove_file(User::where('id', $id)->first()->photo);
            $path = "uploads/users/student/" . nice_file_name($request->name, $request->photo->extension());
            FileUploader::upload($request->photo, $path, 400, null, 200, 200);
            $data['photo'] = $path;
        }

        User::where('id', $id)->update($data);
        Session::flash('success', get_phrase('Student update successfully'));
        return redirect()->route('admin.student.index');
    }

    public function student_delete($id)
    {
        $threads = MessageThread::where('contact_one', $id)
                    ->orWhere('contact_two', $id)
                    ->pluck('id');

        if ($threads->isNotEmpty()) {
            Message::whereIn('thread_id', $threads)->delete();
            MessageThread::whereIn('id', $threads)->delete();
        }

        $query = User::where('id', $id);
        remove_file($query->first()->photo);
        $query->delete();
        return redirect(route('admin.student.index'))->with('success', get_phrase('User deleted successfully'));
    }






    public function parent_index()
    {
        $query = User::where('role', 'parent');
        if (isset($_GET['search']) && $_GET['search'] != '') {
            $query = $query->where('name', 'LIKE', '%' . $_GET['search'] . '%')
                ->orWhere('email', 'LIKE', '%' . $_GET['search'] . '%');
        }
        $page_data['students'] = $query->paginate(10);
        return view('admin.parent.index', $page_data);
    }

    public function parent_create()
    {
        return view('admin.parent.create_student');
    }


    public function parent_edit($id = '')
    {
        $page_data['student'] = User::where('id', $id)->first();
        return view('admin.parent.edit_student', $page_data);
    }


    public function parent_store(Request $request, $id = '')
    {
        $validated = $request->validate([
            'name'     => 'required|max:255',
            'email'    => 'required|email|unique:users',
            'password' => 'required',
        ]);

        if(get_settings('student_email_verification') != 1){
            $data['email_verified_at'] = date('Y-m-d H:i:s');
        }

        $data['name']        = $request->name;
        $data['about']       = $request->about;
        $data['phone']       = $request->phone;
        $data['address']     = $request->address;
        $data['email']       = $request->email;
        $data['facebook']    = $request->facebook;
        $data['twitter']     = $request->twitter;
        $data['website']     = $request->website;
        $data['linkedin']    = $request->linkedin;
        $data['paymentkeys'] = json_encode($request->paymentkeys);
        $data['status']     = '1';

        $data['password'] = Hash::make($request->password);
        $data['role']     = 'parent';
      


        if (isset($request->photo) && $request->hasFile('photo')) {
            $path = "uploads/users/student/" . nice_file_name($request->name, $request->photo->extension());
            FileUploader::upload($request->photo, $path, 400, null, 200, 200);
            $data['photo'] = $path;
        }

        // return $request->photo;

        $user = User::create($data);

        if(get_settings('student_email_verification') == 1) {
            $user->sendEmailVerificationNotification();
        }

        Session::flash('success', get_phrase('Parent add successfully'));

        return redirect()->route('admin.parent.index');
    }

    public function parent_update(Request $request, $id = '')
    {
        $validated = $request->validate([
            'name'  => 'required|max:255',
            'email' => "required|email|unique:users,email,$id",
        ]);

        $data['name']        = $request->name;
        $data['about']       = $request->about;
        $data['phone']       = $request->phone;
        $data['address']     = $request->address;
        $data['email']       = $request->email;
        $data['facebook']    = $request->facebook;
        $data['twitter']     = $request->twitter;
        $data['website']     = $request->website;
        $data['linkedin']    = $request->linkedin;
        $data['paymentkeys'] = json_encode($request->paymentkeys);

        if (isset($request->photo) && $request->hasFile('photo')) {
            remove_file(User::where('id', $id)->first()->photo);
            $path = "uploads/users/student/" . nice_file_name($request->name, $request->photo->extension());
            FileUploader::upload($request->photo, $path, 400, null, 200, 200);
            $data['photo'] = $path;
        }

        User::where('id', $id)->update($data);
        Session::flash('success', get_phrase('Parent update successfully'));
        return redirect()->route('admin.parent.index');
    }

    public function parent_delete($id)
    {
        $threads = MessageThread::where('contact_one', $id)
                    ->orWhere('contact_two', $id)
                    ->pluck('id');

        if ($threads->isNotEmpty()) {
            Message::whereIn('thread_id', $threads)->delete();
            MessageThread::whereIn('id', $threads)->delete();
        }

        $query = User::where('id', $id);
        remove_file($query->first()->photo);
        $query->delete();
        return redirect(route('admin.parent.index'))->with('success', get_phrase('User deleted successfully'));
    }









    public function student_enrol()
    {
        return view('admin.enroll.course_enrollment');
    }
    
    
    public function teachers_enrol()
    {
        return view('admin.enroll.teachers_enrol');
    }
    
    function enroll_history_teachers_edit($id){
        return view('admin.enroll.teacher_enroll_edit', ['id' => $id]);
    }
    
    
    public function getBatchDetails_old(Request $request)
{
    $batch = DB::table('batches')->where('id', $request->id)->first();

    if ($batch) {
        return response()->json([
            'level' => $batch->level,
            'language' => $batch->language,
        ]);
    }

    return response()->json(null);
}


public function getBatchDetails(Request $request)
{
    $batches = DB::table('batches')
        ->where('slug', $request->slug)
        ->get(['level', 'language']);

    if ($batches->count() > 0) {
        $levels = $batches->pluck('level')->unique()->values();
        $languages = $batches->pluck('language')->unique()->values();

        return response()->json([
            'success' => true,
            'levels' => $levels,
            'languages' => $languages
        ]);
    } else {
        return response()->json(['success' => false]);
    }
}


public function getCourseDetails_old(Request $request)
{
    $course = DB::table('courses')
        ->where('id', $request->course_id)
        ->first();

    if ($course) {
        // Get batches linked with this course
        $batches = DB::table('batches')
            ->where('course_id', $course->id)
            ->select('slug', 'batch')
            ->orderBy('id', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'level' => $course->level,
            'language' => $course->language,
            'batches' => $batches
        ]);
    }

    return response()->json(['success' => false]);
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
            'level'    => ucfirst($course->level),
            'language' => ucfirst($course->language),
            'batches'  => $batches
        ]);
    }

    return response()->json(['success' => false, 'message' => 'Course not found']);
}



public function studentenrollHistoryAjax(Request $request)
{
    $query = DB::table('enrollments');
    $queryforcourses = DB::table('courses');

    if ($request->search) {
        $queryforcourses->where(function($q) use ($request) {
            $q->where('name', 'like', '%'.$request->search.'%')
              ->orWhere('email', 'like', '%'.$request->search.'%');
        });
    }

    if ($request->course) {
        $query->where('course_id', $request->course);
    }

    if ($request->level) {
        $query->where('level', $request->level);
    }

    if ($request->language) {
        $query->where('language', $request->language);
    }

    $enroll_history = $query->orderBy('id', 'desc')->paginate(10);

    return view('admin.enroll.student_enroll_table_history', compact('enroll_history'))->render();
}







// Route: admin.getBatchDetails
public function getBatchDetails2(Request $request)
{
    $batch = DB::table('batches')->where('slug', $request->slug)->first();

    if (!$batch) {
        return response()->json(['success' => false]);
    }

    // Course fetch (yahan single course_id hai, agar multiple ids comma separated hote to explode karna padta)
    $course = DB::table('courses')->where('id', $batch->course_id)->first();

    return response()->json([
        'success'   => true,
        'courses'   => $course ? [ ['id' => $course->id, 'title' => $course->title] ] : [],
        'levels'    => [$batch->level],
        'languages' => [$batch->language],
    ]);
}






// Route: admin.student.post
public function student_post_old2(Request $request)
{
    $batch = DB::table('batches')->where('slug', $request->batch_id)->first();

    if (!$batch) {
        Session::flash('error', get_phrase('Invalid batch selected'));
        return redirect()->back();
    }

    $batchId = $batch->id;

    foreach ($request->user_id as $userId) {
        foreach ($request->course_id as $courseId) {

            $exists = DB::table('enrollments')
                        ->where('user_id', $userId)
                        ->where('batch_id', $batchId)
                        ->where('course_id', $courseId)
                        ->first();

            if (!$exists) {
                DB::table('enrollments')->insert([
                    'user_id'       => $userId,
                    'batch_id'      => $batchId,
                    'course_id'     => $courseId,
                    'level'   => $request->batch_level,
                    'language'=> $request->batch_language,
                    'entry_date'    => time(),
                    'slug'   => $request->batch_id,
                ]);
            } else {
                DB::table('enrollments')
                    ->where('id', $exists->id)
                    ->update([
                        'batch_id'      => $batchId,
                        'course_id'     => $courseId,
                        'level'   => $request->batch_level,
                        'slug'   => $request->batch_id,
                        'language'=> $request->batch_language,
                        'entry_date'    => time(),
                    ]);
            }
        }
    }

    Session::flash('success', get_phrase('Student added successfully'));
    return redirect()->route('admin.enroll.history');
}



public function student_post(Request $request)
{
    // ✅ Validate required fields
    $request->validate([
        'user_id'   => 'required|array|min:1',
        'course_id' => 'required',
        'level'     => 'required|string',
        'language'  => 'required|string',
        'batch_id'  => 'required|string',
    ]);

    // ✅ Find batch by slug
    $batch = DB::table('batches')->where('slug', $request->batch_id)->first();

    if (!$batch) {
        Session::flash('error', get_phrase('Invalid batch selected'));
        return redirect()->back();
    }

    $batchId = $batch->id;

    // ✅ Loop through each selected student
    foreach ($request->user_id as $userId) {

        // Check if enrollment already exists for this student, course, and batch
        $exists = DB::table('enrollments')
                    ->where('user_id', $userId)
                    ->where('batch_id', $batchId)
                    ->where('course_id', $request->course_id)
                    ->first();

            DB::table('enrollments')->insert([
                'user_id'    => $userId,
                'batch_id'   => $batchId,
                'course_id'  => $request->course_id,
                'level'      => $request->level,
                'language'   => $request->language,
                'entry_date' => now(),
                'slug'       => $request->batch_id,
            ]);
     
    }

    Session::flash('success', get_phrase('Student(s) enrolled successfully'));
    return redirect()->route('admin.enroll.history');
}




    
    
    public function student_get(Request $request)
    {

        $user = User::where('role', 'student')->where('name', 'LIKE', '%' . $request->searchVal . '%')->get();

        foreach ($user as $row) {
            $response[] = ['id' => $row->id, 'text' => $row->name];
        }
        return json_encode($response);
    }

    public function student_post_old(Request $request)
    {
        for ($i = 0; $i < count($request->user_id); $i++) {
            for ($j = 0; $j < count($request->course_id); $j++) {
                $data['user_id']    = $request->user_id[$i];
                $data['batch_id']  = $request->course_id[$j];
                $batch_id = $data['batch_id'];
                $data['entry_date'] = time();

                // $course_details = $course_details = get_course_info($request->course_id[$j]);

                // if ($course_details->expiry_period > 0) {
                //     $days = $course_details->expiry_period * 30;
                //     $data['expiry_date'] = strtotime("+" . $days . " days");
                // } else {
                //     $data['expiry_date'] = null;
                // }

                $user   = Enrollment::where('user_id', $request->user_id[$i])->exists();
                if (!$user) {

                    Enrollment::insert($data);
                }
                else{
                    Enrollment::where('user_id', $request->user_id[$i])
                   ->update([
                      'batch_id' => $batch_id, // yaha apni column value update karna
                     'updated_at' => now(),
                  ]);

                }
            }
        }

        Session::flash('success', get_phrase('Student add successfully'));
        return redirect()->route('admin.enroll.history');
    }
    
    
public function student_post_wrong(Request $request)
{
 
            
$batchId = $request->batch_id; // e.g. 11

// Batch ke sabhi courses nikaalo
$courses = DB::table('batches')
            ->where('id', $batchId)
            ->pluck('course_id'); // yahan se course_ids ka array milega
            

// Har user ke liye loop
foreach ($request->user_id as $userId) {

    // Har course ke liye bhi loop
    foreach ($courses as $courseId) {

        $exists = DB::table('enrollments')
                    ->where('user_id', $userId)
                    ->where('batch_id', $batchId)
                    ->where('course_id', $courseId)
                    ->first();

        if (!$exists) {
            DB::table('enrollments')->insert([
                'user_id'    => $userId,
                'batch_id'   => $batchId,
                'course_id'  => $courseId, // yahan course_id bhi store hoga
                'entry_date' => time(),
            ]);
        } 
        
        
        
        else {
            DB::table('enrollments')
                ->where('id', $exists->id)
                ->update([
                    'entry_date' => time(),
                    'batch_id'   => $batchId,
                    'course_id'  => $courseId, // yahan course_id bhi store hoga
                ]);
        }
    }
}

Session::flash('success', get_phrase('Student added successfully'));
return redirect()->route('admin.enroll.history');

    
    
}



public function student_post_basi(Request $request)
{
    // Slug se batch details nikale
    $batch = DB::table('batches')->where('slug', $request->batch_id)->first();

    if (!$batch) {
        Session::flash('error', get_phrase('Invalid batch selected'));
        return redirect()->back();
    }

    $batchId = $batch->id;

    // Agar ek batch me ek se zyada course ho to unhe nikaalo
    $courses = DB::table('batches')
                ->where('id', $batchId)
                ->pluck('course_id');

    // Har user ke liye loop
    foreach ($request->user_id as $userId) {
        foreach ($courses as $courseId) {

            $exists = DB::table('enrollments')
                        ->where('user_id', $userId)
                        ->where('batch_id', $batchId)
                        ->where('course_id', $courseId)
                        ->first();

            if (!$exists) {
                DB::table('enrollments')->insert([
                    'user_id'       => $userId,
                    'batch_id'      => $batchId,
                    'slug'      => $request->batch_id,
                    'course_id'     => $courseId,
                    'level'   => $request->batch_level,
                    'language'=> $request->batch_language,
                    'entry_date'    => time(),
                ]);
            } else {
                DB::table('enrollments')
                    ->where('id', $exists->id)
                    ->update([
                        'batch_id'      => $batchId,
                        'slug'      => $request->batch_id,
                        'course_id'     => $courseId,
                        'level'   => $request->batch_level,
                        'language'=> $request->batch_language,
                        'entry_date'    => time(),
                    ]);
            }
        }
    }

    Session::flash('success', get_phrase('Student added successfully'));
    return redirect()->route('admin.enroll.history');
}



    
    
    
    public function teachers_post_old(Request $request)
{
    $user_ids = (array) $request->user_id; // multiple teachers ke liye array banaye rakho

    foreach ($user_ids as $user_id) {
        $data['user_id']    = $user_id;
        $data['slug']   = $request->batch_id; // single value
        $data['batch_id']   = $request->batch_id; // single value
        $data['entry_date'] = time();
        $data['days']       = $request->days;
        $data['level']      = $request->batch_level;
        $data['language']   = $request->batch_language;

        $userExists = Enrollments2::where('user_id', $user_id)
            ->where('batch_id', $request->batch_id)
            ->exists();

        if (!$userExists) {
            Enrollments2::insert($data);
        }
    }

    Session::flash('success', get_phrase('Teacher added successfully'));
    return redirect()->route('admin.enroll_teachers.history');
}


public function teachers_post(Request $request)
{
    $request->validate(['user_id' => 'required', 'user_id.*' => 'integer|exists:users,id', 'batch_id' => 'required']);
    $user_ids = (array) $request->user_id; // multiple teachers ke liye array banaye rakho
    
    // return $request->batch_id;


    // batch record nikaalo taaki slug use kar sako
    $batch = DB::table('batches')
        ->where('id', $request->batch_id)
        ->first();
        
    $bathchD = DB::table('batches')
        ->where('slug', $request->batch_id)
        ->get();    
      
    $duration = 30;
    $batch_days = '';
    
    foreach($bathchD as $bathchDAr){
        $batch_days = $bathchDAr->batch_days;
        $duration = $bathchDAr->duration;
    }
    
    // return $request->batch_id;
    // return $batch_days;

    foreach ($user_ids as $user_id) {
        $data = [
            'user_id'    => $user_id,
            'course_id'  => $request->course_id,     // new: course id
            // 'batch_id'   => $request->batch_id,      // batch ka id
            'slug'       => $request->batch_id, // batch slug
            'entry_date' => time(),
            'days'       => $request->days,
            'level'      => $request->batch_level,
            'language'   => $request->batch_language,
            'duration'   => $duration,
            'batch_days'   => $batch_days,
        ];

        $userExists = Enrollments2::where('user_id', $user_id)
            ->where('batch_id', $request->batch_id)
            ->exists();

        if (!$userExists) {
            Enrollments2::insert($data);
        }
    }

    Session::flash('success', get_phrase('Teacher enrolled successfully'));
    return redirect()->route('admin.enroll_teachers.history');
}



    
    
    
    public function teachers_update_old(Request $request)
    {
        
        for ($i = 0; $i < count($request->user_id); $i++) {
    for ($j = 0; $j < count($request->batch_id); $j++) {
        $data = [
            'user_id'    => $request->user_id[$i],
            'batch_id'   => $request->batch_id[$j],
            'entry_date' => time(),
            'days'       => $request->days,
            'id'         => $request->id,
        ];

        $user = Enrollments2::where('user_id', $request->user_id[$i])
                 ->where('batch_id', $request->batch_id[$j])
                 ->exists();

        if (!$user) {
            Enrollments2::insert($data);
        } else {
            // 🔹 यहां update की query डालें:
            Enrollments2::where('user_id', $request->user_id[$i])
                ->where('batch_id', $request->batch_id[$j])
                ->update([
                    'entry_date' => time(),
                    'days'       => $request->days,
                    'id'         => $request->id,
                ]);
        }
    }
}

        

        Session::flash('success', get_phrase('Teacher update successfully'));
        return redirect()->route('admin.enroll_teachers.history');
    }
    
    
    

public function teachers_update(Request $request)
{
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
    return redirect()->route('admin.enroll_teachers.history');
}








public function students_update(Request $request)
{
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
            DB::table('enrollments')
                ->where('id', $request->id)
                ->update([
                    'user_id'    => $userId,
                    'slug'   => $batchId,
                    'course_id'   => $request->course_id,
                    'days'       => $request->days,
                    'level'      => $request->level,
                    'language'   => $request->language,
                    // 'entry_date' => time(),
                ]);
        }
    }

    Session::flash('success', get_phrase('Student updated successfully'));
    return redirect()->route('admin.enroll.history');
}


    
    
    
    

    public function enroll_history_old(Request $request)
    {
        if ($request->eDateRange) {
            $date                        = explode('-', $request->eDateRange);
            $start_date                  = strtotime($date[0] . ' 00:00:00');
            $end_date                    = strtotime($date[1] . ' 23:59:59');
            $page_data['start_date']     = $start_date;
            $page_data['end_date']       = $end_date;
            $page_data['enroll_history'] = Enrollment::where('entry_date', '>=', $start_date)
                ->where('entry_date', '<=', $end_date)->where('batch_id', null)
                ->paginate(10)->appends($request->query());
        } else {
            $start_date                  = strtotime('first day of this month ');
            $end_date                    = strtotime('last day of this month');
            $page_data['start_date']     = $start_date;
            $page_data['end_date']       = $end_date;
            $page_data['enroll_history'] = Enrollment::where('entry_date', '>=', $start_date)
                ->where('entry_date', '<=', $end_date)->paginate(10);
        }
        return view('admin.enroll.enroll_history', $page_data);
    }
    
    
    public function enroll_history(Request $request)
{
    if ($request->eDateRange) {
        $date = explode('-', $request->eDateRange);

        // Trim whitespace to avoid parsing issues
        $start_date = date('Y-m-d 00:00:00', strtotime(trim($date[0])));
        $end_date   = date('Y-m-d 23:59:59', strtotime(trim($date[1])));

        $page_data['start_date'] = strtotime($start_date);
        $page_data['end_date']   = strtotime($end_date);

        $page_data['enroll_history'] = Enrollment::whereBetween('entry_date', [$start_date, $end_date])
            ->whereNull('batch_id')
            ->paginate(10)
            ->appends($request->query());
    } else {
        $start_date = date('Y-m-d 00:00:00', strtotime('first day of this month'));
        $end_date   = date('Y-m-d 23:59:59', strtotime('last day of this month'));

        $page_data['start_date'] = strtotime($start_date);
        $page_data['end_date']   = strtotime($end_date);

        $page_data['enroll_history'] = Enrollment::whereBetween('entry_date', [$start_date, $end_date])
            ->paginate(10);
    }

    return view('admin.enroll.enroll_history', $page_data);
}

    
    
    
    public function enroll_history_teachers_old(Request $request)
    {
        if ($request->eDateRange) {
            $date                        = explode('-', $request->eDateRange);
            $start_date                  = strtotime($date[0] . ' 00:00:00');
            $end_date                    = strtotime($date[1] . ' 23:59:59');
            $page_data['start_date']     = $start_date;
            $page_data['end_date']       = $end_date;
            $page_data['enroll_history'] = Enrollments2::where('entry_date', '>=', $start_date)
                ->where('entry_date', '<=', $end_date)
                ->paginate(10)->appends($request->query());
        } else {
            $start_date                  = strtotime('first day of this month ');
            $end_date                    = strtotime('last day of this month');
            $page_data['start_date']     = $start_date;
            $page_data['end_date']       = $end_date;
            $page_data['enroll_history'] = Enrollments2::where('entry_date', '>=', $start_date)
                ->where('entry_date', '<=', $end_date)->paginate(10);
        }
        return view('admin.enroll.enroll_history_teachers', $page_data);
        
        
        
        
    }
    
    
    function teachers_enroll_history_edit($id){
        return view('admin.enroll.student_enroll_history_edit', ['id' => $id]);
    }
    
    
    
    public function enroll_history_teachers(Request $request)
{
    $query = DB::table('enrollments2s');

    if ($request->search) {
        $query->whereIn('user_id', function($q) use ($request) {
            $q->select('id')->from('users')
              ->where('name', 'like', "%{$request->search}%")
              ->orWhere('email', 'like', "%{$request->search}%");
        });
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

    $enroll_history = $query->paginate(10);

    $courses = DB::table('courses')->get();

    return view('admin.enroll.enroll_history_teachers', compact('enroll_history', 'courses'));
}


public function teachers_enroll_history_ajax(Request $request)
{
    $query = DB::table('enrollments2s');

    if ($request->search) {
        $query->whereIn('user_id', function($q) use ($request) {
            $q->select('id')->from('users')
              ->where('name', 'like', "%{$request->search}%")
              ->orWhere('email', 'like', "%{$request->search}%");
        });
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

    $enroll_history = $query->orderByDesc('id')->paginate(10);

    return view('admin.enroll.enroll_teachers_history_table', compact('enroll_history'))->render();
    
}







public function getStudentCourses(Request $request)
{
    $studentId = $request->student_id;
    $courses = DB::table('enrollments')
        ->join('courses', 'enrollments.course_id', '=', 'courses.id')
        ->select('courses.id', 'courses.title')
        ->where('enrollments.user_id', $studentId)
        ->distinct()
        ->get();

    return response()->json(['courses' => $courses]);
}

public function getStudentCourseDetails(Request $request)
{
    $courseId = $request->course_id;
    // return $courseId;

    $levels = DB::table('courses')->where('id', $courseId)->pluck('level')->unique()->values();
    $languages = DB::table('courses')->where('id', $courseId)->pluck('language')->unique()->values();

    $batches = DB::table('batches')
        ->select('slug', 'batch')
        ->where('course_id', $courseId)
        ->orderBy('id', 'desc')
        ->get();

    return response()->json([
        'levels' => $levels,
        'languages' => $languages,
        'batches' => $batches
    ]);
}



    
    
    
    

    public function enroll_history_delete($id)
    {

        Enrollment::where('id', $id)->delete();
        Session::flash('success', get_phrase('Enroll delete successfully'));
        return redirect()->back();
    }
    
    
    function teachers_enroll_history_delete($id){
        Enrollments2::where('id', $id)->delete();
        Session::flash('success', get_phrase('Enroll delete successfully'));
        return redirect()->back();
    }

    public function manage_profile()
    {
        return view('admin.profile.index');
    }
    public function manage_profile_update(Request $request)
    {
        if ($request->type == 'general') {
            $profile['name']      = $request->name;
            $profile['email']     = $request->email;
            $profile['facebook']  = $request->facebook;
            $profile['linkedin']  = $request->linkedin;
            $profile['twitter']  = $request->twitter;
            $profile['about']     = $request->about;
            $profile['skills']    = $request->skills;
            $profile['biography'] = $request->biography;

            if ($request->photo) {
                if (isset($request->photo) && $request->photo != '') {
                    $profile['photo'] = "uploads/users/admin/" . nice_file_name($request->title, $request->photo->extension());
                    FileUploader::upload($request->photo, $profile['photo'], 400, null, 200, 200);
                }
            }
            User::where('id', auth()->user()->id)->update($profile);
        } else {
            $old_pass_check = Auth::attempt(['email' => auth()->user()->email, 'password' => $request->current_password]);

            if (!$old_pass_check) {
                Session::flash('error', get_phrase('Current password wrong.'));
                return redirect()->back();
            }

            if ($request->new_password != $request->confirm_password) {
                Session::flash('error', get_phrase('Confirm password not same'));
                return redirect()->back();
            }

            $password = Hash::make($request->new_password);
            User::where('id', auth()->user()->id)->update(['password' => $password]);
        }
        Session::flash('success', get_phrase('Your changes has been saved.'));
        return redirect()->back();
    }
}
