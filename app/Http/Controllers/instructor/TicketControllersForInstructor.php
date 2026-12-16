<?php 

namespace App\Http\Controllers\instructor;

use App\Http\Controllers\Controller;
use App\Models\SupportTicket;
use Illuminate\Http\Request;
use App\Models\SupportTicketReply;
use Mail;
use App\Mail\TicketReplyMail;





class TicketControllersForInstructor extends Controller
{
    public function index(Request $request)
    {
        $tickets = SupportTicket::when($request->search, function ($q) use ($request) {
            $q->where('subject', 'like', '%'.$request->search.'%')
              ->orWhere('email', 'like', '%'.$request->search.'%');
        })->latest()->paginate(10);

        return view('instructor.support_tickets.index', compact('tickets'));
    }

    public function create()
    {
        return view('instructor.support_tickets.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'=>'required',
            'email'=>'required|email',
            'subject'=>'required',
            'message'=>'required',
        ]);

        SupportTicket::create([
            'name'    => $request->name,
            'email'   => $request->email,
            'subject' => $request->subject,
            'message' => $request->message,
            'user_id' => auth()->id(),
        ]);

        return redirect()->route('instructor.tickets')->with('success','Ticket created');
    }

    public function edit($id)
    {
        $ticket = SupportTicket::findOrFail($id);
        return view('instructor.support_tickets.edit', compact('ticket'));
    }

    public function update(Request $request, $id)
    {
        $ticket = SupportTicket::findOrFail($id);
        $ticket->update($request->only('status'));

        return back()->with('success','Ticket updated');
    }

    public function destroy($id)
    {
        SupportTicket::where('id',$id)->delete();
        return back()->with('success','Ticket deleted');
    }
    
    
    
    public function reply(Request $request)
    {
        
    $reply = SupportTicketReply::create([
        'ticket_id' => $request->ticket_id,
        'sender' => 'instructor',
        'message' => $request->message
    ]);

    $ticket = SupportTicket::find($request->ticket_id);

    Mail::to($ticket->email)->send(new TicketReplyMail($ticket,$reply));

    return response()->json(['status'=>true]);
    
   }
   
   
   public function ajax(Request $request)
{
    $tickets = SupportTicket::when($request->search, function ($q) use ($request) {
            $q->where('name', 'like', '%'.$request->search.'%')
              ->orWhere('email', 'like', '%'.$request->search.'%')
              ->orWhere('subject', 'like', '%'.$request->search.'%');
        })
        ->when($request->status, function ($q) use ($request) {
            $q->where('status', $request->status);
        })
        ->latest()
        ->paginate(10);

    return view('instructor.tickets.table', compact('tickets'))->render();
}

    
    
    
    
    
    
    
    
    
    
    
    
    
}



?>