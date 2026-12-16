<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Session;
use DB;

class InstructorPayment extends Model
{
    use HasFactory;
    public static function instructor_payment($identifier)
    {
        $payment_details = session('payment_details');
        $id = $payment_details['custom_field']['payout_id'];
        $data['status'] = 1;
        $data['payment_type'] = $identifier;
        Payout::where('id', $id)->update($data);
        
        
    $getUID = DB::table('payouts')->where('id', $id)->get();
    
    foreach($getUID as $getUIDAr){
        $userId = $getUIDAr->user_id;
    }
        
    
    $totalEarning = DB::table('payment_histories as ph')
    ->join('enrollments2s as e', function ($join) {
        $join
        // ->on('ph.user_id', '=', 'e.user_id')
             ->on('ph.course_id', '=', 'e.course_id');
    })
    ->where('e.user_id', $userId)
    ->select(DB::raw('SUM(ph.amount * ph.no_of_kids) as total_earning'))
    ->value('total_earning');
    
    $IrevenueArr = DB::table('instructor_revanue')->where('instructor_id', $userId)->get();
    $irev = 0;
     
    foreach($IrevenueArr as $IrevenueAr){
    $irev = $IrevenueAr->instructor_revanue;
    }
     
    $totalEarning = $totalEarning*$irev/100;
    // total earning
     
    $withdrawlAmt = DB::table('withdrawl')->where('user_id', $userId)->where('status', 1)->sum('withdrawl_amount');
                                       
                                       
    $leftamt = $totalEarning - $withdrawlAmt;
    // total available balance
    if($leftamt <= 0){
     $leftamt = 0;
    }
        
        
        
         
        $withdrawlExist = DB::table('withdrawl')->where('user_id', $userId)->where('status', 0)->exists();
        
        if($withdrawlExist){
            
            DB::table('withdrawl')->where('user_id', $userId)->where('withdrawl_amount', $leftamt)->update([
                    'status' => 1,
                ]);
        }
        
        
        
        
        
        Session::flash('success_message', 'Instructor payment successfully.');
        return redirect($payment_details['cancel_url']);
    }
}
