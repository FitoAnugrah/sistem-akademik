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
        Schema::create('schedules', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('course_class_id')->constrained('course_classes')->cascadeOnDelete();
            $table->foreignUuid('room_id')->constrained('rooms')->restrictOnDelete();
            $table->smallInteger('day_of_week'); // 1 = Monday ... 7 = Sunday
            $table->time('starts_at');
            $table->time('ends_at');
            $table->timestamps();

            $table->index('course_class_id');
            $table->index('room_id');
            $table->index('day_of_week');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE schedules ADD CONSTRAINT chk_schedule_day_valid CHECK (day_of_week >= 1 AND day_of_week <= 7)');
            DB::statement('ALTER TABLE schedules ADD CONSTRAINT chk_schedule_end_after_start CHECK (ends_at > starts_at)');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('schedules');
    }
};
