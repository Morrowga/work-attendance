<?php

namespace App\Models\System;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class OverTimeRequest extends Model
{
    use SoftDeletes;

    protected $table = "over_time_requests";

    protected $fillable = [
        'user_id',
        'from',
        'to',
        'status'
    ];

    public function user()
    {
        return $this->belongsTo(\App\Models\User::class);
    }

}
