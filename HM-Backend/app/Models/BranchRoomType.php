<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BranchRoomType extends Model
{
    protected $fillable = [
        'branch_id',
        'room_type_id',
        'base_price',
        'currency',
        'max_adults',
        'max_children',
        'is_public',
        'status'
    ];

    protected $casts = ['base_price' => 'decimal:2', 'is_public' => 'boolean'];

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }
    public function roomType()
    {
        return $this->belongsTo(RoomType::class);
    }
    public function rooms()
    {
        return $this->hasMany(Room::class);
    }
}
