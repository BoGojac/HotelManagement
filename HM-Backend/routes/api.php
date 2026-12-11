<?php

use App\Http\Controllers\Api\{
    AuthController,
    AvailabilityController,
    BranchController,
    CurrencyController,
    HousekeepingController,
    ReservationController,
    RoomBoardController
};
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    // Public
    Route::post('auth/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::get('branches', [BranchController::class, 'index']);
    Route::get('currencies', [CurrencyController::class, 'index']);
    Route::get('branches/{branch}/availability', [AvailabilityController::class, 'index']);
    Route::post('branches/{branch}/reservations', [ReservationController::class, 'store'])->middleware('throttle:20,1');

    // Staff
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('auth/me', [AuthController::class, 'me']);
        Route::post('auth/logout', [AuthController::class, 'logout']);

        Route::post('staff/branches/{branch}/reservations', [ReservationController::class, 'store']);
        Route::get('branches/{branch}/reservations', [ReservationController::class, 'index']);
        Route::get('branches/{branch}/reservations/{reservation}/assignable-rooms', [ReservationController::class, 'assignableRooms']);
        Route::post('branches/{branch}/reservations/{reservation}/{action}', [ReservationController::class, 'transition'])
            ->where('action', 'confirm|cancel|check-in|check-out');

        Route::get('branches/{branch}/rooms', [RoomBoardController::class, 'index']);
        Route::post('branches/{branch}/rooms/{room}/{action}', [RoomBoardController::class, 'transition'])
            ->where('action', 'out-of-order|return-to-service');

        Route::get('branches/{branch}/housekeeping-tasks', [HousekeepingController::class, 'index']);
        Route::post('branches/{branch}/housekeeping-tasks/{task}/{action}', [HousekeepingController::class, 'transition'])
            ->where('action', 'start|complete|inspect-pass|inspect-fail');
    });
});
