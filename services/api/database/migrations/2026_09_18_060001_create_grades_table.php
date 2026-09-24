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
        Schema::create('grades', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('student_id')->constrained('students')->restrictOnDelete();
            $table->foreignUuid('course_class_id')->constrained('course_classes')->restrictOnDelete();
            $table->decimal('numeric_value', 5, 2)->nullable();
            $table->string('letter_value', 5)->nullable();
            $table->decimal('grade_point', 3, 2)->nullable();
            $table->string('status', 20)->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->foreignUuid('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['student_id', 'course_class_id'], 'uq_grades_student_course_class');
            $table->index('student_id', 'idx_grades_student_id');
            $table->index('course_class_id', 'idx_grades_course_class_id');
            $table->index('status', 'idx_grades_status');
            $table->index(['student_id', 'status'], 'idx_grades_student_status');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE grades ADD CONSTRAINT chk_grades_numeric_range CHECK (numeric_value IS NULL OR (numeric_value >= 0.00 AND numeric_value <= 100.00))");
            DB::statement("ALTER TABLE grades ADD CONSTRAINT chk_grades_grade_point_range CHECK (grade_point IS NULL OR (grade_point >= 0.00 AND grade_point <= 4.00))");
            DB::statement("ALTER TABLE grades ADD CONSTRAINT chk_grades_status CHECK (status IN ('draft', 'published'))");
        } elseif (DB::getDriverName() === 'sqlite') {
            DB::statement("
                CREATE TRIGGER IF NOT EXISTS chk_grades_invariants_insert BEFORE INSERT ON grades
                FOR EACH ROW WHEN
                    (NEW.numeric_value IS NOT NULL AND (NEW.numeric_value < 0.00 OR NEW.numeric_value > 100.00))
                    OR (NEW.grade_point IS NOT NULL AND (NEW.grade_point < 0.00 OR NEW.grade_point > 4.00))
                    OR (NEW.status NOT IN ('draft', 'published'))
                BEGIN
                    SELECT RAISE(ABORT, 'CHECK constraint failed: grades numeric range, grade point range, or status');
                END;
            ");
            DB::statement("
                CREATE TRIGGER IF NOT EXISTS chk_grades_invariants_update BEFORE UPDATE ON grades
                FOR EACH ROW WHEN
                    (NEW.numeric_value IS NOT NULL AND (NEW.numeric_value < 0.00 OR NEW.numeric_value > 100.00))
                    OR (NEW.grade_point IS NOT NULL AND (NEW.grade_point < 0.00 OR NEW.grade_point > 4.00))
                    OR (NEW.status NOT IN ('draft', 'published'))
                BEGIN
                    SELECT RAISE(ABORT, 'CHECK constraint failed: grades numeric range, grade point range, or status');
                END;
            ");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            DB::statement('DROP TRIGGER IF EXISTS chk_grades_invariants_insert');
            DB::statement('DROP TRIGGER IF EXISTS chk_grades_invariants_update');
        }

        Schema::dropIfExists('grades');
    }
};
