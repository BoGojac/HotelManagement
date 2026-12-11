<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReservationRoom extends Model
{
    protected $fillable = [
        'reservation_id',
        'branch_room_type_id',
        'room_id',
        'nightly_rate',
        'currency',
        'number_of_nights',
        'total_amount'
    ];

    protected $casts = ['nightly_rate' => 'decimal:2', 'total_amount' => 'decimal:2'];

    public function reservation()
    {
        return $this->belongsTo(Reservation::class);
    }
    public function branchRoomType()
    {
        return $this->belongsTo(BranchRoomType::class);
    }
    public function room()
    {
        return $this->belongsTo(Room::class);
    }
}
