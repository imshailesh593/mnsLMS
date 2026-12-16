<?php

namespace App\Models\Exam;

use Illuminate\Database\Eloquent\Model;

class ExamSeries extends Model
{
    protected $table = 'exam_series';
    protected $guarded = ['id'];

    public function tests() { return $this->belongsToMany(ExamTest::class, 'exam_series_items', 'series_id', 'test_id')->orderBy('exam_series_items.position'); }
    public function examType() { return $this->belongsTo(ExamType::class, 'exam_type_id'); }
    public function unitPrice(): float { return (float) ($this->discounted_price !== null && $this->discounted_price > 0 ? $this->discounted_price : $this->price); }

}
