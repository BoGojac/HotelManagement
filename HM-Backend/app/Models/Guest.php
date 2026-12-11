<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Guest extends Model
{
    protected $fillable = [
        'guest_number',
        'first_name',
        'last_name',
        'email',
        'phone'];

    public function reservations()
    {
        return $this->hasMany(Reservation::class, 'primary_guest_id');
    }
}
