<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class CourseCreatedForReview extends Mailable
{
    use Queueable, SerializesModels;

    public $course;
    public $user;

    public function __construct($course, $user)
    {
        $this->course = $course;
        $this->user   = $user;
    }

    public function build()
    {
        return $this->subject('New Course Created – Review Required')
            ->view('emails.course_created_for_review');
    }
}
