<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;

class RazorpayWebhookController extends Controller
{
    public function handle(Request $request)
    {
        $webhookSecret = config('services.razorpay.webhook_secret');

        // Verify webhook signature
        $receivedSignature = $request->header('X-Razorpay-Signature');
        $expectedSignature = $webhookSecret ? hash_hmac('sha256', $request->getContent(), $webhookSecret) : '';

        if (!$webhookSecret || !hash_equals($expectedSignature, (string) $receivedSignature)) {
            Log::warning('Razorpay webhook: invalid signature');
            return response('Unauthorized', 401);
        }

        $payload = $request->json()->all();
        $event   = $payload['event'] ?? '';

        if ($event === 'payment.captured') {
            $this->handlePaymentCaptured($payload);
        }

        if ($event === 'payment.failed') {
            $this->handlePaymentFailed($payload);
        }

        return response('OK', 200);
    }

    private function handlePaymentCaptured(array $payload): void
    {
        $paymentId = $payload['payload']['payment']['entity']['id'] ?? null;
        $orderId   = $payload['payload']['payment']['entity']['order_id'] ?? null;

        if (!$orderId) {
            Log::warning('Razorpay webhook: payment.captured missing order_id', $payload);
            return;
        }

        $pending = DB::table('pending_razorpay_orders')
            ->where('razorpay_order_id', $orderId)
            ->first();

        if (!$pending) {
            Log::info("Razorpay webhook: no pending order for {$orderId}");
            return;
        }

        $expectedDetails = json_decode($pending->payment_details, true);
        $expectedAmount  = (int) round(($expectedDetails['payable_amount'] ?? 0) * 100);
        $paidAmount      = (int) ($payload['payload']['payment']['entity']['amount'] ?? 0);
        $paidCurrency    = strtoupper((string) ($payload['payload']['payment']['entity']['currency'] ?? ''));
        $gatewayCurrency = strtoupper((string) DB::table('payment_gateways')->where('identifier', $pending->identifier)->value('currency'));
        if ($gatewayCurrency !== '' && $paidCurrency !== $gatewayCurrency) {
            Log::error("Razorpay webhook: currency mismatch for {$orderId} (paid {$paidCurrency}, expected {$gatewayCurrency})");
            return;
        }
        if ($expectedAmount <= 0 || $paidAmount !== $expectedAmount) {
            Log::error("Razorpay webhook: amount mismatch for {$orderId} (paid {$paidAmount}, expected {$expectedAmount})");
            return;
        }

        if ($pending->status === 'fulfilled') {
            Log::info("Razorpay webhook: order {$orderId} already fulfilled by redirect flow");
            return;
        }

        // Mark fulfilled first to prevent race conditions
        $updated = DB::table('pending_razorpay_orders')
            ->where('razorpay_order_id', $orderId)
            ->where('status', 'pending')
            ->update([
                'status'              => 'fulfilled',
                'razorpay_payment_id' => $paymentId,
                'updated_at'          => now(),
            ]);

        if (!$updated) {
            // Another process already handled it
            return;
        }

        $paymentDetails = json_decode($pending->payment_details, true);
        $identifier     = $pending->identifier;
        $userId         = $pending->user_id;

        try {
            // Set auth context
            Auth::loginUsingId($userId);

            // Set session context that success models expect
            Session::put('payment_details', $paymentDetails);
            Session::put('keys', [
                'razorpay_payment_id' => $paymentId,
                'razorpay_order_id'   => $orderId,
            ]);

            $successModel    = $paymentDetails['success_method']['model_name'];
            $successFunction = $paymentDetails['success_method']['function_name'];
            $modelFullPath   = str_replace(' ', '', 'App\Models\ ' . $successModel);

            // Call the success function — ignore the redirect response it returns
            $modelFullPath::$successFunction($identifier);

            Log::info("Razorpay webhook: fulfilled order {$orderId} for user {$userId} via {$successModel}::{$successFunction}");
        } catch (\Throwable $e) {
            Log::error("Razorpay webhook: fulfillment failed for order {$orderId}", [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            // Roll back fulfilled status so it can be retried
            DB::table('pending_razorpay_orders')
                ->where('razorpay_order_id', $orderId)
                ->update(['status' => 'pending', 'razorpay_payment_id' => null, 'updated_at' => now()]);
        } finally {
            Auth::logout();
            Session::forget(['payment_details', 'keys', 'session_id']);
        }
    }

    private function handlePaymentFailed(array $payload): void
    {
        $orderId = $payload['payload']['payment']['entity']['order_id'] ?? null;

        if (!$orderId) return;

        DB::table('pending_razorpay_orders')
            ->where('razorpay_order_id', $orderId)
            ->where('status', 'pending')
            ->update(['status' => 'failed', 'updated_at' => now()]);

        Log::info("Razorpay webhook: payment failed for order {$orderId}");
    }
}
