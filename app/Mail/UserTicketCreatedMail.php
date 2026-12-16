<?php 


namespace App\Mail;

use App\Models\SupportTicket;
use Illuminate\Mail\Mailable;

class UserTicketCreatedMail extends Mailable
{
    public $ticket;

    public function __construct(SupportTicket $ticket)
    {
        $this->ticket = $ticket;
    }

    public function build()
    {
        return $this->subject('Your Support Ticket Has Been Created')
            ->view('emails.user_ticket_created');
    }
}




?>