<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Currency;
class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;


    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

                foreach ([['ETB', 'Ethiopian Birr', 'Br', 2], ['USD', 'US Dollar', '$', 2], ['EUR', 'Euro', '€', 2]] as [$c, $n, $s, $d]) {
            Currency::create(['code' => $c, 'name' => $n, 'symbol' => $s, 'decimals' => $d]);
        }
    }
}
