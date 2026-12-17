<?php

namespace Tests\Feature;

use App\Models\Exam\ExamSeries;
use App\Models\Exam\SeriesEntitlement;
use App\Models\User;
use Database\Seeders\ExamSeeder;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * End-to-end Razorpay test-series purchase with the Razorpay HTTP API faked:
 * order creation, signed browser callback, server-side payment re-check, webhook, replay and tamper cases.
 */
class RazorpayPurchaseTest extends TestCase
{
    private const SECRET = 'rzp_test_secret';
    private const WEBHOOK = 'whsec_test';

    private User $alice;
    private User $bob;
    private ExamSeries $series;

    protected function setUp(): void
    {
        parent::setUp();
        foreach ([
            'database/migrations/2014_10_12_000000_create_users_table.php',
            'database/migrations/2026_04_13_000001_create_pending_razorpay_orders_table.php',
            'database/migrations/2026_12_17_000001_create_test_engine_tables.php',
            'database/migrations/2026_12_19_000001_create_exam_speaking_recordings_table.php',
            'database/migrations/2026_12_21_000001_add_skill_to_exam_sections.php',
            'database/migrations/2026_12_27_000001_add_section_lock_and_transfer_time.php',
        ] as $p) {
            Artisan::call('migrate', ['--path' => $p, '--force' => true]);
        }
        Schema::create('settings', function ($t) { $t->id(); $t->string('type'); $t->text('description')->nullable(); $t->timestamps(); });
        Schema::create('languages', function ($t) { $t->id(); $t->string('name'); });
        Schema::create('language_phrases', function ($t) { $t->id(); $t->unsignedBigInteger('language_id'); $t->text('phrase'); $t->text('translated'); });
        Schema::create('payment_gateways', function ($t) {
            $t->id(); $t->string('identifier'); $t->string('currency')->nullable(); $t->string('title')->nullable();
            $t->string('model_name')->nullable(); $t->text('keys')->nullable(); $t->integer('status')->default(1); $t->timestamps();
        });
        DB::table('languages')->insert(['name' => 'english']);
        DB::table('settings')->insert([['type' => 'language', 'description' => 'english'], ['type' => 'course_selling_tax', 'description' => '10']]);
        DB::table('payment_gateways')->insert([
            'identifier' => 'razorpay', 'currency' => 'INR', 'title' => 'Razorpay', 'model_name' => 'Razorpay', 'status' => 1,
            'keys' => json_encode(['public_key' => 'rzp_test_key', 'secret_key' => self::SECRET]),
        ]);
        config(['services.razorpay.webhook_secret' => self::WEBHOOK]);
        (new ExamSeeder())->run();

        $this->series = ExamSeries::create(['exam_type_id' => DB::table('exam_types')->value('id'), 'title' => 'IELTS Pack', 'slug' => 'ielts-pack',
            'price' => 100, 'validity_days' => 30, 'status' => 'published']);
        $this->alice = $this->user('alice@example.com');
        $this->bob   = $this->user('bob@example.com');
    }

    private function user(string $email): User
    {
        return User::forceCreate(['role' => 'student', 'email' => $email, 'name' => 'U', 'status' => 1, 'password' => bcrypt('x'), 'email_verified_at' => now()]);
    }

    private function as(User $u): static
    {
        $this->flushSession();
        $this->app['auth']->forgetGuards();
        return $this->actingAs($u);
    }

    /** Fake Razorpay: orders endpoint + payments lookup driven by $payments[paymentId] = [status, amount, order_id, currency]. */
    private function fakeRazorpay(array $payments = []): void
    {
        Http::fake(function (HttpRequest $req) use ($payments) {
            if (str_ends_with($req->url(), '/v1/orders')) {
                static $n = 0;
                $n++;
                return Http::response(['id' => 'order_T' . $n, 'amount' => $req['amount'], 'currency' => $req['currency']], 200);
            }
            if (preg_match('#/v1/payments/([^/]+)$#', $req->url(), $m)) {
                $p = $payments[urldecode($m[1])] ?? null;
                return $p ? Http::response(['id' => $m[1], 'status' => $p[0], 'amount' => $p[1], 'order_id' => $p[2], 'currency' => $p[3] ?? 'INR'], 200) : Http::response(['error' => 'nf'], 404);
            }
            return Http::response([], 404);
        });
    }

