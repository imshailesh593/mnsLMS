<?php

namespace App\Models\payment_gateway;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Paytm extends Model
{
    use HasFactory;

    protected $table = 'payment_histories';

    protected $fillable = ['item_type', 'item_id', 'user_id', 'amount', 'currency', 'identifier', 'transaction_keys'];

    /**
     * Verify a Paytm callback.
     * Paytm posts STATUS=TXN_SUCCESS along with ORDERID and TXNID on success.
     */
    public static function payment_status($identifier, $transaction_keys = [])
    {
        if (empty($transaction_keys['STATUS']) || $transaction_keys['STATUS'] !== 'TXN_SUCCESS') {
            return false;
        }

        if (empty($transaction_keys['ORDERID']) || empty($transaction_keys['TXNID'])) {
            return false;
        }

        session(['keys' => $transaction_keys]);

        return true;
    }

    /**
     * Paytm checkout is rendered via a server-side view.
     * This method is a no-op fallback so PaymentController::payment_create()
     * does not fatal-error if the route is ever hit for this gateway.
     */
    public static function payment_create($identifier)
    {
        return url()->previous();
    }
}
