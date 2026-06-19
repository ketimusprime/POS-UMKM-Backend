<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RolePermissionSeeder::class);

        $owner = User::create([
            'name' => 'Owner',
            'email' => 'owner@posumkm.com',
            'password' => bcrypt('password'),
        ]);
        $owner->assignRole('owner');

        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@posumkm.com',
            'password' => bcrypt('password'),
        ]);
        $admin->assignRole('admin');

        $cashier = User::create([
            'name' => 'Kasir',
            'email' => 'kasir@posumkm.com',
            'password' => bcrypt('password'),
        ]);
        $cashier->assignRole('cashier');
    }
}
