<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    /**
     * Seed the core application roles.
     * Roles defined in specification: student, lecturer, academic_admin, finance, super_admin.
     */
    public function run(): void
    {
        $roles = [
            'student',
            'lecturer',
            'academic_admin',
            'finance',
            'super_admin',
        ];

        foreach ($roles as $roleName) {
            Role::firstOrCreate(['name' => $roleName]);
        }
    }
}
