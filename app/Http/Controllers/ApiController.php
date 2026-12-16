<?php

namespace App\Http\Controllers;

use App\Models\CartItem;
use App\Models\Category;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Language;
use App\Models\Live_class;
use App\Models\User;
use App\Models\Wishlist;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Str;
use App\Models\FileUploader;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use DB;
use Illuminate\Support\Facades\Log;

class ApiController extends Controller
{

    /**
     * Resolve the API user from a Sanctum token (Authorization: Bearer, or auth_token param for legacy app builds).
     * Tokens are stored hashed; plaintext lookups were removed. Device-pending tokens only work when $allowPending.
     */
    protected function resolveApiUser(Request $request, ?string $tokenOverride = null, bool $allowPending = false): ?User
    {
        $token = $tokenOverride ?: $request->bearerToken() ?: $request->input('auth_token');
        if (!is_string($token) || $token === '') {
            return null;
        }

        $accessToken = \Laravel\Sanctum\PersonalAccessToken::findToken($token);
        if (!$accessToken || !($accessToken->tokenable instanceof User)) {
            return null;
        }
        if ($accessToken->expires_at && $accessToken->expires_at->isPast()) {
            return null;
        }
        if (!$allowPending && !$accessToken->can('*')) {
            return null;
        }

        $user = $accessToken->tokenable;
        if ((int) $user->status !== 1) {
            return null;
        }
        return $user;
    }

    /** Like resolveApiUser but ends the request with a JSON 401 instead of returning null. */
    protected function apiUserOrFail(Request $request): User
    {
        $user = $this->resolveApiUser($request);
        if (!$user) {
            throw new \Illuminate\Http\Exceptions\HttpResponseException(
                response()->json(['status' => false, 'validity' => 0, 'message' => 'Unauthorized'], 401)
            );
        }
        return $user;
    }

