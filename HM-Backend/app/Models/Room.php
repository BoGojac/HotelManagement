<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Room extends Model
{
    protected $fillable = ['branch_room_type_id', 'room_number', 'floor', 'operational_status'];

    public function branchRoomType()
    {
        return $this->belongsTo(BranchRoomType::class);
    }
    public function housekeepingTasks()
    {
        return $this->hasMany(HousekeepingTask::class);
    }
    public function reservationRooms()
    {
        return $this->hasMany(ReservationRoom::class);
    }

    public function scopeFree(Builder $q): Builder
    {
        return $q->where('operational_status', 'available');
    }
}
