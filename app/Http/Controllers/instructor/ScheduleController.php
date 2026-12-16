<?php 


namespace App\Http\Controllers\instructor;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Appointment;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ScheduleController extends Controller
{
    // All schedules list
    public function index()
    {
        $schedules = Appointment::where('teacher_id', Auth::id())->latest()->get();
        return view('instructor.schedule.index', compact('schedules'));
    }

    // Show create form
    public function create()
    {
        return view('instructor.schedule.create');
    }

    // Store schedule
    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required',
            'wise' => 'required',
            'meeting_time' => 'required',
            'meeting_time_end' => 'required',
        ]);

        $data = [
            'teacher_id' => Auth::id(),
            'title' => $request->title,
            'wise' => $request->wise,
            'day' => $request->mdays,
            'meeting_date' => $request->meeting_date,
            'meeting_time' => $request->meeting_time,
            'meeting_time_end' => $request->meeting_time_end,
        ];

        Appointment::create($data);

        return redirect()->back()->with('msg', 'Schedule created successfully');
    }

    // Check availability
    public function check_availability(Request $req)
    {
        $exists = Appointment::where('teacher_id', Auth::id())
            ->where('meeting_date', $req->meeting_date)
            ->where(function($query) use ($req) {
                $query->whereBetween('meeting_time', [$req->meeting_time, $req->meeting_time_end])
                      ->orWhereBetween('meeting_time_end', [$req->meeting_time, $req->meeting_time_end]);
            })
            ->exists();

        if($exists){
            return "<span class='text-danger'>Already booked in this slot</span>";
        }else{
            return "<span class='text-success'>Available</span>";
        }
    }
}



?>