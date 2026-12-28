<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class IdentityReviewAdminSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('The identity-review demo admin is only available in local/testing environments.');
        }
        $admin = User::firstOrCreate(['email' => 'f11.admin@example.test'], [
            'name' => 'Roost Verification Admin', 'role' => 'admin', 'password' => 'RoostDemo123!',
        ]);
        if ($admin->role !== 'admin') {
            throw new RuntimeException('The demo admin email belongs to another role. No permissions were changed.');
        }
    }
}
