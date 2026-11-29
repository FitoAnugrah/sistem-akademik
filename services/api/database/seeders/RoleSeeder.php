<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    /**
     * Seed the core application roles.
     * Roles defined in specification: student, lecturer, admin, finance.
     */
    public function run(): void
    {
        $roles = [
            'student',
            'lecturer',
            'superadmin',
            'finance',
        ];

        foreach ($roles as $roleName) {
            Role::firstOrCreate(['name' => $roleName]);
        }
    }
}
