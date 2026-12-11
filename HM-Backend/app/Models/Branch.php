<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Branch extends Model
{
    protected $fillable = ['branch_code', 'name', 'city', 'timezone', 'currency', 'status'];

    public function currencyInfo()
    {
        return $this->belongsTo(Currency::class, 'currency', 'code');
    }
    public function branchRoomTypes()
    {
        return $this->hasMany(BranchRoomType::class);
    }
    public function rooms()
    {
        return $this->hasManyThrough(Room::class, BranchRoomType::class);
    }
    public function reservations()
    {
        return $this->hasMany(Reservation::class);
    }
    public function housekeepingTasks()
    {
        return $this->hasMany(HousekeepingTask::class);
    }
    public function userRoles()
    {
        return $this->hasMany(UserRole::class);
    }
}
