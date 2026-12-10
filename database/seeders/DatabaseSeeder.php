<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(PlatformSeeder::class);
        User::updateOrCreate(['institute_id' => null, 'login_id' => 'admin@example.com'], [
            'name' => 'Super Admin', 'email' => 'admin@example.com', 'phone' => '01900000000', 'role' => 'superadmin', 'password' => '123456', 'is_active' => true,
        ]);
        $this->call(DemoSchoolSeeder::class);
    }
}
