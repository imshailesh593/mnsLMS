<?php 

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SupportTicket;
use Illuminate\Http\Request;
use App\Models\SupportTicketReply;
use Mail;
use App\Mail\TicketReplyMail;
use DB;





class SupportTicketControllers extends Controller
{
    public function index(Request $request)
    {
        $tickets = SupportTicket::when($request->search, function ($q) use ($request) {
            $q->where('subject', 'like', '%'.$request->search.'%')
              ->orWhere('email', 'like', '%'.$request->search.'%');
        })->latest()->paginate(10);

        return view('admin.support_tickets.index', compact('tickets'));
    }

    public function create()
    {
        return view('admin.support_tickets.create');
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

        return redirect()->route('admin.tickets')->with('success','Ticket created');
    }

    public function edit($id)
    {
        $ticket = SupportTicket::findOrFail($id);
        return view('admin.support_tickets.edit', compact('ticket'));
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
        $request->validate(['ticket_id' => 'required|integer|exists:support_tickets,id', 'message' => 'required|string|max:10000']);
        
    $reply = SupportTicketReply::create([
        'ticket_id' => $request->ticket_id,
        'sender' => 'admin',
        'message' => $request->message
    ]);

    $ticket = SupportTicket::find($request->ticket_id);

    Mail::to($ticket->email)->send(new TicketReplyMail($ticket,$reply));

    return response()->json(['status'=>true]);
    
   }
   
   
   public function ajax(Request $request)
{
    $tickets = Ticket::when($request->search, function ($q) use ($request) {
            $q->where('name', 'like', '%'.$request->search.'%')
              ->orWhere('email', 'like', '%'.$request->search.'%')
              ->orWhere('subject', 'like', '%'.$request->search.'%');
        })
        ->when($request->status, function ($q) use ($request) {
            $q->where('status', $request->status);
        })
        ->latest()
        ->paginate(10);

    return view('admin.tickets.table', compact('tickets'))->render();
}

    
    
    
    
    
    
  public function index2(Request $request)
{
    $tickets = SupportTicket::where('user_id', '!=' , 0)
        ->when($request->search, function ($q) use ($request) {
            $q->where(function ($sub) use ($request) {
                $sub->where('subject', 'like', '%'.$request->search.'%')
                    ->orWhere('email', 'like', '%'.$request->search.'%');
            });
        })
        ->latest()
        ->paginate(10);

    return view('admin.support_tickets.index', compact('tickets'));
}



    public function create2()
    {
        return view('admin.support_tickets.create');
    }

    public function store2(Request $request)
    {
        $request->validate([
            'name'=>'required',
            'email'=>'required|email',
            'subject'=>'required',
            'message'=>'required',
        ]);

        $ticket = SupportTicket::create([
            'name'    => $request->name,
            'email'   => $request->email,
            'subject' => $request->subject,
            'message' => $request->message,
            'user_id' => auth()->id(),
        ]);

        // 📧 Mail to User
        Mail::to($ticket->email)->send(new UserTicketCreatedMail($ticket));

        // 📧 Mail to Admin
        $adminEmail = config('mail.admin_email', env('ADMIN_EMAIL'));
        Mail::to($adminEmail)->send(new AdminTicketCreatedMail($ticket));

        return redirect()->route('admin.support_tickets')->with('success','Ticket created');
    }
    
    

    public function edit2($id)
    {
        $ticket = SupportTicket::findOrFail($id);
        return view('admin.support_tickets.edit', compact('ticket'));
    }

public function update2(Request $request, $id = null)
{
    $id = $id ?? $request->input('ticket_id');   // the edit form posts ticket_id in the body (route has no {id})
    $ticket = SupportTicket::findOrFail($id);

    // ✅ Validation
    $request->validate([
        'subject' => 'required|string|max:255',
        'message' => 'required|string',
    ]);

    // ✅ Update only editable fields
    $ticket->update([
        'subject' => $request->subject,
        'message' => $request->message,
    ]);

    return redirect()
        ->back()
        ->with('success', 'Ticket updated successfully');
}


    public function destroy2($id)
    {
        SupportTicket::where('id',$id)->delete();
        return back()->with('success','Ticket deleted');
    }
    
    
    
    public function reply2(Request $request)
    {
        $request->validate(['ticket_id' => 'required|integer|exists:support_tickets,id', 'message' => 'required|string|max:10000']);
        
    $reply = SupportTicketReply::create([
        'ticket_id' => $request->ticket_id,
        'sender' => 'admin',
        'user_id' => $request->user_id,
        'message' => $request->message,
    ]);
    
    DB::table('support_tickets')->where('id', $request->ticket_id)->update([
            'status' => $request->status,
            'reply' => $request->message,
        ]);

    $ticket = SupportTicket::find($request->ticket_id);

    Mail::to($ticket->email)->send(new TicketReplyMail($ticket,$reply));

    return redirect('/admin/support-ticket')->with('success','Success !');
    
   }
   
public function ajax2(Request $request)
{
    $tickets = SupportTicket::where('user_id', '!=', 0)
        ->when($request->search, function ($q) use ($request) {
            $q->where(function ($sub) use ($request) {
                $sub->where('name', 'like', '%'.$request->search.'%')
                    ->orWhere('email', 'like', '%'.$request->search.'%')
                    ->orWhere('subject', 'like', '%'.$request->search.'%');
            });
        })
        ->when($request->status, function ($q) use ($request) {
            $q->where('status', $request->status);
        })
        ->latest()
        ->paginate(10);

    return view('admin.support_tickets.table', compact('tickets'))->render();
}
    
    
    
    
    
    
    
    
    
}



?>