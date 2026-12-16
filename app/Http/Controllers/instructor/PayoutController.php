<?php

namespace App\Http\Controllers\instructor;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Payout;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use DB;

class PayoutController extends Controller
{
    public function index()
    {
        $page_data['start_date'] = strtotime('first day of this month');
        $page_data['end_date']   = strtotime('last day of this month');

// modify date and prepare to compare with database
        if (request()->has('eDateRange')) {
            $date                    = explode('-', urldecode(request()->query('eDateRange')));
            $page_data['start_date'] = strtotime($date[0] . ' 00:00:00');
            $page_data['end_date']   = strtotime($date[1] . ' 23:59:59');
        }
        $query = Payout::where('user_id', auth()->user()->id)->where('created_at', '>=', date('Y-m-d H:i:s', $page_data['start_date']))
            ->where('created_at', '<=', date('Y-m-d H:i:s', $page_data['end_date']))->latest('id');

        $page_data['payout_reports'] = $query->paginate(10)->appends(request()->query('eDateRange'));
        $page_data['payout_request'] = Payout::where('user_id', auth()->user()->id)->where('status', 0)->first();
        $page_data['total_payout']   = instructor_total_payout();
        $page_data['balance']        = instructor_available_balance();

        return view('instructor.payout_report.index', $page_data);
    }
    
    
    function payout_report_withdrawal(Request $req){
        
        
        
    }
    

    public function store(Request $request)
    {
        // check old request
        if (Payout::where('user_id', auth()->user()->id)->where('status', 0)->exists()) {
            Session::flash('error', get_phrase('Your request is in process.'));
            return redirect()->back();
        }

        // check amount validity
        $total_income      = instructor_total_revenue();
        $total_payout      = instructor_total_payout();
        $balance_remaining = $total_income - $total_payout;
        
        
        
        
    $userId = auth()->user()->id;
    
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
     
    $withdrawlAmt = DB::table('withdrawl')->where('user_id', auth()->user()->id)->where('status', 1)->get();
                                       
    $amt = 0;
                                       
    foreach ($withdrawlAmt as $withdrawlAmtAr){
        $amt = $withdrawlAmtAr->withdrawl_amount;
    }
                                       
    $leftamt = $totalEarning - $amt;
    // total available balance
    if($leftamt <= 0){
     $leftamt = 0;
    }
        
        
        
        
        
        

        // if ($request->amount < 1 || $request->amount > $balance_remaining) {
        
        if($leftamt < 1){
            Session::flash('error', get_phrase('You do not have sufficient balance.'));
            return redirect()->back();
        }

        $data['user_id'] = auth()->user()->id;
        $data['amount']  = $leftamt;
        Payout::insert($data);
        
        $withdrawlExist = DB::table('withdrawl')->where('user_id', auth()->user()->id)->where('status', 1)->exists();
        
        if($withdrawlExist){
            
              $withdrawlAmt = DB::table('withdrawl')->where('user_id', auth()->user()->id)->where('status', 1)->get();
                                       
              $amt = 0;
                                       
              foreach ($withdrawlAmt as $withdrawlAmtAr){
                  $amt = $withdrawlAmtAr->withdrawl_amount;
              }
            
            
            DB::table('withdrawl')->where('user_id', auth()->user()->id)->where('status', 1)->update([
                    'withdrawl_amount' => $leftamt+$amt,
                ]);
        }else{
        
        DB::table('withdrawl')->insert([
            'user_id'=> auth()->user()->id, 
             'withdrawl_amount' => $leftamt,
            ]);
            
        }

        Session::flash('success', get_phrase('Your request has been submitted.'));
        return redirect()->back();
    }

    public function delete($id)
    {
        if (Payout::where('id', $id)->where('user_id', auth()->user()->id)->doesntExist()) {
            Session::flash('error', get_phrase('Data not found.'));
            return redirect()->back();
        }
        Payout::where('id', $id)->delete();
        Session::flash('success', get_phrase('Your request has been deleted.'));
        return redirect()->back();
    }
}
