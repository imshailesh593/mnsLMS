<?php

namespace App\Models\Exam;

use Illuminate\Database\Eloquent\Model;

class ExamPart extends Model
{
    protected $table = 'exam_parts';
    protected $guarded = ['id'];

    public function groups() { return $this->hasMany(ExamGroup::class, 'part_id')->orderBy('position'); }

}
