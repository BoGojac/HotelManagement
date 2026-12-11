<?php 
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\{Branch, BranchRoomType};
use App\Services\AvailabilityService;
use Illuminate\Http\Request;

class AvailabilityController extends Controller
{
    public function index(Request $r, Branch $branch, AvailabilityService $svc)
    {
        $q = $r->validate([
            'check_in'  => 'required|date|after_or_equal:today',
            'check_out' => 'required|date|after:check_in',
            'adults'    => 'sometimes|integer|min:1',
        ]);

        $types = BranchRoomType::where('branch_id', $branch->id)
            ->where('status', 'active')->where('is_public', true)->with('roomType')->get();

        return ['data' => $types->map(fn($t) => [
            'id' => $t->id,
            'name' => $t->roomType->name,
            'price' => $t->base_price,
            'currency' => $t->currency,
            'remaining' => $svc->remaining($t, $q['check_in'], $q['check_out']),
        ])];
    }
}
