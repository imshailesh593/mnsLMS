<?php 

namespace App\Mail;

use App\Models\SupportTicket;
use Illuminate\Mail\Mailable;



class TicketReplyMail extends Mailable
{
    public $ticket;
    public $reply;

    public function __construct($ticket,$reply)
    {
        $this->ticket = $ticket;
        $this->reply  = $reply;
    }

    public function build()
    {
        return $this->subject('New Ticket Reply')
            ->view('emails.ticket_reply');
    }
}





?>