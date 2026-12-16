<?php

namespace App\Models\Exam;

use Illuminate\Database\Eloquent\Model;

class SpeakingRecording extends Model
{
    protected $table = 'exam_speaking_recordings';

    protected $fillable = [
        'attempt_id', 'question_id', 'user_id', 'storage_path',
        'mime_type', 'duration_seconds', 'size_bytes', 'chunks_received', 'status',
    ];
}
