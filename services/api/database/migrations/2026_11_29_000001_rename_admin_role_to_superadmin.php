<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('roles')) {
            return;
        }

        $adminRole = DB::table('roles')->where('name', 'admin')->first();
        $superadminRole = DB::table('roles')->where('name', 'superadmin')->first();

        if ($adminRole && !$superadminRole) {
            DB::table('roles')->where('id', $adminRole->id)->update(['name' => 'superadmin']);
        } elseif ($adminRole && $superadminRole) {
            if (Schema::hasTable('user_roles')) {
                $userIds = DB::table('user_roles')->where('role_id', $adminRole->id)->pluck('user_id');
                foreach ($userIds as $userId) {
                    $exists = DB::table('user_roles')
                        ->where('user_id', $userId)
                        ->where('role_id', $superadminRole->id)
                        ->exists();
                    if (!$exists) {
                        DB::table('user_roles')->insert([
                            'user_id' => $userId,
                            'role_id' => $superadminRole->id,
                        ]);
                    }
                }
                DB::table('user_roles')->where('role_id', $adminRole->id)->delete();
            }
            DB::table('roles')->where('id', $adminRole->id)->delete();
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('roles')) {
            return;
        }

        $superadminRole = DB::table('roles')->where('name', 'superadmin')->first();
        if ($superadminRole && !DB::table('roles')->where('name', 'admin')->exists()) {
            DB::table('roles')->where('id', $superadminRole->id)->update(['name' => 'admin']);
        }
    }
};
