<?php

namespace App\Models\Exam;

use Illuminate\Database\Eloquent\Model;

class ExamSection extends Model
{
    protected $table = 'exam_sections';
    protected $guarded = ['id'];

    public function parts() { return $this->hasMany(ExamPart::class, 'section_id')->orderBy('position'); }

}