    //student login function
    public function login(Request $request)
    {
        $fields = $request->validate([
            'email' => 'required|string|max:255',
            'password' => 'required|string|max:255',
            'device_id' => 'nullable|string|max:128',
        ]);

        $user = User::where('email', $fields['email'])->where('status', 1)->first();

        // Same response for unknown user and wrong password (no account enumeration)
        if (!$user || !Hash::check($fields['password'], $user->password) || $user->role !== 'student') {
            return response()->json([
                'message' => 'Invalid credentials!',
                'validity' => 0,
                'device_verification' => 'Invalid credentials',
            ], 401);
        }

        if (get_settings('student_email_verification') == 1 && !$user->email_verified_at) {
            return response()->json([
                'message' => 'Please verify your email address first.',
                'validity' => 0,
                'device_verification' => 'Please verify your email address first',
            ], 403);
        }

        // --- device trust ---
        $deviceId   = preg_replace('/[^A-Za-z0-9\-_]/', '', (string) ($fields['device_id'] ?? ''));
        $deviceHash = hash('sha256', $deviceId !== '' ? $deviceId : ('ua:' . $request->userAgent()));
        $now        = now();
        $trusted    = DB::table('mobile_devices')->where('user_id', $user->id)->where('device_hash', $deviceHash)->whereNotNull('verified_at')->first();
        $hasTrusted = DB::table('mobile_devices')->where('user_id', $user->id)->whereNotNull('verified_at')->exists();

        $needsVerification = false;
        if ($trusted) {
            DB::table('mobile_devices')->where('id', $trusted->id)->update(['last_seen_at' => $now, 'ip' => $request->ip(), 'updated_at' => $now]);
        } elseif (!$hasTrusted) {
            // first ever device is trusted automatically
            DB::table('mobile_devices')->updateOrInsert(
                ['user_id' => $user->id, 'device_hash' => $deviceHash],
                ['verified_at' => $now, 'last_seen_at' => $now, 'ip' => $request->ip(), 'created_at' => $now, 'updated_at' => $now]
            );
        } else {
            $needsVerification = true;
            DB::table('mobile_devices')->updateOrInsert(
                ['user_id' => $user->id, 'device_hash' => $deviceHash],
                ['verified_at' => null, 'ip' => $request->ip(), 'created_at' => $now, 'updated_at' => $now]
            );
        }

        $expires = now()->addDays(30);
        $token   = $user->createToken('mobile:' . $deviceHash, $needsVerification ? ['device-pending'] : ['*'], $expires)->plainTextToken;

        if ($needsVerification) {
            $this->sendDeviceCode($user, $deviceHash);
        }

        $nameParts = explode(' ', trim((string) $user->name), 2);

        return response()->json([
            'message' => $needsVerification ? 'New device detected. Enter the code we emailed you.' : 'Login successful',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'photo' => get_photo('user_image', $user->photo),
                'role' => $user->role,
            ],
            'token' => $token,
            'user_id' => (string) $user->id,
            'first_name' => $nameParts[0] ?? $user->name,
            'last_name' => $nameParts[1] ?? '',
            'email' => $user->email,
            'role' => $user->role,
            'validity' => 1,
            'device_verification' => $needsVerification ? 'needed-verification' : 'verified',
        ], 200);
    }

    protected function sendDeviceCode(User $user, string $deviceHash): void
    {
        $code = (string) random_int(100000, 999999);
        \Cache::put('devcode:' . $user->id . ':' . $deviceHash, ['hash' => Hash::make($code), 'tries' => 0], now()->addMinutes(15));
        $this->mailCode($user->email, 'Your new-device login code', "Your verification code is {$code}. It expires in 15 minutes. If this was not you, change your password immediately.");
    }

    protected function mailCode(string $to, string $subject, string $body): void
    {
        try {
            \Mail::raw($body, fn($m) => $m->to($to)->subject($subject));
        } catch (\Throwable $e) {
            Log::error('Mail send failed', ['to_hash' => sha1($to), 'error' => $e->getMessage()]);
        }
    }

    public function signup(Request $request)
    {
        $fullName = $request->name ?: trim(($request->first_name ?? '') . ' ' . ($request->last_name ?? ''));
        $input = array_merge($request->all(), ['name' => $fullName]);

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => $request->has('password_confirmation')
                ? ['required', 'confirmed', Rules\Password::defaults()]
                : ['required', Rules\Password::defaults()],
        ];
        $validator = Validator::make($input, $rules);
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'status' => 0,
                'validity' => false,
                'message' => $validator->errors()->first(),
                'validationError' => $validator->errors(),
            ], 422);
        }

        $user_data = [
            'name' => $fullName,
            'email' => $request->email,
            'role' => 'student',
            'status' => 1,
            'password' => Hash::make($request->password),
        ];

        $verify = get_settings('student_email_verification') == 1;
        if (!$verify) {
            $user_data['email_verified_at'] = date('Y-m-d H:i:s');
        }

        $user = User::create($user_data);

        if ($user && $verify) {
            $this->sendEmailCode($user);
        }

        return response()->json([
            'success' => (bool) $user,
            'status' => $user ? 1 : 0,
            'validity' => (bool) $user,
            'email_verification' => $verify ? 'enable' : 'disable',
            'message' => $verify ? 'Account created. Enter the code we emailed you.' : 'user create successfully',
        ], 200);
    }

    protected function sendEmailCode(User $user): void
    {
        $code = (string) random_int(100000, 999999);
        \Cache::put('emailcode:' . $user->id, ['hash' => Hash::make($code), 'tries' => 0], now()->addMinutes(30));
        $this->mailCode($user->email, 'Verify your email address', "Your email verification code is {$code}. It expires in 30 minutes.");
    }

    public function signup1(Request $request)
    {
        // send a type = registration with this api
        try {
            // Validation rules
            $rules = [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
                'password' => ['required', 'confirmed', Rules\Password::defaults()],
            ];

            // Validate the request
            $validator = Validator::make($request->all(), $rules);
            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'errors' => $validator->errors(),
                ], 422);
            }

            // Prepare user data
            $user_data = [
                'name' => $request->name,
                'email' => $request->email,
                'role' => 'student',
                'status' => 1,
                'password' => Hash::make($request->password),
            ];

            // Check if email verification is required
            $verificationRequired = get_settings('student_email_verification') ?? 0;
            if ($verificationRequired != 1) {
                $user_data['email_verified_at'] = now();
            }

            // Create the user
            $user = User::create($user_data);

            // Send email verification if required
            if ($verificationRequired == 1) {
                $user->sendEmailVerificationNotification();
            }

            // Return success response
            return response()->json([
                'success' => true,
                'message' => 'User created successfully',
                'data' => $user,
            ], 201);

        } catch (\Exception $e) {
            // Log the error for debugging
            Log::error('Error during signup: ' . $e->getMessage());

            // Return error response
            return response()->json([
                'success' => false,
                'message' => 'An error occurred while creating the user.',
            ], 500);
        }
    }

//     public function signup(Request $request)
// {
//     $response = [];

//     $rules = [
//         'name' => ['required', 'string', 'max:255'],
//         'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
//         'password' => ['required', 'confirmed', Rules\Password::defaults()],
//     ];

//     $validator = Validator::make($request->all(), $rules);
//     if ($validator->fails()) {
//         return response()->json(['validationError' => $validator->errors()], 422);
//     }

//     $user_data = [
//         'name' => $request->name,
//         'email' => $request->email,
//         'role' => 'student',
//         'status' => 1,
//         'password' => Hash::make($request->password),
//     ];

//     if (get_settings('student_email_verification') != 1) {
//         $user_data['email_verified_at'] = now();
//     }

