<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Lesson;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Mobile-only endpoints: email verification, new-device confirmation,
 * one-time web handoff (checkout / lesson / quiz / files), forum replies.
 */
class MobileApiController extends ApiController
{
    private const MAX_CODE_TRIES = 5;
    private const MAX_DEVICES    = 3;

    /* ---------- email verification ---------- */

    public function verify_email_address(Request $request)
    {
        $request->validate(['email' => 'required|email|max:255', 'verification_code' => 'required|digits:6']);
        $user = User::where('email', $request->email)->where('role', 'student')->first();
        $fail = fn($m) => response()->json(['status' => 0, 'validity' => false, 'email_verification' => 'enable', 'message' => $m], 422);

        if (!$user) {
            return $fail('Invalid or expired code.');
        }
        if ($user->email_verified_at) {
            return response()->json(['status' => 1, 'validity' => true, 'email_verification' => 'enable', 'message' => 'Email already verified.']);
        }

        $key   = 'emailcode:' . $user->id;
        $entry = Cache::get($key);
        if (!$entry || $entry['tries'] >= self::MAX_CODE_TRIES) {
            return $fail('Invalid or expired code. Request a new one.');
        }
        if (!Hash::check($request->verification_code, $entry['hash'])) {
            $entry['tries']++;
            Cache::put($key, $entry, now()->addMinutes(30));
            return $fail('Invalid or expired code.');
        }

        Cache::forget($key);
        $user->forceFill(['email_verified_at' => now()])->save();
        return response()->json(['status' => 1, 'validity' => true, 'email_verification' => 'enable', 'message' => 'Email verified. You can log in now.']);
    }

    public function resend_verification_code(Request $request)
    {
        $request->validate(['email' => 'required|email|max:255']);
        $user = User::where('email', $request->email)->where('role', 'student')->whereNull('email_verified_at')->first();
        // identical response whether or not the account exists
        if ($user && !Cache::has('emailcode-cool:' . $user->id)) {
            Cache::put('emailcode-cool:' . $user->id, 1, now()->addSeconds(60));
            $this->sendEmailCode($user);
        }
        return response()->json(['status' => 1, 'validity' => true, 'email_verification' => 'enable', 'message' => 'If the account exists, a new code has been sent.']);
    }

    /* ---------- new device confirmation ---------- */

    private function pendingDevice(Request $request): ?array
    {
        $token = $request->bearerToken() ?: $request->input('auth_token');
        $access = $token ? PersonalAccessToken::findToken($token) : null;
        if (!$access || !($access->tokenable instanceof User) || ($access->expires_at && $access->expires_at->isPast())) {
            return null;
        }
        if ($access->can('*') || !str_starts_with($access->name, 'mobile:')) {
            return null;
        }
        return ['token' => $access, 'user' => $access->tokenable, 'hash' => substr($access->name, 7)];
    }

    public function new_login_confirmation_submit(Request $request)
    {
        $request->validate(['new_device_verification_code' => 'required|digits:6']);
        $p = $this->pendingDevice($request);
        if (!$p) {
            return response()->json(['validity' => 0, 'message' => 'Session expired. Please log in again.'], 401);
        }

        $key   = 'devcode:' . $p['user']->id . ':' . $p['hash'];
        $entry = Cache::get($key);
        if (!$entry || $entry['tries'] >= self::MAX_CODE_TRIES) {
            $p['token']->delete();
            return response()->json(['validity' => 0, 'message' => 'Too many attempts or code expired. Please log in again.'], 422);
        }
        if (!Hash::check($request->new_device_verification_code, $entry['hash'])) {
            $entry['tries']++;
            Cache::put($key, $entry, now()->addMinutes(15));
            return response()->json(['validity' => 0, 'message' => 'Invalid code.'], 422);
        }

        Cache::forget($key);
        $user = $p['user'];
        DB::table('mobile_devices')->where('user_id', $user->id)->where('device_hash', $p['hash'])
            ->update(['verified_at' => now(), 'last_seen_at' => now(), 'updated_at' => now()]);
        $p['token']->forceFill(['abilities' => ['*']])->save();

        // keep at most MAX_DEVICES trusted devices; revoke the oldest
        $devices = DB::table('mobile_devices')->where('user_id', $user->id)->whereNotNull('verified_at')->orderByDesc('last_seen_at')->get();
        foreach ($devices->slice(self::MAX_DEVICES) as $old) {
            DB::table('mobile_devices')->where('id', $old->id)->delete();
            PersonalAccessToken::where('tokenable_id', $user->id)->where('tokenable_type', User::class)->where('name', 'mobile:' . $old->device_hash)->delete();
        }

        $parts = explode(' ', trim((string) $user->name), 2);
        return response()->json([
            'user_id' => (string) $user->id, 'first_name' => $parts[0] ?? '', 'last_name' => $parts[1] ?? '',
            'email' => $user->email, 'role' => $user->role, 'validity' => 1, 'message' => 'Device verified.',
        ]);
    }

