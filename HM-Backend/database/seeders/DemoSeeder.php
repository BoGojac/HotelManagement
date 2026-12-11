<?php

namespace Database\Seeders;

use App\Models\{Branch, BranchRoomType, Currency, Room, RoomType, User, UserRole};
use Illuminate\Database\Seeder;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([['ETB', 'Ethiopian Birr', 'Br', 2], ['USD', 'US Dollar', '$', 2], ['EUR', 'Euro', '€', 2]] as [$c, $n, $s, $d]) {
            Currency::create(['code' => $c, 'name' => $n, 'symbol' => $s, 'decimals' => $d]);
        }

        $deluxe = RoomType::create(['name' => 'Deluxe Room']);
        $suite  = RoomType::create(['name' => 'Suite']);

        $addis = null;
        foreach (
            [
                ['ADD', 'Addis Ababa Branch', 'Addis Ababa', 'ETB'],
                ['HWS', 'Hawassa Branch', 'Hawassa', 'USD'],
            ] as [$code, $name, $city, $cur]
        ) {
            $branch = Branch::create(['branch_code' => $code, 'name' => $name, 'city' => $city, 'currency' => $cur]);
            $addis ??= $branch;

            foreach ([[$deluxe, 3500, '10'], [$suite, 6200, '20']] as [$type, $price, $floor]) {
                $brt = BranchRoomType::create([
                    'branch_id' => $branch->id,
                    'room_type_id' => $type->id,
                    'base_price' => $price,
                    'currency' => $cur,
                    'max_adults' => 3,
                ]);
                foreach (range(1, 5) as $n) {
                    Room::create(['branch_room_type_id' => $brt->id, 'room_number' => $floor . $n]);
                }
            }
        }

        $this->staff('Group GM',    'gm@myhotel.com',          'group_gm',             null,        true);
        $this->staff('Reception',   'reception@myhotel.com',   'reception',            $addis->id, false);
        $this->staff('Housekeeper', 'housekeeper@myhotel.com', 'housekeeper',          $addis->id, false);
        $this->staff('HK Manager',  'hkmanager@myhotel.com',   'housekeeping_manager', $addis->id, false);
    }

    private function staff(string $name, string $email, string $role, ?int $branchId, bool $org): void
    {
        $u = User::create(['name' => $name, 'email' => $email, 'password' => 'password123']); // hashed by the model cast
        UserRole::create([
            'user_id' => $u->id,
            'role' => $role,
            'permissions' => config("permissions.$role"),
            'branch_id' => $branchId,
            'organization_wide' => $org,
        ]);
    }
}

