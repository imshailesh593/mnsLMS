<?php

namespace App\Models\Exam;

use Illuminate\Database\Eloquent\Model;

class ExamQuestion extends Model
{
    protected $table = 'exam_questions';
    protected $guarded = ['id'];

    protected $casts = ['options' => 'array', 'answer' => 'array', 'marks' => 'float'];

}
