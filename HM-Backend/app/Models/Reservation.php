<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Reservation extends Model
{
    protected $fillable = [
        'branch_id',
        'primary_guest_id',
        'created_by',
        'reservation_number',
        'booking_source',
        'check_in_date',
        'check_out_date',
        'adults',
        'children',
        'special_requests',
        'status'
    ];

    protected $casts = ['check_in_date' => 'date:Y-m-d', 'check_out_date' => 'date:Y-m-d'];

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }
    public function guest()
    {
        return $this->belongsTo(Guest::class, 'primary_guest_id');
    }
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
    public function rooms()
    {
        return $this->hasMany(ReservationRoom::class);
    }
}
