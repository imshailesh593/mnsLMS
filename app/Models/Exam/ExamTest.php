<?php

namespace App\Models\Exam;

use Illuminate\Database\Eloquent\Model;

class ExamTest extends Model
{
    protected $table = 'exam_tests';
    protected $guarded = ['id'];

    public function examType() { return $this->belongsTo(ExamType::class, 'exam_type_id'); }
    public function sections() { return $this->hasMany(ExamSection::class, 'test_id')->orderBy('position')->orderBy('id'); }
    public function scopePublished($q) { return $q->where('status', 'published'); }

}
