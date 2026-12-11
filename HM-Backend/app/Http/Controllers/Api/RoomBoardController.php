<?php // RoomBoardController.php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\{Branch, Room};
use App\Services\RoomStatusService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RoomBoardController extends Controller
{
    private const ACTIONS = [ // action => [allowed current statuses, new status, needs reason]
        'out-of-order'      => [['available', 'dirty', 'clean'], 'out_of_order', true],
        'return-to-service' => [['out_of_order'], 'dirty', false],
    ];

    private function scoped(Branch $branch)
    {
        return Room::whereHas('branchRoomType', fn($q) => $q->where('branch_id', $branch->id));
    }

    public function index(Request $r, Branch $branch)
    {
        abort_unless($r->user()->can_in_branch('rooms.view', $branch->id), 403);

        return ['data' => $this->scoped($branch)->with('branchRoomType.roomType:id,name')
            ->orderBy('room_number')->get()->map(fn($room) => [
                'id' => $room->id,
                'room_number' => $room->room_number,
                'status' => $room->operational_status,
                'type' => $room->branchRoomType->roomType->name,
            ])];
    }

    public function transition(Request $r, Branch $branch, int $room, string $action, RoomStatusService $svc)
    {
        abort_unless(isset(self::ACTIONS[$action]), 404);
        abort_unless($r->user()->can_in_branch('rooms.update_status', $branch->id), 403);
        [$from, $to, $needsReason] = self::ACTIONS[$action];

        $d = $r->validate(['reason' => [$needsReason ? 'required' : 'nullable', 'string', 'max:300']]);

        return DB::transaction(function () use ($branch, $room, $from, $to, $d, $r, $svc) {
            $model = $this->scoped($branch)->lockForUpdate()->findOrFail($room);
            if (! in_array($model->operational_status, $from, true)) abort(409, 'The room is not in a state that allows this change.');
            $svc->change($model, $to, $r->user(), $d['reason'] ?? null);
            return ['data' => ['id' => $model->id, 'status' => $model->operational_status]];
        });
    }
}
