<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Appointment extends Model
{
    use HasFactory;

    protected $fillable = [
        'teachers',
        'title',
        'wise',
        'day',
        'meeting_date',
        'meeting_time',
        'meeting_time_end',
        'reason',
        'user_id',
        'status'
    ];

    public function teacher()
    {
        return $this->belongsTo(User::class, 'teachers');
    }
}


?>