<?php 
namespace App\Services;

use App\Models\BranchRoomType;
use Illuminate\Support\Facades\DB;

class AvailabilityService
{
    public function remaining(BranchRoomType $type, string $in, string $out): int
    {
        $total = $type->rooms()->where('operational_status', '!=', 'out_of_order')->count();

        $booked = DB::table('reservation_rooms as rr')
            ->join('reservations as r', 'r.id', '=', 'rr.reservation_id')
            ->where('rr.branch_room_type_id', $type->id)
            ->whereIn('r.status', ['pending', 'confirmed', 'checked_in'])
            ->where('r.check_in_date', '<', $out)
            ->where('r.check_out_date', '>', $in)
            ->count();

        return max(0, $total - $booked);
    }
}
