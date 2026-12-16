<?php 


namespace App\Mail;

use App\Models\SupportTicket;
use Illuminate\Mail\Mailable;

class AdminTicketCreatedMail extends Mailable
{
    public $ticket;

    public function __construct(SupportTicket $ticket)
    {
        $this->ticket = $ticket;
    }

    public function build()
    {
        return $this->subject('New Support Ticket Received')
            ->view('emails.admin_ticket_created');
    }
}






?>