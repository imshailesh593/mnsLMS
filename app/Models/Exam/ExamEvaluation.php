<?php

namespace App\Models\Exam;

use Illuminate\Database\Eloquent\Model;

class ExamEvaluation extends Model
{
    protected $table = 'exam_evaluations';
    protected $guarded = ['id'];
    protected $casts = [
        'scores' => 'array',
        'ai_scores' => 'array',
        'claimed_at' => 'datetime',
        'marked_at' => 'datetime',
        'remark_requested_at' => 'datetime',
        'ai_generated_at' => 'datetime',
    ];

    public function attempt() { return $this->belongsTo(ExamAttempt::class, 'attempt_id'); }
    public function question() { return $this->belongsTo(ExamQuestion::class, 'question_id'); }
}
