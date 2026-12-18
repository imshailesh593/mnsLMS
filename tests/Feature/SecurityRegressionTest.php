<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/** Locks in the Phase 0 / mobile hardening. Uses minimal stand-in tables for the legacy schema. */
class SecurityRegressionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        foreach ([
            'database/migrations/2014_10_12_000000_create_users_table.php',
            'database/migrations/2019_12_14_000001_create_personal_access_tokens_table.php',
            'database/migrations/2026_12_16_000001_create_mobile_devices_table.php',
        ] as $p) {
            Artisan::call('migrate', ['--path' => $p, '--force' => true]);
        }
        Schema::create('settings', function ($t) { $t->id(); $t->string('type'); $t->text('description')->nullable(); $t->timestamps(); });
        Schema::create('courses', function ($t) {
            $t->id(); $t->unsignedBigInteger('user_id')->nullable(); $t->string('title')->nullable(); $t->string('slug')->nullable();
            $t->integer('is_paid')->default(1); $t->double('price')->default(0); $t->integer('discount_flag')->nullable();
            $t->double('discounted_price')->nullable(); $t->integer('expiry_period')->nullable(); $t->timestamps();
        });
        Schema::create('enrollments', function ($t) {
            $t->id(); $t->unsignedBigInteger('user_id'); $t->unsignedBigInteger('course_id'); $t->string('enrollment_type')->nullable();
            $t->integer('entry_date')->nullable(); $t->integer('expiry_date')->nullable(); $t->timestamps();
        });
        Schema::create('lessons', function ($t) {
            $t->id(); $t->unsignedBigInteger('course_id'); $t->string('title')->nullable(); $t->string('lesson_src')->nullable();
            $t->integer('is_free')->nullable(); $t->integer('retake')->nullable(); $t->timestamps();
        });
        Schema::create('languages', function ($t) { $t->id(); $t->string('name'); });
        Schema::create("frontend_settings", function ($t) { $t->id(); $t->string("key"); $t->text("value")->nullable(); $t->timestamps(); });
        Schema::create('language_phrases', function ($t) { $t->id(); $t->unsignedBigInteger('language_id'); $t->text('phrase'); $t->text('translated'); });
        DB::table('languages')->insert(['name' => 'english']);
        DB::table('settings')->insert([
            ['type' => 'language', 'description' => 'english'],
            ['type' => 'student_email_verification', 'description' => '0'],
            ['type' => 'course_selling_tax', 'description' => '10'],
        ]);
    }

    private function student(string $email = 'a@example.com'): User
    {
        return User::forceCreate(['role' => 'student', 'email' => $email, 'name' => 'A B', 'status' => 1,
            'password' => bcrypt('Secret#123'), 'email_verified_at' => now()]);
    }

    private function course(array $o = []): int
    {
        return DB::table('courses')->insertGetId(array_merge(['title' => 'C', 'slug' => 'c', 'is_paid' => 1, 'price' => 100, 'user_id' => 999], $o));
    }

    public function test_enroll_status_only_valid_for_real_unexpired_enrollment(): void
    {
        $u = $this->student(); $c = $this->course();
        $this->assertFalse(enroll_status($c, $u->id));                       // never enrolled (was 'valid' before the fix)
        DB::table('enrollments')->insert(['user_id' => $u->id, 'course_id' => $c, 'expiry_date' => time() - 10]);
        $this->assertSame('expired', enroll_status($c, $u->id));
        DB::table('enrollments')->insert(['user_id' => $u->id, 'course_id' => $c, 'expiry_date' => null]);
        $this->assertSame('valid', enroll_status($c, $u->id));
        $other = $this->student('b@example.com');
        $this->assertFalse(enroll_status($c, $other->id));                   // someone else's enrollment doesn't count
    }

    public function test_api_free_enroll_refuses_paid_courses(): void
    {
        $u = $this->student();
        $token = $u->createToken('t', ['*'])->plainTextToken;
        $paid = $this->course(['is_paid' => 1]);
        $free = $this->course(['is_paid' => 0, 'price' => 0]);

        $this->getJson("/api/free_course_enroll/{$paid}", ['Authorization' => "Bearer $token"])->assertStatus(403);
        $this->assertSame(0, DB::table('enrollments')->count());
        $this->getJson("/api/free_course_enroll/{$free}", ['Authorization' => "Bearer $token"])->assertOk();
        $this->assertSame(1, DB::table('enrollments')->where('course_id', $free)->count());
        $this->getJson("/api/free_course_enroll/{$free}", ['Authorization' => "Bearer $token"])->assertOk();
        $this->assertSame(1, DB::table('enrollments')->count());              // idempotent
        $this->getJson("/api/free_course_enroll/{$paid}")->assertStatus(401);
    }

    public function test_sections_endpoint_requires_enrollment(): void
    {
        $u = $this->student();
        $token = $u->createToken('t', ['*'])->plainTextToken;
        $paid = $this->course();
        $this->getJson("/api/sections?course_id={$paid}", ['Authorization' => "Bearer $token"])->assertStatus(403);
    }

    public function test_login_is_post_only_generic_errors_and_device_gating(): void
    {
        $this->student();
        $this->getJson('/api/login?email=a@example.com&password=Secret%23123')->assertStatus(405);   // no creds in URL

        $bad = $this->postJson('/api/login', ['email' => 'a@example.com', 'password' => 'nope']);
        $nouser = $this->postJson('/api/login', ['email' => 'zzz@example.com', 'password' => 'nope']);
        $bad->assertStatus(401); $nouser->assertStatus(401);
        $this->assertSame($bad->json('message'), $nouser->json('message'));  // no account enumeration

        $first = $this->postJson('/api/login', ['email' => 'a@example.com', 'password' => 'Secret#123', 'device_id' => 'device-one']);
        $first->assertOk()->assertJson(['validity' => 1, 'device_verification' => 'verified']);
        $t1 = $first->json('token');

        // a brand-new device must be confirmed by emailed code
        $second = $this->postJson('/api/login', ['email' => 'a@example.com', 'password' => 'Secret#123', 'device_id' => 'device-two']);
        $second->assertOk()->assertJson(['device_verification' => 'needed-verification']);
        $t2 = $second->json('token');

        $this->getJson('/api/my_courses', ['Authorization' => "Bearer $t1"])->assertOk();
        $this->getJson('/api/my_courses', ['Authorization' => "Bearer $t2"])->assertStatus(401);  // pending token is useless

        // wrong code
        $this->postJson('/api/new_login_confirmation/submit', ['new_device_verification_code' => '000000', 'auth_token' => $t2])->assertStatus(422);
        // right code (read it from the cache entry we know the hash of -> replace with a known code)
        $user = User::first();
        $hash = hash('sha256', 'device-two');
        Cache::put("devcode:{$user->id}:{$hash}", ['hash' => bcrypt('123456'), 'tries' => 0], now()->addMinutes(5));
        $this->postJson('/api/new_login_confirmation/submit', ['new_device_verification_code' => '123456', 'auth_token' => $t2])->assertOk();
        $this->getJson('/api/my_courses', ['Authorization' => "Bearer $t2"])->assertOk();
    }

    public function test_device_code_locks_after_five_wrong_tries(): void
    {
        $this->student();
        $this->postJson('/api/login', ['email' => 'a@example.com', 'password' => 'Secret#123', 'device_id' => 'd1'])->assertOk();
        $t = $this->postJson('/api/login', ['email' => 'a@example.com', 'password' => 'Secret#123', 'device_id' => 'd2'])->json('token');
        $user = User::first();
        Cache::put("devcode:{$user->id}:" . hash('sha256', 'd2'), ['hash' => bcrypt('123456'), 'tries' => 0], now()->addMinutes(5));
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/new_login_confirmation/submit', ['new_device_verification_code' => '111111', 'auth_token' => $t]);
        }
        // 6th attempt with the CORRECT code is still refused (attempt counter and/or the 5-per-minute throttle)
        $r = $this->postJson('/api/new_login_confirmation/submit', ['new_device_verification_code' => '123456', 'auth_token' => $t]);
        $this->assertContains($r->getStatusCode(), [422, 429]);
    }

    public function test_tokens_are_hashed_and_logout_revokes(): void
    {
        $this->student();
        $res = $this->postJson('/api/login', ['email' => 'a@example.com', 'password' => 'Secret#123', 'device_id' => 'x']);
        $token = $res->json('token');
        $this->assertSame(0, DB::table('personal_access_tokens')->where('token', $token)->count());   // not stored in plaintext
        $this->postJson('/api/logout', [], ['Authorization' => "Bearer $token"])->assertOk();
        $this->getJson('/api/my_courses', ['Authorization' => "Bearer $token"])->assertStatus(401);
    }

    public function test_handoff_link_is_single_use_and_requires_a_token(): void
    {
        $u = $this->student();
        $this->postJson('/api/handoff', ['type' => 'course', 'id' => 1])->assertStatus(401);
        $token = $u->createToken('t', ['*'])->plainTextToken;
        $url = $this->postJson('/api/handoff', ['type' => 'lesson', 'id' => 5], ['Authorization' => "Bearer $token"])->assertOk()->json('url');
        $this->assertStringContainsString('/m/h/', $url);
        $this->assertSame(302, $this->get($url)->getStatusCode());            // consumed -> logged in -> redirect to lesson
        $this->assertSame(410, $this->statusOf(fn() => $this->get($url)));    // replay refused
    }

    public function test_exams_handoff_signs_the_student_in_and_lands_on_the_test_catalogue(): void
    {
        $u = $this->student('ex@example.com');
        $token = $u->createToken('t', ['*'])->plainTextToken;
        $h = ['Authorization' => "Bearer $token"];
        $this->postJson('/api/handoff', ['type' => 'bogus'], $h)->assertStatus(422);
        $this->postJson('/api/handoff', ['type' => 'lesson'], $h)->assertStatus(422);               // id still required for other types
        $url = $this->postJson('/api/handoff', ['type' => 'exams', 'id' => 0], $h)->assertOk()->json('url');
        $res = $this->get($url);
        $res->assertRedirect(route('exam.index'));
        $this->assertAuthenticatedAs($u);
        $this->assertSame(410, $this->statusOf(fn() => $this->get($url)));                          // single use

        $rurl = $this->postJson('/api/handoff', ['type' => 'exam_result', 'id' => 7], $h)->assertOk()->json('url');
        $this->get($rurl)->assertRedirect(route('exam.result', 7));
    }

    public function test_media_url_signature_and_entitlement(): void
    {
        $u = $this->student();
        $c = $this->course();
        $l = DB::table('lessons')->insertGetId(['course_id' => $c, 'title' => 'v', 'lesson_src' => 'x.mp4', 'is_free' => 0]);
        $signed = URL::temporarySignedRoute('mobile.media', now()->addMinutes(5), ['lesson' => $l, 'user' => $u->id]);
        $this->assertSame(403, $this->statusOf(fn() => $this->get($signed . 'tampered')));            // bad signature
        $this->assertSame(403, $this->statusOf(fn() => $this->get($signed)));                         // valid signature but not enrolled
    }

    public function test_dynamic_view_endpoints_are_locked_down(): void
    {
        $this->assertSame(404, $this->statusOf(fn() => $this->get('/view/auth.login')));              // not a whitelisted namespace
        $this->assertSame(403, $this->statusOf(fn() => $this->get('/modal/admin.coupon.create')));    // guests can't render admin modals
        $this->actingAs($this->student());
        $this->assertSame(403, $this->statusOf(fn() => $this->get('/modal/admin.coupon.create')));    // students neither
    }

    public function test_dangerous_routes_are_gone(): void
    {
        $this->assertSame(404, $this->statusOf(fn() => $this->get('/payment/web_redirect_to_pay_fee?auth=x')));
        $this->assertFileDoesNotExist(app_path('Http/Controllers/Updater.php'));
    }

    public function test_security_headers_present(): void
    {
        $r = $this->get('/api/system_settings');
        $this->assertSame('nosniff', $r->headers->get('X-Content-Type-Options'));
        $this->assertSame('SAMEORIGIN', $r->headers->get('X-Frame-Options'));
    }

    private function statusOf(callable $request): int
    {
        $this->withoutExceptionHandling();
        try {
            return $request()->getStatusCode();
        } catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e) {
            return $e->getStatusCode();
        } catch (\Illuminate\Auth\AuthenticationException $e) {
            return 401;
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return 404;
        }
    }

    public function test_non_parent_cannot_use_add_child_endpoint_to_create_users(): void
    {
        $student = $this->student();
        $before = User::count();
        $this->actingAs($student)->post('/register-student', [
            'name' => 'Evil', 'email' => 'evil@example.com', 'password' => 'secret1', 'password_confirmation' => 'secret1',
            'role' => 'admin', 'course_id' => 1,
        ])->assertForbidden();
        $this->assertSame($before, User::count());
        $this->assertFalse(User::where('email', 'evil@example.com')->exists());
    }

    public function test_public_signup_rejects_privileged_roles(): void
    {
        foreach (['admin', 'Admin', 'superadmin', ''] as $role) {
            $this->post('/register', ['name' => 'Evil', 'email' => 'e' . md5($role) . '@example.com', 'password' => 'Str0ng!Passw0rd#1', 'password_confirmation' => 'Str0ng!Passw0rd#1', 'role' => $role]);
        }
        $this->assertSame(0, User::count());
        Schema::table('users', function ($t) { $t->string('batch')->nullable(); $t->string('child_id')->nullable(); });   // legacy columns
        $this->post('/register', ['name' => 'Ok', 'email' => 'ok@example.com', 'password' => 'Str0ng!Passw0rd#1', 'password_confirmation' => 'Str0ng!Passw0rd#1', 'role' => 'parent', 'childs' => '1']);
        $u = User::where('email', 'ok@example.com')->first();
        $this->assertNotNull($u);
        $this->assertSame('parent', $u->role);
        $this->assertNull($u->child_id);   // a public form can't link someone else's account as a child
    }

    public function test_other_students_cannot_touch_someone_elses_messages_reviews_comments_or_tickets(): void
    {
        $owner = $this->student('owner@example.com');
        $other = $this->student('other@example.com');
        Schema::create('message_threads', function ($t) { $t->id(); $t->string('code')->nullable(); $t->unsignedBigInteger('contact_one'); $t->unsignedBigInteger('contact_two'); $t->timestamps(); });
        Schema::create('messages', function ($t) { $t->id(); $t->unsignedBigInteger('sender_id'); $t->unsignedBigInteger('receiver_id'); $t->unsignedBigInteger('thread_id'); $t->text('message')->nullable(); $t->integer('read')->default(0); $t->timestamps(); });
        Schema::create('reviews', function ($t) { $t->id(); $t->unsignedBigInteger('user_id'); $t->unsignedBigInteger('course_id'); $t->text('review')->nullable(); $t->string('review_type')->nullable(); $t->integer('rating')->nullable(); $t->timestamps(); });
        Schema::create('blog_comments', function ($t) { $t->id(); $t->unsignedBigInteger('user_id'); $t->text('comment')->nullable(); $t->timestamps(); });
        Schema::create('support_tickets', function ($t) { $t->id(); $t->unsignedBigInteger('user_id'); $t->string('subject')->nullable(); $t->text('message')->nullable(); $t->string('email')->nullable(); $t->timestamps(); });
        $thread = DB::table('message_threads')->insertGetId(['code' => 'abc', 'contact_one' => $owner->id, 'contact_two' => 999]);
        $course = $this->course();
        $rev = DB::table('reviews')->insertGetId(['user_id' => $owner->id, 'course_id' => $course, 'review' => 'mine', 'rating' => 5]);
        $cm  = DB::table('blog_comments')->insertGetId(['user_id' => $owner->id, 'comment' => 'mine']);
        $tk  = DB::table('support_tickets')->insertGetId(['user_id' => $owner->id, 'subject' => 'mine', 'message' => 'm']);

        // messages: non-members can neither read a thread nor post into it
        $this->actingAs($other)->get('/message/fetch?thread=' . $thread)->assertForbidden();
        $this->actingAs($other)->post('/message/store', ['thread' => $thread, 'receiver_id' => $owner->id, 'message' => 'hi'])->assertForbidden();
        $this->assertSame(0, DB::table('messages')->count());

        // reviews / comments / tickets: edits and deletes by a non-owner change nothing
        $this->actingAs($other)->post('/review/update/' . $rev, ['course_id' => $course, 'review' => 'HACKED', 'rating' => 1]);
        $this->actingAs($other)->post('/blog/comment/update/' . $cm, ['comment' => 'HACKED']);
        $this->actingAs($other)->get('/support-ticket/delete/' . $tk);
        $this->assertSame('mine', DB::table('reviews')->where('id', $rev)->value('review'));
        $this->assertSame($owner->id, (int) DB::table('reviews')->where('id', $rev)->value('user_id'));
        $this->assertSame('mine', DB::table('blog_comments')->where('id', $cm)->value('comment'));
        $this->assertSame(1, DB::table('support_tickets')->where('id', $tk)->count());
    }
}
