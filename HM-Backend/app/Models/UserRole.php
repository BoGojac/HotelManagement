<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserRole extends Model
{
    protected $fillable = ['user_id', 'role', 'permissions', 'branch_id', 'organization_wide'];

    protected $casts = ['permissions' => 'array', 'organization_wide' => 'boolean'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }
}
