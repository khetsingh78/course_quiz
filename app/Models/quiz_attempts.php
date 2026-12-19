<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class quiz_attempts extends Model
{
    protected $guarded = [];

    protected $casts = [
        'started_at' => 'datetime',
        'submitted_at' => 'datetime',
    ];

    public function quiz()
    {
        return $this->belongsTo(Quizze::class, 'quiz_id', 'id');
    }

    public function answers()
    {
        return $this->hasMany(user_answers::class, 'quiz_attempt_id', 'id');
    }
}
