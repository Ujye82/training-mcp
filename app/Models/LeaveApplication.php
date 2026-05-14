<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LeaveApplication extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'approved_by_user_id' => 'integer',
            'start_date' => 'date',
            'end_date' => 'date',
            'days' => 'integer',
            'approved_at' => 'datetime',
        ];
    }
}
