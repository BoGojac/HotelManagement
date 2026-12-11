<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HouseKeepingTask extends Model
{
    protected $fillable = [
        'branch_id',
        'room_id',
        'assigned_to',
        'task_type',
        'priority',
        'status',
        'due_at',
        'completed_at'
    ];

    protected $casts = ['due_at' => 'datetime', 'completed_at' => 'datetime'];

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }
    public function room()
    {
        return $this->belongsTo(Room::class);
    }
    public function assignee()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }
}
