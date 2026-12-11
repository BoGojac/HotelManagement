<?php 
namespace App\Services;

use App\Models\{Room, User};
use Illuminate\Support\Facades\DB;

class RoomStatusService
{
    public function change(Room $room, string $to, User $by, ?string $reason = null): void
    {
        $from = $room->operational_status;
        if ($from === $to) return;

        $room->update(['operational_status' => $to]);
        DB::table('room_status_histories')->insert([
            'room_id' => $room->id,
            'old_status' => $from,
            'new_status' => $to,
            'changed_by' => $by->id,
            'reason' => $reason,
            'changed_at' => now(),
        ]);
    }
}