    /** Student goes through buy → order; returns the Razorpay order id. */
    private function startPurchase(User $u): string
    {
        $this->as($u)->post(route('exam.series.buy', $this->series->id))->assertRedirect(route('payment'));
        $this->post(route('razorpay.order', 'razorpay'))->assertOk();
        return (string) DB::table('pending_razorpay_orders')->where('user_id', $u->id)->orderByDesc('id')->value('razorpay_order_id');
    }

    private function rzpCallback(string $order, string $payment, ?string $sig = null): \Illuminate\Testing\TestResponse
    {
        $sig ??= hash_hmac('sha256', $order . '|' . $payment, self::SECRET);
        return $this->get(route('payment.success', 'razorpay') . '?' . http_build_query([
            'razorpay_payment_id' => $payment, 'razorpay_order_id' => $order, 'razorpay_signature' => $sig,
        ]));
    }

    private function webhook(array $payload, ?string $secret = self::WEBHOOK): \Illuminate\Testing\TestResponse
    {
        $body = json_encode($payload);
        return $this->call('POST', route('webhook.razorpay'), [], [], [], [
            'HTTP_X_RAZORPAY_SIGNATURE' => hash_hmac('sha256', $body, $secret ?? 'x'), 'CONTENT_TYPE' => 'application/json',
        ], $body);
    }

    private function captured(string $order, string $payment, int $amount, string $currency = 'INR'): array
    {
        return ['event' => 'payment.captured', 'payload' => ['payment' => ['entity' => ['id' => $payment, 'order_id' => $order, 'amount' => $amount, 'currency' => $currency]]]];
    }

    private function entitlements(User $u): int
    {
        return SeriesEntitlement::where('user_id', $u->id)->where('series_id', $this->series->id)->count();
    }

    public function test_order_is_created_server_side_with_tax_inclusive_amount(): void
    {
        $this->fakeRazorpay();
        $order = $this->startPurchase($this->alice);
        $this->assertSame('order_T1', $order);
        Http::assertSent(fn(HttpRequest $r) => str_ends_with($r->url(), '/v1/orders') && $r['amount'] === 11000 && $r['currency'] === 'INR');   // 100 + 10% tax, in paise
        $row = DB::table('pending_razorpay_orders')->first();
        $this->assertSame('pending', $row->status);
        $this->assertEquals(110.0, json_decode($row->payment_details, true)['payable_amount']);
    }

    public function test_signed_callback_with_captured_payment_unlocks_series_once(): void
    {
        $this->fakeRazorpay(['pay_1' => ['captured', 11000, 'order_T1']]);
        $order = $this->startPurchase($this->alice);
        $this->rzpCallback($order, 'pay_1')->assertRedirect(route('exam.index'));
        $this->assertSame(1, $this->entitlements($this->alice));
        $this->assertSame('fulfilled', DB::table('pending_razorpay_orders')->where('razorpay_order_id', $order)->value('status'));
        $ent = SeriesEntitlement::where('user_id', $this->alice->id)->first();
        $this->assertSame('pay_1', $ent->payment_ref);
        $this->assertEquals(110.0, (float) $ent->amount);
        $this->assertTrue($ent->valid_until->isFuture());

        // replaying the callback (refresh / double click) must not grant it twice
        $this->rzpCallback($order, 'pay_1');
        $this->assertSame(1, $this->entitlements($this->alice));
    }

    public function test_tampered_callbacks_are_rejected(): void
    {
        $this->fakeRazorpay([
            'pay_auth'  => ['authorized', 11000, 'order_T1'],   // not captured yet
            'pay_cheap' => ['captured', 100, 'order_T1'],        // paid less than the order amount
            'pay_other' => ['captured', 11000, 'order_OTHER'],   // belongs to a different order
            'pay_usd'   => ['captured', 11000, 'order_T1', 'USD'],
        ]);
        $order = $this->startPurchase($this->alice);

        $this->rzpCallback($order, 'pay_1', 'forged-signature');                // bad HMAC
        $this->rzpCallback($order, 'pay_auth');
        $this->rzpCallback($order, 'pay_cheap');
        $this->rzpCallback($order, 'pay_other');
        $this->rzpCallback($order, 'pay_usd');
        $this->rzpCallback($order, 'pay_unknown');                              // gateway has no such payment
        $this->assertSame(0, $this->entitlements($this->alice));
        $this->assertSame('pending', DB::table('pending_razorpay_orders')->where('razorpay_order_id', $order)->value('status'));
    }

