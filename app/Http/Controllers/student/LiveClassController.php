<?php

namespace App\Http\Controllers\student;

use App\Http\Controllers\Controller;
use App\Models\Live_class;
use Illuminate\Http\Request;

class LiveClassController extends Controller
{
    function live_class_join($id)
    {
        $live_class = Live_class::where('id', $id)->first();
        abort_unless($live_class, 404);
        // paid content: only enrolled students (or the course's instructor / an admin) can join
        $me = auth()->user();
        if ($me->role !== 'admin' && !\App\Models\Enrollment::where('course_id', $live_class->course_id)->where('user_id', $me->id)->exists() && !is_course_instructor($live_class->course_id)) {
            abort(403, get_phrase('Not registered for this course.'));
        }

        if ($live_class->provider == 'zoom') {
            
            // $count = DB::table('live_classes')->where('id', $id)->where('meeting_link', '!=', 'null')->count();
            
            if(get_settings('zoom_web_sdk') == 'active'){
                return view('course_player.live_class.zoom_live_class', ['live_class' => $live_class]);
            }else{
                $meeting_info = json_decode($live_class->additional_info, true);
                return redirect($meeting_info['start_url']);
            }
            
            
            
            
        } else {
            return view('course_player.live_class.zoom_live_class', ['live_class' => $live_class]);
        }
    }
}
