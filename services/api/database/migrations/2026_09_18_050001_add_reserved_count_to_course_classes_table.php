<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('course_classes', function (Blueprint $table) {
            $table->smallInteger('reserved_count')->default(0)->after('enrolled_count');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE course_classes DROP CONSTRAINT IF EXISTS chk_course_class_enrolled_within_capacity');
            DB::statement('ALTER TABLE course_classes ADD CONSTRAINT chk_course_class_reserved_non_negative CHECK (reserved_count >= 0)');
            DB::statement('ALTER TABLE course_classes ADD CONSTRAINT chk_course_class_capacity_limit CHECK (enrolled_count + reserved_count <= capacity)');
        } elseif (DB::getDriverName() === 'sqlite') {
            DB::statement("
                CREATE TRIGGER IF NOT EXISTS chk_course_class_capacity_insert BEFORE INSERT ON course_classes
                FOR EACH ROW WHEN (NEW.enrolled_count + NEW.reserved_count) > NEW.capacity OR NEW.enrolled_count < 0 OR NEW.reserved_count < 0 OR NEW.capacity <= 0
                BEGIN
                    SELECT RAISE(ABORT, 'CHECK constraint failed: course_classes capacity limits');
                END;
            ");
            DB::statement("
                CREATE TRIGGER IF NOT EXISTS chk_course_class_capacity_update BEFORE UPDATE ON course_classes
                FOR EACH ROW WHEN (NEW.enrolled_count + NEW.reserved_count) > NEW.capacity OR NEW.enrolled_count < 0 OR NEW.reserved_count < 0 OR NEW.capacity <= 0
                BEGIN
                    SELECT RAISE(ABORT, 'CHECK constraint failed: course_classes capacity limits');
                END;
            ");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE course_classes DROP CONSTRAINT IF EXISTS chk_course_class_capacity_limit');
            DB::statement('ALTER TABLE course_classes DROP CONSTRAINT IF EXISTS chk_course_class_reserved_non_negative');
            DB::statement('ALTER TABLE course_classes ADD CONSTRAINT chk_course_class_enrolled_within_capacity CHECK (enrolled_count <= capacity)');
        } elseif (DB::getDriverName() === 'sqlite') {
            DB::statement('DROP TRIGGER IF EXISTS chk_course_class_capacity_insert');
            DB::statement('DROP TRIGGER IF EXISTS chk_course_class_capacity_update');
        }

        Schema::table('course_classes', function (Blueprint $table) {
            $table->dropColumn('reserved_count');
        });
    }
};
