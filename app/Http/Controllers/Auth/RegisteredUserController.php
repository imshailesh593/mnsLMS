<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Providers\RouteServiceProvider;
use Carbon\Carbon;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules;
use Illuminate\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(Request $request): RedirectResponse
    {
        $input = $request->all();

        // reCAPTCHA check
        if (get_frontend_settings('recaptcha_status') == true && check_recaptcha($input['g-recaptcha-response']) == false) {
            session()->flash('error', get_phrase('Recaptcha verification failed'));
            return redirect(route('register.form'));
        }

        // Validation
        $validator = Validator::make($request->all(), [
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'string', 'email', 'unique:users,email'],
            'password' => ['required', Rules\Password::defaults()],
            // only the roles offered on the form; anything else (e.g. admin) is rejected
            'role'     => ['required', 'in:student,instructor,parent'],
            'batch'    => ['nullable', 'integer'],
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        // Batch Capacity Check
        if ($request->role == 'student') {
            $batch = DB::table('batches')->where('id', $request->batch)->first();

            if ($batch) {
                $studentLimit = $batch->number_od_students ?? 0;
                $currentCount = DB::table('users')
                    ->where('role', 'student')
                    ->where('batch', $request->batch)
                    ->count();

                if ($studentLimit <= $currentCount) {
                    return back()->with('msg2', 'Batch is already full. Kindly choose another batch.');
                }
            }
        }

        // Create User
        $user_data = [
            'name'     => $request->name,
            'email'    => $request->email,
            'role'     => $request->role,
            'batch'    => $request->batch,
            'status'   => 0,
            // child links are created by the parent from their dashboard, never from a public form
            'password' => Hash::make($request->password),
        ];

        // If email verification setting OFF → auto verify
        if (get_settings('student_email_verification') != 1) {
            // $user_data['email_verified_at'] = Carbon::now();
        }

        $user = User::create($user_data);
        $user_id = $user->id;
       


        // Fire Laravel Event (Required for email verification)
        event(new Registered($user));

        // 👉 SEND EMAIL VERIFICATION IF ENABLED
        if (get_settings('student_email_verification') == 1) {
            $user->sendEmailVerificationNotification();
        }

        // Auto Login user
        Auth::login($user);
        // $user_id = $user->id;


        // Admin email validation
        $adminEmail = config('mail.admin_email', get_settings('admin_email'));
        if (empty($adminEmail) || !filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) {
            $adminEmail = config('mail.admin_email', env('ADMIN_EMAIL'));
        }

        // User Email Validation
        if (!filter_var($user->email, FILTER_VALIDATE_EMAIL)) {
            return back()->with('msg2', 'Invalid user email address.');
        }
        
         $verification_token = time().rand();

        // Email to User
        // Mail::send([], [], function ($message) use ($user) {
        //     $message->to($user->email)
        //         ->subject('Thank You for Registering')
        //         ->html("
        //             <h3>Hi " . e($user->name) . ",</h3>
        //             <p>Thank you for registering with us!</p>
        //             <p>Please verify your email to activate your account.</p>
        //             <br><a href='https://sandipani.co/user-verify-email/" . e($user->id) . "'>Verify Your Account</a><br>
        //             <p>Regards,<br>Team LMS</p>
        //         ");
        // });

        // Email to Admin
        Mail::send([], [], function ($message) use ($adminEmail, $user) {
            $message->to($adminEmail)
                ->subject('New User Registration')
                ->html("
                    <h2>New User Registered</h2>
                    <p><strong>Name:</strong> " . e($user->name) . "</p>
                    <p><strong>Email:</strong> " . e($user->email) . "</p>
                    <p><strong>Role:</strong> " . e($user->role) . "</p>
                    <br>
                    <p>Registration Time: " . now() . "</p>
                ");
        });

        return redirect(RouteServiceProvider::HOME)
            ->with('success', 'Registration successful! Please verify your email.');
    }
}
