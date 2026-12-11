<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\{Branch, BranchRoomType, Guest, Reservation, Room};
use App\Services\{AvailabilityService, ReservationWorkflow};
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ReservationController extends Controller
{
    public function store(Request $r, Branch $branch, AvailabilityService $svc)
    {
        $d = $r->validate([
            'branch_room_type_id' => 'required|exists:branch_room_types,id',
            'check_in'  => 'required|date|after_or_equal:today',
            'check_out' => 'required|date|after:check_in',
            'adults'    => 'required|integer|min:1',
            'children'  => 'integer|min:0',
            'guest.first_name' => 'required|string|max:80',
            'guest.last_name'  => 'required|string|max:80',
            'guest.email'      => 'required|email',
            'guest.phone'      => 'nullable|string|max:30',
            'special_requests' => 'nullable|string|max:500',
        ]);

        $staff = $r->user('sanctum');
        if ($staff && ! $staff->can_in_branch('reservations.create', $branch->id)) abort(403);

        $reservation = DB::transaction(function () use ($d, $branch, $svc, $staff) {
            $type = BranchRoomType::where('id', $d['branch_room_type_id'])
                ->where('branch_id', $branch->id)->where('status', 'active')->firstOrFail();
            $type->rooms()->lockForUpdate()->get();

            if ($svc->remaining($type, $d['check_in'], $d['check_out']) < 1) {
                abort(409, 'This room is no longer available for the selected dates.');
            }

            $guest = Guest::firstOrCreate(
                ['email' => $d['guest']['email']],
                $d['guest'] + ['guest_number' => 'G-' . Str::upper(Str::random(8))]
            );

            $res = Reservation::create([
                'branch_id' => $branch->id,
                'primary_guest_id' => $guest->id,
                'created_by' => $staff?->id,
                'booking_source' => $staff ? 'walk_in' : 'online',
                'check_in_date' => $d['check_in'],
                'check_out_date' => $d['check_out'],
                'adults' => $d['adults'],
                'children' => $d['children'] ?? 0,
                'special_requests' => $d['special_requests'] ?? null,
                'status' => 'pending',
            ]);
            $res->update(['reservation_number' => sprintf('RS-%s-%05d', now()->year, $res->id)]);

            $nights = Carbon::parse($d['check_in'])->diffInDays($d['check_out']);
            $res->rooms()->create([
                'branch_room_type_id' => $type->id,
                'nightly_rate' => $type->base_price,
                'currency' => $type->currency,
                'number_of_nights' => $nights,
                'total_amount' => $type->base_price * $nights,
            ]);
            return $res->load('rooms', 'guest');
        });

        return response()->json(['data' => $reservation], 201);
    }

    public function index(Request $r, Branch $branch)
    {
        abort_unless($r->user()->can_in_branch('reservations.view', $branch->id), 403);

        return Reservation::with('guest', 'rooms')->where('branch_id', $branch->id)
            ->when($r->status, fn($q, $s) => $q->where('status', $s))
            ->latest()->paginate(20);
    }

    public function transition(Request $r, Branch $branch, Reservation $reservation, string $action, ReservationWorkflow $wf)
    {
        abort_unless($reservation->branch_id === $branch->id, 404);
        abort_unless(isset(ReservationWorkflow::MAP[$action]), 404);
        $cfg = ReservationWorkflow::MAP[$action];
        abort_unless($r->user()->can_in_branch($cfg['perm'], $branch->id), 403);

        $input = $r->validate([
            'reason'  => [($cfg['reason'] ?? false) ? 'required' : 'nullable', 'string', 'max:300'],
            'room_id' => [$action === 'check-in' ? 'required' : 'prohibited', 'integer'],
        ]);
        return ['data' => $wf->apply($reservation, $action, $r->user(), $input)];
    }

    public function assignableRooms(Request $r, Branch $branch, Reservation $reservation)
    {
        abort_unless($reservation->branch_id === $branch->id, 404);
        abort_unless($r->user()->can_in_branch('reservations.checkin', $branch->id), 403);

        return ['data' => Room::free()
            ->whereIn('branch_room_type_id', $reservation->rooms()->pluck('branch_room_type_id'))
            ->orderBy('room_number')->get(['id', 'room_number'])];
    }
}
