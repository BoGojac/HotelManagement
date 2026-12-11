<?php
namespace App\Services;

use App\Models\{HousekeepingTask, Reservation, Room, User};
use Illuminate\Support\Facades\DB;

class ReservationWorkflow
{
    public const MAP = [
        'confirm'   => ['from' => ['pending'],              'to' => 'confirmed',   'perm' => 'reservations.confirm'],
        'cancel'    => ['from' => ['pending', 'confirmed'], 'to' => 'cancelled',   'perm' => 'reservations.cancel', 'reason' => true],
        'check-in'  => ['from' => ['confirmed'],            'to' => 'checked_in',  'perm' => 'reservations.checkin'],
        'check-out' => ['from' => ['checked_in'],           'to' => 'checked_out', 'perm' => 'reservations.checkout'],
    ];

    public function __construct(private RoomStatusService $rooms) {}

    public function apply(Reservation $reservation, string $action, User $user, array $input): Reservation
    {
        $cfg = self::MAP[$action];

        return DB::transaction(function () use ($reservation, $action, $cfg, $user, $input) {
            $res = Reservation::whereKey($reservation->id)->lockForUpdate()->firstOrFail();

            if (! in_array($res->status, $cfg['from'], true)) {
                abort(409, "A {$res->status} reservation cannot be changed with this action.");
            }

            if ($action === 'check-in') {
                $line = $res->rooms()->firstOrFail();
                $room = Room::free()->where('branch_room_type_id', $line->branch_room_type_id)
                    ->lockForUpdate()
                    ->findOr($input['room_id'], fn() => abort(409, 'That room is not available.'));
                $line->update(['room_id' => $room->id]);
                $this->rooms->change($room, 'occupied', $user, 'Guest checked in');
            }

            if ($action === 'check-out') {
                $ids = $res->rooms()->whereNotNull('room_id')->pluck('room_id');
                foreach (Room::whereIn('id', $ids)->get() as $room) {
                    $this->rooms->change($room, 'dirty', $user, 'Guest checked out');
                    HousekeepingTask::create(['branch_id' => $res->branch_id, 'room_id' => $room->id, 'due_at' => now()->addHours(2)]);
                }
            }

            $old = $res->status;
            $res->update(['status' => $cfg['to']]);
            DB::table('reservation_status_history')->insert([
                'reservation_id' => $res->id,
                'old_status' => $old,
                'new_status' => $cfg['to'],
                'changed_by' => $user->id,
                'reason' => $input['reason'] ?? null,
                'changed_at' => now(),
            ]);

            return $res->load('rooms', 'guest');
        });
    }
}
