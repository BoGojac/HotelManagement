<?php
namespace App\Services;

use App\Models\{HousekeepingTask, User};
use Illuminate\Support\Facades\DB;

class HousekeepingWorkflow
{
    public const MAP = [
        'start'        => ['from' => 'pending',     'to' => 'in_progress', 'perm' => 'housekeeping.work'],
        'complete'     => ['from' => 'in_progress', 'to' => 'completed',   'perm' => 'housekeeping.work',    'room' => 'clean'],
        'inspect-pass' => ['from' => 'completed',   'to' => 'inspected',   'perm' => 'housekeeping.inspect', 'room' => 'available'],
        'inspect-fail' => ['from' => 'completed',   'to' => 'pending',     'perm' => 'housekeeping.inspect', 'room' => 'dirty', 'reason' => true],
    ];

    public function __construct(private RoomStatusService $rooms) {}

    public function apply(HousekeepingTask $task, string $action, User $user, ?string $reason): HousekeepingTask
    {
        $cfg = self::MAP[$action];

        return DB::transaction(function () use ($task, $action, $cfg, $user, $reason) {
            $t = HousekeepingTask::whereKey($task->id)->lockForUpdate()->firstOrFail();
            if ($t->status !== $cfg['from']) abort(409, "This task is {$t->status} and cannot be changed this way.");

            $t->update([
                'status'       => $cfg['to'],
                'assigned_to'  => $action === 'start' ? $user->id : $t->assigned_to,
                'completed_at' => $action === 'complete' ? now() : $t->completed_at,
            ]);
            if (isset($cfg['room'])) $this->rooms->change($t->room, $cfg['room'], $user, $reason);

            return $t->load('room', 'assignee:id,name');
        });
    }
}