    public function new_login_confirmation_resend(Request $request)
    {
        $p = $this->pendingDevice($request);
        if (!$p) {
            return response()->json(['validity' => 0, 'message' => 'Session expired. Please log in again.'], 401);
        }
        $cool = 'devcode-cool:' . $p['user']->id . ':' . $p['hash'];
        if (Cache::has($cool)) {
            return response()->json(['validity' => 0, 'message' => 'Please wait a minute before requesting another code.'], 429);
        }
        Cache::put($cool, 1, now()->addSeconds(60));
        $this->sendDeviceCode($p['user'], $p['hash']);
        return response()->json(['validity' => 1, 'message' => 'A new code has been sent.']);
    }

    /* ---------- one-time web handoff ---------- */

    public function handoff(Request $request)
    {
        $data = $request->validate(['type' => 'required|in:course,lesson,quiz,file,exams,exam_result,exam_test,exam_series,exam_attempt', 'id' => ['exclude_if:type,exams', 'required', 'integer', 'min:1']]);
        $user = $this->resolveApiUser($request);
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Unauthorized'], 401);
        }

        $nonce = Str::random(64);
        Cache::put('handoff:' . hash('sha256', $nonce), ['user_id' => $user->id, 'type' => $data['type'], 'id' => (int) ($data['id'] ?? 0)], now()->addSeconds(90));

        return response()->json(['status' => true, 'url' => route('mobile.handoff', ['nonce' => $nonce]), 'expires_in' => 90]);
    }

    /** Short-lived signed URL for a system-hosted video (stream or offline download). */
    public function media_link(Request $request)
    {
        $request->validate(['lesson_id' => 'required|integer|min:1']);
        $user   = $this->resolveApiUser($request);
        $lesson = Lesson::find($request->lesson_id);
        $course = $lesson ? Course::find($lesson->course_id) : null;
        if (!$user || !$course) {
            return response()->json(['status' => false, 'message' => 'Not found'], 404);
        }
        if (!($course->user_id == $user->id || !$course->is_paid || $lesson->is_free || enroll_status($course->id, $user->id) === 'valid')) {
            return response()->json(['status' => false, 'message' => 'Not enrolled'], 403);
        }
        return response()->json([
            'status' => true,
            'url' => \Illuminate\Support\Facades\URL::temporarySignedRoute('mobile.media', now()->addMinutes(30), ['lesson' => $lesson->id, 'user' => $user->id]),
        ]);
    }

    /** Authenticated JSON for forum replies */
    public function add_questions_reply(Request $request, $question_id)
    {
        $parent = DB::table('forums')->where('id', $question_id)->first();
        $user   = $parent ? $this->forumUser($request, $parent->course_id) : null;
        if (!$user) {
            return response()->json(['status' => 'failed', 'message' => 'Unauthorized'], 403);
        }
        $request->validate(['description' => 'required|string|max:5000']);
        $id = DB::table('forums')->insertGetId([
            'user_id' => $user->id, 'course_id' => $parent->course_id, 'parent_id' => $parent->id,
            'title' => '', 'description' => e($request->description), 'created_at' => now(), 'updated_at' => now(),
        ]);
        return response()->json(['status' => 'success', 'id' => $id]);
    }

    /** Account removal: password confirmation, POST only, token from header. */
    public function account_disable(Request $request)
    {
        $user = $this->resolveApiUser($request);
        if (!$user) {
            return response()->json(['validity' => 0, 'message' => 'Unauthorized'], 401);
        }
        if (!Hash::check((string) $request->input('account_password'), $user->password)) {
            return response()->json(['validity' => 0, 'message' => 'Mismatch password']);
        }
        User::where('id', $user->id)->update(['status' => 0]);
        PersonalAccessToken::where('tokenable_id', $user->id)->where('tokenable_type', User::class)->delete();
        return response()->json(['validity' => 1, 'message' => 'Account has been removed']);
    }
}
