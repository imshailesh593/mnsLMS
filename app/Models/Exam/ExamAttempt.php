<?php

namespace App\Models\Exam;

use Illuminate\Database\Eloquent\Model;

class ExamAttempt extends Model
{
    protected $table = 'exam_attempts';
    protected $guarded = ['id'];

    protected $casts = ['started_at' => 'datetime', 'deadline_at' => 'datetime', 'submitted_at' => 'datetime', 'result' => 'array'];
    public function test() { return $this->belongsTo(ExamTest::class, 'test_id'); }
    public function answers() { return $this->hasMany(ExamAnswer::class, 'attempt_id'); }

}
