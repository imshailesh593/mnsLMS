<?php

namespace App\Models\payment_gateway;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Paystack extends Model
{
    use HasFactory;

    /**
     * Verify a Paystack transaction by reference.
     * Called by PaymentController::payment_success() after the JS callback redirects back.
     * Expects $transaction_keys['reference'] from the redirect URL.
     */
    public static function payment_status($identifier, $transaction_keys = [])
    {
        $reference = $transaction_keys['reference'] ?? '';

        if (empty($reference) || !preg_match('/^[a-zA-Z0-9_-]+$/', $reference)) {
            return false;
        }

        $payment_gateway = DB::table('payment_gateways')->where('identifier', $identifier)->first();
        $keys            = json_decode($payment_gateway->keys, true);
        $test_mode       = $payment_gateway->test_mode == 1;

        $secret_key = $test_mode ? ($keys['secret_test_key'] ?? '') : ($keys['secret_live_key'] ?? '');

        if (empty($secret_key)) {
            return false;
        }

        $curl = curl_init();

        curl_setopt_array($curl, [
            CURLOPT_URL            => 'https://api.paystack.co/transaction/verify/' . $reference,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING       => '',
            CURLOPT_MAXREDIRS      => 10,
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_HTTP_VERSION   => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST  => 'GET',
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER     => [
                'Authorization: Bearer ' . $secret_key,
                'Cache-Control: no-cache',
            ],
        ]);

        $response = curl_exec($curl);
        $err      = curl_error($curl);
        curl_close($curl);

        if ($err || empty($response)) {
            return false;
        }

        $result = json_decode($response, true);

        return isset($result['status'])
            && $result['status'] === true
            && isset($result['data']['status'])
            && $result['data']['status'] === 'success';
    }

    /**
     * Paystack payment is initiated entirely in the browser via the JS SDK.
     * This method is a no-op fallback so PaymentController::payment_create()
     * does not fatal-error if the route is ever hit for this gateway.
     */
    public static function payment_create($identifier)
    {
        return url()->previous();
    }
}
