<?php 
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\{Branch, User};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login(Request $r)
    {
        $d = $r->validate(['email' => 'required|email', 'password' => 'required']);
        $user = User::where('email', $d['email'])->first();

        if (! $user || ! Hash::check($d['password'], $user->password)) {
            return response()->json(['message' => 'Email or password is incorrect.'], 422);
        }
        return ['data' => ['token' => $user->createToken('staff')->plainTextToken]];
    }

    public function logout(Request $r)
    {
        $r->user()->currentAccessToken()->delete();
        return response()->noContent();
    }

    public function me(Request $r)
    {
        $u = $r->user()->load('roles');
        $all = $u->roles->contains('organization_wide', true);
        $branches = Branch::where('status', 'active')
            ->when(! $all, fn($q) => $q->whereIn('id', $u->roles->pluck('branch_id')->filter()))
            ->get(['id', 'name']);

        return ['data' => [
            'user'     => $u->only('id', 'name', 'email'),
            'roles'    => $u->roles->map->only('permissions', 'branch_id', 'organization_wide'),
            'branches' => $branches,
        ]];
    }
}