//     $user = User::create($user_data);

//     if (get_settings('student_email_verification') == 1) {
//         $user->sendEmailVerificationNotification();
//     }

//     if ($user) {
//         $response = [
//             'success' => true,
//             'message' => 'User created successfully',
//         ];
//     } else {
//         $response = [
//             'success' => false,
//             'message' => 'User creation failed',
//         ];
//     }

//     event(new Registered($user));

//     return response()->json($response);
// }

    //student logout function
    public function logout(Request $request)
    {
        $token = $request->bearerToken() ?: $request->input('auth_token');
        if ($token && ($access = \Laravel\Sanctum\PersonalAccessToken::findToken($token))) {
            $access->delete();
        }

        return response()->json([
            'message' => 'Logged out successfully.',
        ], 200);
    }

    // forgot password
    // public function forgot_password(Request $request): RedirectResponse
    // {
    //     $request->validate([
    //         'email' => 'required|email',
    //     ]);

    //     // We will send the password reset link to this user. Once we have attempted
    //     // to send the link, we will examine the response then see the message we
    //     // need to show to the user. Finally, we'll send out a proper response.
    //     $status = Password::sendResetLink(
    //         $request->only('email')
    //     );

    //     if ($status == Password::RESET_LINK_SENT) {
    //         return back()->with('status', __($status));
    //     }

    //     throw ValidationException::withMessages([
    //         'email' => [trans($status)],
    //     ]);
    // }


    public function forgot_password(Request $request)
    {
        $response = [];

        $request->validate([
            'email' => ['required', 'email'],
        ]);

        $status = Password::sendResetLink($request->only('email'));

        if ($status == Password::RESET_LINK_SENT) {
            $response['success'] = true;
            $response['message'] = 'Reset Password Link sent successfully to your email.';
            return response()->json($response, 200);
        }

        $response['success'] = false;
        $response['message'] = 'Failed to send Reset Password Link. Please check the email and try again.';
        return response()->json($response, 400);
    }


    // update user data
    public function update_userdata(Request $request)
    {
        $response = array();
        $token = $request->bearerToken() ?: $request->input('auth_token');

        if (isset($token) && $token != '') {
            $user_id = $this->apiUserOrFail($request)->id;

            if ($request->name != "") {
                $data['name'] = htmlspecialchars($request->name, ENT_QUOTES, 'UTF-8');
            } else {
                $response['status'] = 'failed';
                $response['error_reason'] = 'Name cannot be empty';
                return $response;
            }

            $data['biography'] = $request->biography;
            $data['about'] = $request->about;
            $data['address'] = $request->address;
            $data['facebook'] = htmlspecialchars($request->facebook, ENT_QUOTES, 'UTF-8');
            $data['twitter'] = htmlspecialchars($request->twitter, ENT_QUOTES, 'UTF-8');
            $data['linkedin'] = htmlspecialchars($request->linkedin, ENT_QUOTES, 'UTF-8');

            if ($request->hasFile('photo')) {
                $file = $request->file('photo');
                $file_name = Str::random(20) . '.' . $file->getClientOriginalExtension();
                $path = 'assets/upload/users/' . $this->apiUserOrFail($request)->role . '/' . $file_name;

                // Assuming FileUploader::upload() is a method that uploads the file
                FileUploader::upload($file, $path, null, null, 300);

                // Save the path to the database
                $data['photo'] = $path;
            }

            User::where('id', $user_id)->update($data);

            $user = $this->resolveApiUser($request);
            $user->photo = get_photo('user_image', $user->photo);

            $updated_user = User::find($user_id);
            $updated_user['photo'] = url('public/' . $updated_user['photo']);

            $response['status'] = 'success';
            $response['user'] = $updated_user;
            $response['error_reason'] = 'None';

        } else {
            $response['status'] = 'failed';
            $response['error_reason'] = 'Unauthorized login';
        }

        return $response;
    }

    //
    public function top_courses($top_course_id = "")
    {
        $query = Course::orderBy('id', 'desc')->where('status', 'active')->limit(10)->get();

        if ($top_course_id != "") {
            $query->where('id', $top_course_id);
        }

        $result = course_data($query);

        return $result;
    }

    public function all_categories()
    {
        $all_categories = array();
        $categories = Category::where('parent_id', 0)->get();
        foreach ($categories as $key => $category) {
            $all_categories[$key] = $category;
            $all_categories[$key]['name'] = $category['title'];
            $all_categories[$key]['thumbnail'] = get_photo('category_thumbnail', $category['thumbnail']);
            $all_categories[$key]['number_of_courses'] = get_category_wise_courses($category['id'])->count();

            $all_categories[$key]['number_of_sub_categories'] = $category->childs->count();

            // $sub_categories = $category->childs;
        }
        return $all_categories;
    }

    // Get categories
    public function categories($category_id = "")
    {
        if ($category_id != "") {
            $categories = Category::where('id', $category_id)->get();
        } else {
            $categories = Category::where('parent_id', 0)->get();
        }
        foreach ($categories as $key => $category) {
            $categories[$key]['name'] = $category['title'];
            $categories[$key]['thumbnail'] = get_photo('category_thumbnail', $category['thumbnail']);
            $categories[$key]['number_of_courses'] = get_category_wise_courses($category['id'])->count();

            $categories[$key]['number_of_sub_categories'] = $category->childs->count();
        }
        return $categories;
    }

    // Fetch all the categories
    public function category_details(Request $request)
    {

        $response = array();
        $categories = array();
        $categories = sub_categories($request->category_id);

        // $response['sub_categories'] = $categories;

        $response[0]['sub_categories'] = $categories;

        $courses = get_category_wise_courses($request->category_id);

        $response[0]['courses'] = course_data($courses);

        // foreach ($response as $key => $resp) {
        //     $response[$key]['sub_categories'] = $categories;
        // }

        return $response;

        // $response['courses'] = $result;

        // return $response;
    }

    // Fetch all the categories
    public function sub_categories($parent_category_id = "")
    {

        $categories = array();
        $categories = sub_categories($parent_category_id);

        return $categories;
    }

    // Fetch all the courses belong to a certain category
    public function category_wise_course(Request $request)
    {
        $category_id = $request->category_id;
        $courses = get_category_wise_courses($category_id);

        $result = course_data($courses);

        return $result;
    }
    // Fetch all the courses belong to a certain category
    public function category_subcategory_wise_course(Request $request)
    {
        $category_id = $request->category_id;
        $courses = get_category_wise_courses($category_id);
        $sub = Category::where('parent_id', $category_id)->where('status', 'active')->get();

        $result = course_data($courses);

        return $result;
    }

    // Filter course
    public function filter_course(Request $request)
    {
        // $courses = $this->api_model->filter_course();
        // $this->set_response($courses, REST_Controller::HTTP_OK);

        $selected_category = $request->selected_category;
        $selected_price = $request->selected_price;
        $selected_level = $request->selected_level;
        $selected_language = $request->selected_language;
        $selected_rating = $request->selected_rating;
        $selected_search_string = ltrim(rtrim($request->selected_search_string));

        // $course_ids = array();

        $query = Course::query();

        if ($selected_search_string != "" && $selected_search_string != "null") {
            $query->where('title', 'LIKE', '%' . $selected_search_string . '%');
        }
        if ($selected_category != "all") {
            $query->where('category_id', $selected_category);
        }

        if ($selected_price != "all") {
            if ($selected_price == "paid") {
                $query->where('is_paid', 1);
            } elseif ($selected_price == "free") {
                $query->where('is_paid', 0)
                    ->orWhere('is_paid', null);
            }
        }

        if ($selected_level != "all") {
            $query->where('level', $selected_level);
        }

        if ($selected_language != "all") {
            $query->where('language', $selected_language);
        }

        $query->where('status', 'active');
        $courses = $query->get();

        // foreach ($courses as $course) {
        //     if ($selected_rating != "all") {
        //         $total_rating =  $this->crud_model->get_ratings('course', $course['id'], true)->row()->rating;
        //         $number_of_ratings = $this->crud_model->get_ratings('course', $course['id'])->num_rows();
        //         if ($number_of_ratings > 0) {
        //             $average_ceil_rating = ceil($total_rating / $number_of_ratings);
        //             if ($average_ceil_rating == $selected_rating) {
        //                 array_push($course_ids, $course['id']);
        //             }
        //         }
        //     } else {
        //         array_push($course_ids, $course['id']);
        //     }
        // }

        // This block of codes return the required data of courses
        $result = array();
        $result = course_data($courses);
        return $result;

    }

    // Fetch all the courses belong to a certain category
    public function languages()
    {
        $response = array();
        $languages = Language::select('name')->distinct()->get();

        foreach ($languages as $key => $language) {
            $response[$key]['id'] = $key + 1;
            $response[$key]['value'] = $language->name;
            $response[$key]['displayedValue'] = ucfirst($language->name);
        }

        return $response;
    }

    // Filter course
    public function courses_by_search_string(Request $request)
    {
        $search_string = $request->search_string;

        $courses = Course::where('title', 'LIKE', "%{$search_string}%")->where('status', 'active')->get();
        $response = course_data($courses);

        return $response;
    }

    // Course Details
    public function course_details_by_id(Request $request)
    {

        $response = array();

        $course_id = $request->course_id;

        $user = $this->resolveApiUser($request);
        $user_id = $user ? $user->id : 0;

        if ($user_id > 0) {
            $response = course_details_by_id($user_id, $course_id);
        } else {
            $response = course_details_by_id(0, $course_id);
        }
        return $response;

    }

    //Protected APIs. This APIs will require Authorization.
    // My Courses API
    public function my_courses(Request $request)
    {
        $token = $request->bearerToken() ?: $request->input('auth_token');

        if (isset($token) && $token != '') {
            $user_id = $this->apiUserOrFail($request)->id;

            $my_courses = array();
            $my_courses_ids = Enrollment::where('user_id', $user_id)->orderBy('id', 'desc')->get();
            foreach ($my_courses_ids as $my_courses_id) {
                $course_details = Course::find($my_courses_id['course_id']);
                if ($course_details)
                    array_push($my_courses, $course_details);
            }

            $my_courses = course_data($my_courses);

            foreach ($my_courses as $key => $my_course) {
                if (isset($my_course['id']) && $my_course['id'] > 0) {
                    $my_courses[$key]['completion'] = round(course_progress($my_course['id'], $user_id));
                    $my_courses[$key]['total_number_of_lessons'] = count(get_lessons('course', $my_course['id']));
                    $my_courses[$key]['total_number_of_completed_lessons'] = get_completed_number_of_lesson($user_id, 'course', $my_course['id']);
                } else {
                    unset($my_courses[$key]);
                }
            }

            return $my_courses;

        } else {

        }
    }

    // My Courses API
    public function my_wishlist(Request $request)
    {
        $token = $request->bearerToken() ?: $request->input('auth_token');

        if (isset($token) && $token != '') {
            $user_id = $this->apiUserOrFail($request)->id;
            $wishlist = Wishlist::where('user_id', $user_id)->pluck('course_id');
            $wishlists = json_decode($wishlist);

            if (sizeof($wishlists) > 0) {
                $courses = Course::whereIn('id', $wishlists)->get();
                $response = course_data($courses);
            } else {
                $response = array();
            }
        } else {
            return response()->json(['message' => 'Unauthorized'], 401);
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        return $response;
    }

    // Remove from wishlist
    public function toggle_wishlist_items(Request $request)
    {
        $token = $request->bearerToken() ?: $request->input('auth_token');

        if (isset($token) && $token != '') {
            $user_id = $this->apiUserOrFail($request)->id;

            $status = "";
            $course_id = $request->course_id;
            $wishlists = array();
            $check_status = Wishlist::where('course_id', $course_id)->where('user_id', $user_id)->first();
            if (empty($check_status)) {
                $wishlist = new Wishlist();
                $wishlist->course_id = $request->course_id;
                $wishlist->user_id = $user_id;
                $wishlist->save();
                $status = "added";
            } else {
                Wishlist::where('user_id', $user_id)->where('course_id', $request->course_id)->delete();
                $status = "removed";
            }
            // $this->my_wishlist($user_id);
            $response['status'] = $status;
            return $response;

        } else {
            return response()->json([
                'message' => 'Please login first',
            ], 400);
        }
    }

    // Get all the sections
    public function sections(Request $request)
    {

        $token = $request->bearerToken() ?: $request->input('auth_token');

        if (isset($token) && $token != '') {
            $user = $this->resolveApiUser($request);
            if (!$user) {
                return response()->json(['message' => 'Unauthorized'], 401);
            }
            $user_id = $user->id;
            $course_id = $request->course_id;
            $course = Course::find($course_id);
            if (!$course) {
                return response()->json(['message' => 'Not found'], 404);
            }
            if (!($course->user_id == $user->id || !$course->is_paid || enroll_status($course->id, $user->id) === 'valid')) {
                return response()->json(['message' => 'You are not enrolled in this course.'], 403);
            }
            $response = sections($course_id, $user_id);
        } else {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        return $response;
    }

    // password reset
    public function update_password(Request $request)
    {

        $token = $request->bearerToken() ?: $request->input('auth_token');
        $response = array();

        if (isset($token) && $token != '') {
            $auth = $this->resolveApiUser($request);

            // The passwords matches
            if (!Hash::check($request->get('current_password'), $auth->password)) {
                $response['status'] = 'failed';
                $response['message'] = 'Current Password is Invalid';

                return $response;
            }

            // Current password and new password same
            if (strcmp($request->get('current_password'), $request->new_password) == 0) {
                $response['status'] = 'failed';
                $response['message'] = 'New Password cannot be same as your current password.';

                return $response;
            }

            // Current password and new password same
            if (strcmp($request->get('confirm_password'), $request->new_password) != 0) {
                $response['status'] = 'failed';
                $response['message'] = 'New Password is not same as your confirm password.';

                return $response;
            }

            $user = User::find($auth->id);
            $user->password = Hash::make($request->new_password);
            $user->save();

            $response['status'] = 'success';
            $response['message'] = 'Password Changed Successfully';

            return $response;

        } else {
            $response['status'] = 'failed';
            $response['message'] = 'Please login first';

            return $response;
        }
    }

    public function account_disable(Request $request)
    {

        $token = $request->bearerToken() ?: $request->input('auth_token');
        $response = array();

        if (isset($token) && $token != '') {
            $auth = $this->resolveApiUser($request);

            $account_password = $request->get('account_password');

            // The passwords matches
            if (Hash::check($account_password, $auth->password)) {
                User::where('id', $auth->id)->update([
                    'status' => 0,
                ]);
                $response['validity'] = 1;
                $response['message'] = 'Account has been removed';

            } else {
                $response['validity'] = 0;
                $response['message'] = 'Mismatch password';
            }
        }

        return $response;
    }

    public function cart_list(Request $request)
    {
        $token = $request->bearerToken() ?: $request->input('auth_token');
        $cart_items = array();

        if (isset($token) && $token != '') {
            $auth = $this->resolveApiUser($request);
            $my_courses_ids = CartItem::where('user_id', $auth->id)->get();

            foreach ($my_courses_ids as $my_courses_id) {
                $course_details = Course::find($my_courses_id['course_id']);
                array_push($cart_items, $course_details);
            }

            $cart_items = course_data($cart_items);
        }

        return $cart_items;
    }

    // Toggle from cart list
    public function toggle_cart_items(Request $request)
    {
        $token = $request->bearerToken() ?: $request->input('auth_token');

        if (isset($token) && $token != '') {
            $user_id = $this->apiUserOrFail($request)->id;

            $status = "";
            $course_id = $request->course_id;
            $cart_items = array();
            $check_status = CartItem::where('course_id', $course_id)->where('user_id', $user_id)->first();
            if (empty($check_status)) {
                $cart_item = new CartItem();
                $cart_item->course_id = $request->course_id;
                $cart_item->user_id = $user_id;
                $cart_item->save();
                $status = "added";
            } else {
                CartItem::where('user_id', $user_id)->where('course_id', $request->course_id)->delete();
                $status = "removed";
            }
            // $this->my_wishlist($user_id);
            $response['status'] = $status;
            return $response;

        }
    }

    public function save_course_progress(Request $request)
    {
        $token = $request->bearerToken() ?: $request->input('auth_token');

        if (isset($token) && $token != '') {
            $user_id = $this->apiUserOrFail($request)->id;

            $lessons = get_lessons('lesson', $request->lesson_id);

            update_watch_history_manually($request->lesson_id, $lessons[0]->course_id, $user_id);

            return course_completion_data($lessons[0]->course_id, $user_id);
        }
    }

    public function live_class_schedules(Request $request)
    {
        $response = array();

        $classes = array();

        $live_classes = Live_class::where('course_id', $request->course_id)->orderBy('class_date_and_time', 'desc')->get();

        foreach ($live_classes as $key => $live_class) {
            $additional_info = json_decode($live_class->additional_info, true);

            $classes[$key]['class_topic'] = $live_class->class_topic;
            $classes[$key]['provider'] = $live_class->provider;
            $classes[$key]['note'] = $live_class->note;
            $classes[$key]['class_date_and_time'] = $live_class->class_date_and_time;
            $classes[$key]['meeting_id'] = $additional_info['id'];
            $classes[$key]['meeting_password'] = $additional_info['password'];
            $classes[$key]['start_url'] = $additional_info['start_url'];
            $classes[$key]['join_url'] = $additional_info['join_url'];
        }

        $response['live_classes'] = $classes;

        $response['zoom_sdk'] = get_settings('zoom_web_sdk');
        $response['zoom_sdk_client_id'] = get_settings('zoom_sdk_client_id');
        $response['zoom_sdk_client_secret'] = get_settings('zoom_sdk_client_secret');

        return $response;
    }

    public function payment(Request $request)
    {
        $response = array();
        $token = $request->bearerToken() ?: $request->input('auth_token');

        if (isset($token) && $token != '') {
            $user = $this->resolveApiUser($request);
            if (!$user) {
                return response()->json(['status' => false, 'message' => 'Invalid token'], 401);
            }
            Auth::login($user);
        }

        if ($request->app_url) {
            session(['app_url' => $request->app_url . '://']);
        }

        return redirect(route('payment'));
        // return $response;
    }
    public function free_course_enroll(Request $request, $course_id)
    {
        $user = $this->resolveApiUser($request);
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Undefined authentication'], 401);
        }

        $course = Course::where('id', $course_id)->first();
        if (!$course) {
            return response()->json(['status' => false, 'message' => 'Course not found'], 404);
        }

        // Only genuinely free courses can be enrolled this way
        if ((int) $course->is_paid !== 0) {
            return response()->json(['status' => false, 'message' => 'This course requires payment'], 403);
        }

        if (enroll_status($course->id, $user->id) === 'valid') {
            return response()->json(['status' => true, 'message' => 'Already enrolled']);
        }

        $expiry = null;
        if (($course->expiry_period ?? 0) > 0) {
            $expiry = strtotime('+' . ($course->expiry_period * 30) . ' days');
        }

        Enrollment::insert([
            'user_id'         => $user->id,
            'course_id'       => $course->id,
            'enrollment_type' => 'free',
            'entry_date'      => time(),
            'expiry_date'     => $expiry,
        ]);

        return response()->json(['status' => true, 'message' => 'Course Successfully enrolled']);
    }
    public function cart_tools(Request $request)
    {
        $response = array();
        $user = $this->resolveApiUser($request);

        if ($user) {
            $response['course_selling_tax'] = get_settings('course_selling_tax');
            $response['currency_position'] = get_settings('currency_position');
            $response['currency_symbol'] = DB::table('currencies')->where('code', get_settings('system_currency'))->value('symbol');
        } else {
            $response['status'] = "Not Authorized Credential";
        }
        return $response;
    }

    public function system_settings()
    {
        return response()->json([
            'course_accessibility' => get_settings('course_accessibility') ?: 'publicly',
            'system_name' => get_settings('system_name') ?: 'Sandipani',
            'system_title' => get_settings('system_title') ?: 'Sandipani LMS',
            'version' => get_settings('version') ?: '1.5.1',
            'system_currency' => get_settings('system_currency') ?: 'INR',
        ]);
    }

    public function app_logo()
    {
        return response()->json([
            'banner_image' => get_image(get_frontend_settings('banner_image')),
            'light_logo' => get_image(get_frontend_settings('light_logo')),
            'dark_logo' => get_image(get_frontend_settings('dark_logo')),
            'small_logo' => get_image(get_frontend_settings('small_logo') ?: get_frontend_settings('favicon')),
            'favicon' => get_image(get_frontend_settings('favicon')),
        ]);
    }

    public function addon_status(Request $request)
    {
        $identifier = $request->query('unique_identifier');
        $active = false;
        if ($identifier && \Illuminate\Support\Facades\Schema::hasTable('addons')) {
            $active = DB::table('addons')->where('unique_identifier', $identifier)->where('status', 1)->exists();
        }
        return response()->json(['status' => $active]);
    }

    public function userdata(Request $request)
    {
        $user = $this->resolveApiUser($request);
        if (!$user) {
            return response()->json(['status' => 'failed', 'message' => 'Unauthorized'], 401);
        }
        $nameParts = explode(' ', trim((string) $user->name), 2);
        return response()->json([
            'id' => (string) $user->id,
            'first_name' => $nameParts[0] ?? $user->name,
            'last_name' => $nameParts[1] ?? '',
            'name' => $user->name,
            'email' => $user->email,
            'biography' => $user->biography ?? '',
            'facebook' => $user->facebook ?? '',
            'twitter' => $user->twitter ?? '',
            'linkedin' => $user->linkedin ?? '',
            'image' => get_photo('user_image', $user->photo),
            'status' => 'success',
        ]);
    }

    public function upload_user_image(Request $request)
    {
        $user = $this->resolveApiUser($request);
        if (!$user) {
            return response()->json(['status' => 'failed', 'message' => 'Unauthorized'], 401);
        }
        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $fileName = Str::random(20) . '.' . $file->extension();
            $path = 'assets/upload/users/' . $user->role . '/' . $fileName;
            FileUploader::upload($file, $path, null, null, 300);
            $user->photo = $path;
            $user->save();
            return response()->json(['status' => 'success', 'image' => get_photo('user_image', $path)]);
        }
        return response()->json(['status' => 'failed', 'message' => 'No image uploaded'], 400);
    }

    public function bundles($limit = null)
    {
        return response()->json([]);
    }

    public function bundle_courses($id = null)
    {
        return response()->json([]);
    }

    public function my_bundles(Request $request)
    {
        return response()->json([]);
    }

    public function enroll_free_course(Request $request)
    {
        $courseId = $request->query('course_id') ?? $request->input('course_id');
        if (!$courseId) {
            return response()->json(['status' => false, 'message' => 'course_id is required'], 422);
        }
        return $this->free_course_enroll($request, $courseId);
    }

    public function update_watch_history(Request $request, $token = null)
    {
        $user = $this->resolveApiUser($request, $token);
        if (!$user) {
            return response()->json(['status' => 'failed', 'message' => 'Unauthorized'], 401);
        }
        $lessonId = $request->input('lesson_id');
        if ($lessonId) {
            $request->merge(['lesson_id' => $lessonId]);
            return $this->save_course_progress($request);
        }
        return response()->json(['status' => 'success']);
    }

    /** Forum access = logged in AND enrolled (or free course / owner). */
    protected function forumUser(Request $request, $course_id, $token = null): ?User
    {
        $user = $this->resolveApiUser($request, $token);
        if (!$user) {
            return null;
        }
        $course = Course::find($course_id);
        if (!$course) {
            return null;
        }
        if ($course->user_id == $user->id || !$course->is_paid || enroll_status($course->id, $user->id) === 'valid') {
            return $user;
        }
        return null;
    }

    public function forum_questions(Request $request, $token, $course_id, $page = 1)
    {
        if (!$this->forumUser($request, $course_id, $token)) {
            return response()->json(['status' => 'failed', 'message' => 'Unauthorized'], 403);
        }
        $questions = DB::table('forums')
            ->join('users', 'forums.user_id', '=', 'users.id')
            ->where('forums.course_id', $course_id)
            ->where('forums.parent_id', 0)
            ->select('forums.*', 'users.name as user_name', 'users.photo as user_image')
            ->orderBy('forums.id', 'desc')
            ->forPage((int) $page, 10)
            ->get();
        return response()->json($questions);
    }

    public function search_forum_questions(Request $request, $token, $course_id)
    {
        if (!$this->forumUser($request, $course_id, $token)) {
            return response()->json(['status' => 'failed', 'message' => 'Unauthorized'], 403);
        }
        $search = $request->query('search', '');
        $questions = DB::table('forums')
            ->join('users', 'forums.user_id', '=', 'users.id')
            ->where('forums.course_id', $course_id)
            ->where('forums.parent_id', 0)
            ->where(function ($q) use ($search) {
                $q->where('forums.title', 'like', "%{$search}%")
                  ->orWhere('forums.description', 'like', "%{$search}%");
            })
            ->select('forums.*', 'users.name as user_name', 'users.photo as user_image')
            ->orderBy('forums.id', 'desc')
            ->get();
        return response()->json($questions);
    }

    public function forum_add_questions(Request $request, $course_id)
    {
        $user = $this->forumUser($request, $course_id);
        if (!$user) {
            return response()->json(['status' => 'failed', 'message' => 'Unauthorized'], 403);
        }
        $request->validate(['title' => 'nullable|string|max:255', 'description' => 'required|string|max:5000']);
        $parent = (int) $request->input('parent_id', 0);
        if ($parent > 0 && !DB::table('forums')->where('id', $parent)->where('course_id', $course_id)->exists()) {
            return response()->json(['status' => 'failed', 'message' => 'Invalid parent'], 422);
        }
        $id = DB::table('forums')->insertGetId([
            'user_id' => $user->id,
            'course_id' => $course_id,
            'parent_id' => $parent,
            'title' => e($request->input('title', '')),
            'description' => e($request->input('description', '')),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        return response()->json(['status' => 'success', 'id' => $id]);
    }

    public function forum_child_questions(Request $request, $question_id)
    {
        $parent = DB::table('forums')->where('id', $question_id)->first();
        if (!$parent || !$this->forumUser($request, $parent->course_id)) {
            return response()->json(['status' => 'failed', 'message' => 'Unauthorized'], 403);
        }
        $replies = DB::table('forums')
            ->join('users', 'forums.user_id', '=', 'users.id')
            ->where('forums.parent_id', $question_id)
            ->select('forums.*', 'users.name as user_name', 'users.photo as user_image')
            ->orderBy('forums.id', 'asc')
            ->get();
        return response()->json($replies);
    }

    public function forum_question_vote(Request $request, $question_id, $token = null)
    {
        $user = $this->resolveApiUser($request, $token);
        if (!$user) {
            return response()->json(['status' => 'failed'], 401);
        }
        $forum = DB::table('forums')->where('id', $question_id)->first();
        if (!$forum) {
            return response()->json(['status' => 'failed'], 404);
        }
        $likes = json_decode($forum->likes ?? '[]', true) ?: [];
        if (in_array($user->id, $likes)) {
            $likes = array_values(array_diff($likes, [$user->id]));
        } else {
            $likes[] = $user->id;
        }
        DB::table('forums')->where('id', $question_id)->update(['likes' => json_encode($likes)]);
        return response()->json(['status' => 'success', 'likes' => count($likes)]);
    }

    public function forum_question_delete(Request $request, $question_id, $token = null)
    {
        $user = $this->resolveApiUser($request, $token);
        if (!$user) {
            return response()->json(['status' => 'failed'], 401);
        }
        DB::table('forums')->where('id', $question_id)->where('user_id', $user->id)->delete();
        return response()->json(['status' => 'success']);
    }

}
