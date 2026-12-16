<?php

namespace App\Models\payment_gateway;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Razorpay\Api\Api;

class Razorpay extends Model
{
    use HasFactory;

    public static function payment_status($identifier, $transaction_keys = [])
    {
        $payment_id = $transaction_keys['razorpay_payment_id'] ?? '';
        $order_id   = $transaction_keys['razorpay_order_id'] ?? '';
        $signature  = $transaction_keys['razorpay_signature'] ?? '';

        if (empty($payment_id) || empty($order_id) || empty($signature)) {
            return false;
        }

        $payment_gateway = DB::table('payment_gateways')->where('identifier', $identifier)->first();
        $keys            = json_decode($payment_gateway->keys, true);

        $public_key = $keys['public_key'];
        $secret_key = $keys['secret_key'];

        // Verify HMAC-SHA256 signature before making any API call
        $expected_signature = hash_hmac('sha256', $order_id . '|' . $payment_id, $secret_key);
        if (!hash_equals($expected_signature, $signature)) {
            return false;
        }

        // The order must be one WE created for THIS user and still be unfulfilled.
        $pending = DB::table('pending_razorpay_orders')
            ->where('razorpay_order_id', $order_id)
            ->where('user_id', auth()->id())
            ->where('status', 'pending')
            ->first();
        if (!$pending) {
            return false;
        }
        $expected_details = json_decode($pending->payment_details, true);
        $expected_amount  = (int) round(($expected_details['payable_amount'] ?? 0) * 100);
        if ($expected_amount <= 0) {
            return false;
        }
        // A payment id can only ever be used once
        if (DB::table('pending_razorpay_orders')->where('razorpay_payment_id', $payment_id)->exists()) {
            return false;
        }

        $curl = curl_init();

        curl_setopt_array($curl, array(
            CURLOPT_URL            => 'https://api.razorpay.com/v1/payments/' . urlencode($payment_id),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING       => '',
            CURLOPT_MAXREDIRS      => 10,
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION   => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST  => 'GET',
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER     => array(
                'Authorization: Basic ' . base64_encode($public_key . ':' . $secret_key),
            ),
        ));

        $response = curl_exec($curl);
        curl_close($curl);

        $response = json_decode($response);

        if (
            isset($response->status) && $response->status === 'captured'
            && ($response->order_id ?? null) === $order_id
            && (int) ($response->amount ?? 0) === $expected_amount
            && strtoupper($response->currency ?? '') === strtoupper($payment_gateway->currency)
        ) {
            return true;
        }

        return false;
    }

    public static function payment_create($identifier)
    {
        $payment_details = session('payment_details');
        $user            = DB::table('users')->where('id', auth()->user()->id)->first();
        $model           = $payment_details['success_method']['model_name'];
        $payment_gateway = DB::table('payment_gateways')
                ->where('identifier', $identifier)
                ->first();

        if ($model == 'InstructorPayment') {
            $settings = DB::table('users')->where('id', $payment_details['items'][0]['id'])
                ->value('paymentkeys');
            $keys = isset($settings) ? json_decode($settings) : null;

            $public_key = $secret_key = '';
            if ($keys) {
                $public_key = $keys->razorpay->public_key;
                $secret_key = $keys->razorpay->secret_key;
            }

        } else {
            
            $keys = json_decode($payment_gateway->keys, true);

            $public_key = $keys['public_key'];
            $secret_key = $keys['secret_key'];
            $color      = '';
        }

        $receipt_id = Str::random(20);
        if (($payment_details['payable_amount'] ?? 0) <= 0) {
            abort(422, 'Invalid payable amount');
        }
        $api        = new Api($public_key, $secret_key);

        $order = $api->order->create(array(
            'receipt'  => $receipt_id,
            'notes'    => ['user_id' => (string) auth()->id()],
            'amount'   => round($payment_details['payable_amount'] * 100, 2),
            'currency' => $payment_gateway->currency,
        ));

        // Persist order so webhook can fulfill it if redirect flow fails
        DB::table('pending_razorpay_orders')->insert([
            'razorpay_order_id' => $order['id'],
            'user_id'           => auth()->user()->id,
            'payment_details'   => json_encode($payment_details),
            'identifier'        => $identifier,
            'status'            => 'pending',
            'created_at'        => now(),
            'updated_at'        => now(),
        ]);

        $page_data = [
            'order_id'    => $order['id'],
            'razorpay_id' => $public_key,
            'amount'      => round($payment_details['payable_amount'] * 100, 2),

            'name'        => $user->name,
            'currency'    => $payment_gateway->currency,
            'email'       => $user->email,
            'phone'       => $user->phone,
            'address'     => $user->address,
            'description' => isset($payment_details['custom_field']['description']) ? $payment_details['custom_field']['description'] : '',
        ];

        $data = [
            'page_data'       => $page_data,
            'color'           => null,
            'payment_details' => $payment_details,
        ];
        return $data;
    }
}
