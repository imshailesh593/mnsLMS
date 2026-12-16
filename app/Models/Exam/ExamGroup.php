<?php

namespace App\Models\Exam;

use Illuminate\Database\Eloquent\Model;

class ExamGroup extends Model
{
    protected $table = 'exam_groups';
    protected $guarded = ['id'];

    protected $casts = ['config' => 'array'];
    public function questions() { return $this->hasMany(ExamQuestion::class, 'group_id')->orderBy('number'); }

}
