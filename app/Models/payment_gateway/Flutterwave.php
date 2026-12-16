<?php

namespace App\Models\payment_gateway;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Flutterwave extends Model
{
    use HasFactory;

    /**
     * Verify a Flutterwave transaction.
     * Called by PaymentController::payment_success() after the redirect.
     * Flutterwave appends: transaction_id, tx_ref, status to the redirect URL.
     */
    public static function payment_status($identifier, $transaction_keys = [])
    {
        $transaction_id = $transaction_keys['transaction_id'] ?? '';
        $status         = $transaction_keys['status'] ?? '';

        // Reject immediately if Flutterwave itself reports failure
        if (empty($transaction_id) || $status !== 'successful') {
            return false;
        }

        $payment_gateway = DB::table('payment_gateways')->where('identifier', $identifier)->first();
        $keys            = json_decode($payment_gateway->keys, true);
        $test_mode       = $payment_gateway->test_mode == 1;

        $secret_key = $test_mode ? ($keys['public_key'] ?? '') : ($keys['secret_key'] ?? '');

        if (empty($secret_key)) {
            return false;
        }

        // Verify with Flutterwave API
        $curl = curl_init();

        curl_setopt_array($curl, [
            CURLOPT_URL            => 'https://api.flutterwave.com/v3/transactions/' . intval($transaction_id) . '/verify',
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
                'Content-Type: application/json',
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
            && $result['status'] === 'success'
            && isset($result['data']['status'])
            && $result['data']['status'] === 'successful';
    }

    /**
     * Flutterwave payment is initiated entirely in the browser via the JS SDK.
     * This method is a no-op fallback so PaymentController::payment_create()
     * does not fatal-error if the route is ever hit for this gateway.
     */
    public static function payment_create($identifier)
    {
        return url()->previous();
    }
}
