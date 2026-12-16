<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SupportTicket extends Model
{
    protected $fillable = [
        'user_id','name','email','subject','message','status', 'reply'
    ];
    
    
    public function replies()
    {
       return $this->hasMany(SupportTicketReply::class,'ticket_id');
    }

    
    
}








?>