    public function test_another_user_cannot_redeem_someone_elses_order(): void
    {
        $this->fakeRazorpay(['pay_1' => ['captured', 11000, 'order_T1']]);
        $order = $this->startPurchase($this->alice);
        // bob has his own checkout session but replays alice's signed payment
        $this->as($this->bob)->post(route('exam.series.buy', $this->series->id));
        $this->rzpCallback($order, 'pay_1');
        $this->assertSame(0, $this->entitlements($this->bob));
        $this->assertSame(0, $this->entitlements($this->alice));
    }

    public function test_a_payment_id_cannot_pay_for_a_second_order(): void
    {
        $this->fakeRazorpay(['pay_1' => ['captured', 11000, 'order_T1']]);
        $o1 = $this->startPurchase($this->alice);
        $this->rzpCallback($o1, 'pay_1');
        $o2 = $this->startPurchase($this->alice);       // second checkout (e.g. to stack validity)
        $this->rzpCallback($o2, 'pay_1', hash_hmac('sha256', $o2 . '|pay_1', self::SECRET));
        $this->assertSame(1, $this->entitlements($this->alice));
        $this->assertSame('pending', DB::table('pending_razorpay_orders')->where('razorpay_order_id', $o2)->value('status'));
    }

    public function test_webhook_fulfils_when_browser_never_returns_and_is_idempotent(): void
    {
        $this->fakeRazorpay();
        $order = $this->startPurchase($this->alice);                      // user closes the tab after paying

        $this->webhook($this->captured($order, 'pay_9', 11000))->assertOk();
        $this->assertSame(1, $this->entitlements($this->alice));
        $this->webhook($this->captured($order, 'pay_9', 11000))->assertOk();   // Razorpay retries deliveries
        $this->assertSame(1, $this->entitlements($this->alice));

        // and a late browser callback for the same payment does nothing more
        $this->fakeRazorpay(['pay_9' => ['captured', 11000, $order]]);
        $this->as($this->alice);
        $this->rzpCallback($order, 'pay_9');
        $this->assertSame(1, $this->entitlements($this->alice));
    }

    public function test_webhook_rejects_bad_signature_wrong_amount_wrong_currency_and_unknown_orders(): void
    {
        $this->fakeRazorpay();
        $order = $this->startPurchase($this->alice);

        $this->webhook($this->captured($order, 'pay_9', 11000), 'wrong-secret')->assertStatus(401);
        $this->webhook($this->captured($order, 'pay_9', 100))->assertOk();                 // acknowledged but ignored
        $this->webhook($this->captured($order, 'pay_9', 11000, 'USD'))->assertOk();
        $this->webhook($this->captured('order_NOPE', 'pay_9', 11000))->assertOk();
        $this->assertSame(0, $this->entitlements($this->alice));
        $this->assertSame('pending', DB::table('pending_razorpay_orders')->where('razorpay_order_id', $order)->value('status'));

        config(['services.razorpay.webhook_secret' => null]);                              // unset secret must fail closed
        $this->webhook($this->captured($order, 'pay_9', 11000), '')->assertStatus(401);
    }

    public function test_failed_payment_event_marks_order_failed(): void
    {
        $this->fakeRazorpay();
        $order = $this->startPurchase($this->alice);
        $this->webhook(['event' => 'payment.failed', 'payload' => ['payment' => ['entity' => ['order_id' => $order]]]])->assertOk();
        $this->assertSame('failed', DB::table('pending_razorpay_orders')->where('razorpay_order_id', $order)->value('status'));
        $this->webhook($this->captured($order, 'pay_9', 11000));                            // a failed order can no longer be fulfilled
        $this->assertSame(0, $this->entitlements($this->alice));
    }

    public function test_razorpay_outage_does_not_create_an_order_row(): void
    {
        Http::fake(['*' => Http::response(['error' => 'down'], 500)]);
        $this->as($this->alice)->post(route('exam.series.buy', $this->series->id));
        $this->withoutExceptionHandling();
        try {
            $this->post(route('razorpay.order', 'razorpay'));
            $this->fail('Expected 502');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e) {
            $this->assertSame(502, $e->getStatusCode());
        }
        $this->assertSame(0, DB::table('pending_razorpay_orders')->count());
    }
}
