<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** Forum posts may only be edited by their author (or an admin); stored HTML is sanitised. */
class ForumOwnershipTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Artisan::call('migrate', ['--path' => 'database/migrations/2014_10_12_000000_create_users_table.php', '--force' => true]);
        Schema::create('settings', function ($t) { $t->id(); $t->string('type'); $t->text('description')->nullable(); $t->timestamps(); });
        Schema::create('languages', function ($t) { $t->id(); $t->string('name'); });
        Schema::create('language_phrases', function ($t) { $t->id(); $t->unsignedBigInteger('language_id'); $t->text('phrase'); $t->text('translated'); });
        DB::table('languages')->insert(['name' => 'english']);
        DB::table('settings')->insert(['type' => 'language', 'description' => 'english']);
        Schema::create('forums', function ($t) {
            $t->id(); $t->unsignedBigInteger('user_id'); $t->unsignedBigInteger('course_id')->nullable();
            $t->unsignedBigInteger('parent_id')->nullable(); $t->string('title')->nullable(); $t->text('description')->nullable(); $t->timestamps();
        });
    }

    private function user(string $email, string $role = 'student'): User
    {
        return User::forceCreate(['role' => $role, 'email' => $email, 'name' => 'U', 'status' => 1, 'password' => bcrypt('x'), 'email_verified_at' => now()]);
    }

    private function as(User $u): static
    {
        $this->flushSession();
        $this->app['auth']->forgetGuards();
        return $this->actingAs($u);
    }

    private function statusOf(callable $fn): int
    {
        $this->withoutExceptionHandling();
        try {
            return $fn()->getStatusCode();
        } catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e) {
            return $e->getStatusCode();
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return 404;
        }
    }

    public function test_only_author_or_admin_can_update_and_html_is_sanitised(): void
    {
        $owner = $this->user('o@example.com');
        $other = $this->user('x@example.com');
        $admin = $this->user('adm@example.com', 'admin');
        $id = DB::table('forums')->insertGetId(['user_id' => $owner->id, 'title' => 'T', 'description' => 'orig']);

        $this->assertSame(404, $this->statusOf(fn() => $this->as($other)->post(route('forum.question.update', $id), ['title' => 'hack', 'description' => 'pwned'])));
        $this->assertSame('orig', DB::table('forums')->where('id', $id)->value('description'));

        $this->as($owner)->post(route('forum.question.update', $id), ['title' => 'T2', 'description' => '<p>ok</p><script>alert(1)</script><img src=x onerror=alert(1)>']);
        $d = DB::table('forums')->where('id', $id)->value('description');
        $this->assertStringContainsString('<p>ok</p>', $d);
        $this->assertStringNotContainsString('<script', $d);
        $this->assertStringNotContainsString('onerror', $d);

        $this->as($admin)->post(route('forum.question.update', $id), ['title' => 'T3', 'description' => 'by admin']);
        $this->assertSame('by admin', DB::table('forums')->where('id', $id)->value('description'));
    }

    public function test_edit_screens_do_not_leak_or_crash_for_other_users_posts(): void
    {
        $owner = $this->user('o2@example.com');
        $other = $this->user('x2@example.com');
        $id = DB::table('forums')->insertGetId(['user_id' => $owner->id, 'title' => 'T', 'description' => 'secret']);

        $this->assertSame(404, $this->statusOf(fn() => $this->as($other)->get(route('forum.question.edit', ['question_id' => $id]))));
        $this->assertSame(404, $this->statusOf(fn() => $this->as($other)->get(route('forum.question.reply.edit', ['reply_id' => $id]))));
        $this->assertSame(404, $this->statusOf(fn() => $this->as($other)->get(route('forum.question.edit'))));   // missing id -> 404, not 500
    }
}
