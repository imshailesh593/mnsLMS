<?php

namespace App\Http\Controllers;

use App\Models\FileUploader;
use App\Models\payment_gateway\Paytm;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;

class PaymentController extends Controller
{

    public function index()
    {
        $payment_details = session('payment_details');
        if (!$payment_details || !is_array($payment_details) || count($payment_details) <= 0) {
            Session::flash('error', get_phrase('Payment not configured yet'));
            return redirect()->back();
        }
        if ($payment_details['payable_amount'] <= 0) {
            Session::flash('error', get_phrase("Payable amount cannot be less than 1"));
            return redirect()->to($payment_details['cancel_url']);
        }

        $page_data['payment_details']  = $payment_details;
        $page_data['payment_gateways'] = DB::table('payment_gateways')->where('status', 1)->get();
        return view('payment.index', $page_data);
    }

    public function show_payment_gateway_by_ajax($identifier)
    {
        $page_data['payment_details'] = session('payment_details');
        $page_data['payment_gateway'] = DB::table('payment_gateways')->where('identifier', $identifier)->first();
        return view('payment.' . $identifier . '.index', $page_data);
    }

    public function payment_success($identifier, Request $request)
    {
        $payment_details = session('payment_details');
        $payment_gateway = DB::table('payment_gateways')->where('identifier', $identifier)->where('status', 1)->first();
        if (!$payment_gateway || !is_array($payment_details)) {
            Session::flash('error', get_phrase('Payment session expired. Please try again.'));
            return redirect()->route('home');
        }
        $model_full_path = str_replace(' ', '', 'App\Models\payment_gateway\ ' . $payment_gateway->model_name);

        $status = $model_full_path::payment_status($identifier, $request->all());
        if ($status !== true) {
            Session::flash('error', get_phrase('Payment failed! Please try again.'));
            return redirect()->to($payment_details['cancel_url'] ?? route('cart'));
        }

        if ($identifier === 'razorpay') {
            $order_id = (string) $request->razorpay_order_id;

            // Atomically claim the order. If the webhook (or a double click) got there first, do nothing twice.
            $claimed = DB::table('pending_razorpay_orders')
                ->where('razorpay_order_id', $order_id)
                ->where('user_id', auth()->id())
                ->where('status', 'pending')
                ->update([
                    'status'              => 'fulfilled',
                    'razorpay_payment_id' => $request->razorpay_payment_id,
                    'updated_at'          => now(),
                ]);

            if (!$claimed) {
                Session::forget('payment_details');
                Session::flash('success', get_phrase('Your payment is already confirmed.'));
                return redirect()->route('purchase_history');
            }

            // Use the server-stored order, never the mutable session copy.
            $pending         = DB::table('pending_razorpay_orders')->where('razorpay_order_id', $order_id)->first();
            $payment_details = json_decode($pending->payment_details, true);
            Session::put('payment_details', $payment_details);
            Session::put('keys', [
                'razorpay_payment_id' => $request->razorpay_payment_id,
                'razorpay_order_id'   => $order_id,
            ]);

            try {
                $success_model    = $payment_details['success_method']['model_name'];
                $success_function = $payment_details['success_method']['function_name'];
                $model_full_path  = str_replace(' ', '', 'App\Models\ ' . $success_model);
                return $model_full_path::$success_function($identifier);
            } catch (\Throwable $e) {
                DB::table('pending_razorpay_orders')->where('razorpay_order_id', $order_id)
                    ->update(['status' => 'pending', 'razorpay_payment_id' => null, 'updated_at' => now()]);
                \Log::error('Razorpay fulfilment failed', ['order' => $order_id, 'error' => $e->getMessage()]);
                Session::flash('error', get_phrase('Payment received but enrollment failed. Please contact support; do not pay again.'));
                return redirect()->route('purchase_history');
            }
        }

        $success_model    = $payment_details['success_method']['model_name'];
        $success_function = $payment_details['success_method']['function_name'];
        $model_full_path  = str_replace(' ', '', 'App\Models\ ' . $success_model);
        return $model_full_path::$success_function($identifier);
    }

    public function payment_create($identifier)
    {
        $payment_details      = session('payment_details');
        $payment_gateway      = DB::table('payment_gateways')->where('identifier', $identifier)->first();
        $model_name           = $payment_gateway->model_name;
        $model_full_path      = str_replace(' ', '', 'App\Models\payment_gateway\ ' . $model_name);
        $created_payment_link = $model_full_path::payment_create($identifier);

        return redirect()->to($created_payment_link);
    }

    public function payment_razorpay($identifier)
    {
        $payment_details = session('payment_details');
        if (!$payment_details || !is_array($payment_details)) {
            Session::flash('error', get_phrase('Payment session expired. Please try again.'));
            return redirect()->route('home');
        }

        $payment_gateway = DB::table('payment_gateways')->where('identifier', $identifier)->first();
        if (!$payment_gateway) {
            Session::flash('error', get_phrase('Payment gateway not configured.'));
            return redirect()->back();
        }

        $model_name      = $payment_gateway->model_name;
        $model_full_path = str_replace(' ', '', 'App\Models\payment_gateway\ ' . $model_name);
        $data            = $model_full_path::payment_create($identifier);

        return view('payment.razorpay.payment', compact('data'));
    }

    public function make_paytm_order(Request $request)
    {
        return view('payment.paytm.paytm_merchant_checkout');
    }

    public function paytm_paymentCallback(Request $request)
    {
        $payment_details = session('payment_details');
        $cancel_url      = $payment_details['cancel_url'] ?? route('payment');

        if (empty($request->STATUS) || $request->STATUS !== 'TXN_SUCCESS') {
            Session::flash('error', get_phrase('Payment failed! Please try again.'));
            return redirect()->to($cancel_url);
        }

        Session::flash('success', get_phrase('Your payment is successful.'));
        return redirect()->to($cancel_url);
    }
}
