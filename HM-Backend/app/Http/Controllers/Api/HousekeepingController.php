<?php 
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\{Branch, HousekeepingTask};
use App\Services\HousekeepingWorkflow;
use Illuminate\Http\Request;

class HousekeepingController extends Controller
{
    public function index(Request $r, Branch $branch)
    {
        abort_unless($r->user()->can_in_branch('housekeeping.view', $branch->id), 403);

        return ['data' => HousekeepingTask::with('room:id,room_number', 'assignee:id,name')
            ->where('branch_id', $branch->id)
            ->when($r->status, fn($q, $s) => $q->where('status', $s))
            ->orderBy('due_at')->limit(200)->get()];
    }

    public function transition(Request $r, Branch $branch, HousekeepingTask $task, string $action, HousekeepingWorkflow $wf)
    {
        abort_unless($task->branch_id === $branch->id, 404);
        abort_unless(isset(HousekeepingWorkflow::MAP[$action]), 404);
        $cfg = HousekeepingWorkflow::MAP[$action];
        abort_unless($r->user()->can_in_branch($cfg['perm'], $branch->id), 403);

        $d = $r->validate(['reason' => [($cfg['reason'] ?? false) ? 'required' : 'nullable', 'string', 'max:300']]);
        return ['data' => $wf->apply($task, $action, $r->user(), $d['reason'] ?? null)];
    }
}
