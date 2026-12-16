<?php

namespace App\Models\Exam;

use Illuminate\Database\Eloquent\Model;

class SeriesEntitlement extends Model
{
    protected $table = 'exam_entitlements';
    protected $guarded = ['id'];

    protected $casts = ['valid_until' => 'datetime'];

}
