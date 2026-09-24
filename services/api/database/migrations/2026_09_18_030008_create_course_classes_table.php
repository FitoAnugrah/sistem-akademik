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
        Schema::create('course_classes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('course_id')->constrained('courses')->restrictOnDelete();
            $table->foreignUuid('academic_period_id')->constrained('academic_periods')->restrictOnDelete();
            $table->foreignUuid('lecturer_id')->constrained('lecturers')->restrictOnDelete();
            $table->string('class_code', 20); // e.g. 'A', 'B', 'IF-A'
            $table->smallInteger('capacity');
            $table->smallInteger('enrolled_count')->default(0);
            $table->string('status', 20)->default('open'); // open, closed, cancelled
            $table->timestamps();

            // Unique composite: class_code must be unique per course and academic period
            $table->unique(['course_id', 'academic_period_id', 'class_code']);

            $table->index('academic_period_id');
            $table->index('lecturer_id');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE course_classes ADD CONSTRAINT chk_course_class_capacity_positive CHECK (capacity > 0)');
            DB::statement('ALTER TABLE course_classes ADD CONSTRAINT chk_course_class_enrolled_non_negative CHECK (enrolled_count >= 0)');
            DB::statement('ALTER TABLE course_classes ADD CONSTRAINT chk_course_class_enrolled_within_capacity CHECK (enrolled_count <= capacity)');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('course_classes');
    }
};
