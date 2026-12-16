<?php

namespace App\Models\Exam;

use Illuminate\Database\Eloquent\Model;

class ExamAnswer extends Model
{
    protected $table = 'exam_answers';
    protected $guarded = ['id'];

    protected $casts = ['answer' => 'array', 'flagged' => 'boolean'];

}
