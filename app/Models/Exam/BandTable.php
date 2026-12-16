<?php

namespace App\Models\Exam;

use Illuminate\Database\Eloquent\Model;

class BandTable extends Model
{
    protected $table = 'exam_band_tables';
    protected $guarded = ['id'];

    protected $casts = ['rows' => 'array'];

}
