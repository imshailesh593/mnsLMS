<?php

namespace App\Models;

use App\Models\Exam\ExamSeries;
use App\Models\Exam\SeriesEntitlement;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;

/** Success handler for test-series purchases (called by the verified Razorpay redirect or webhook). */
class PurchaseTestSeries
{
    public static function purchase_series($identifier)
    {
        $details = session('payment_details');
        $keys    = session('keys');
        $ref     = is_array($keys) ? ($keys['razorpay_payment_id'] ?? null) : null;
        $userId  = auth()->id();
        $seriesId = (int) ($details['items'][0]['id'] ?? 0);
        $series  = ExamSeries::find($seriesId);

        if ($series && $userId) {
            DB::transaction(function () use ($series, $userId, $details, $identifier, $ref) {
                // idempotent on the gateway payment id
                if ($ref && SeriesEntitlement::where('payment_ref', $ref)->exists()) {
                    return;
                }
                $existing = SeriesEntitlement::where('user_id', $userId)->where('series_id', $series->id)
                    ->orderByDesc('valid_until')->lockForUpdate()->first();
                $base = ($existing && $existing->valid_until && $existing->valid_until->isFuture()) ? $existing->valid_until : now();

                SeriesEntitlement::create([
                    'user_id'      => $userId,
                    'series_id'    => $series->id,
                    'valid_until'  => $series->validity_days > 0 ? $base->copy()->addDays($series->validity_days) : null,
                    'amount'       => (float) ($details['payable_amount'] ?? 0),
                    'payment_type' => $identifier,
                    'payment_ref'  => $ref,
                ]);
            });
        }

        Session::forget(['payment_details', 'keys', 'session_id']);
        Session::flash('success', 'Test series unlocked.');
        return redirect()->route('exam.index');
    }
}
