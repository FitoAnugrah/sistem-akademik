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

        $legacyNames = ['admin', 'academic_admin', 'super_admin'];
        $superadminRole = DB::table('roles')->where('name', 'superadmin')->first();

        if (!$superadminRole) {
            $firstLegacy = DB::table('roles')->whereIn('name', $legacyNames)->first();
            if ($firstLegacy) {
                DB::table('roles')->where('id', $firstLegacy->id)->update(['name' => 'superadmin']);
                $superadminRole = DB::table('roles')->where('id', $firstLegacy->id)->first();
            } else {
                $id = DB::table('roles')->insertGetId(['name' => 'superadmin']);
                $superadminRole = DB::table('roles')->where('id', $id)->first();
            }
        }

        $remainingLegacy = DB::table('roles')
            ->whereIn('name', $legacyNames)
            ->where('id', '!=', $superadminRole->id)
            ->get();

        foreach ($remainingLegacy as $legacyRole) {
            if (Schema::hasTable('user_roles')) {
                $userIds = DB::table('user_roles')->where('role_id', $legacyRole->id)->pluck('user_id');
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
                DB::table('user_roles')->where('role_id', $legacyRole->id)->delete();
            }
            DB::table('roles')->where('id', $legacyRole->id)->delete();
        }
    }

    public function down(): void
    {
        // Consolidation migration is non-reversible
    }
};
