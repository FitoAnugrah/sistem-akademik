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
        Schema::create('students', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('program_id')->constrained('programs')->restrictOnDelete();
            $table->string('nim', 30)->unique();
            $table->string('full_name');
            $table->string('nik', 30)->nullable();
            $table->string('gender', 10)->default('L'); // 'L' / 'P'
            $table->date('birth_date')->nullable();
            $table->string('phone', 30)->nullable();
            $table->text('address')->nullable();
            $table->string('photo_path', 255)->nullable();
            $table->smallInteger('entry_year');
            $table->smallInteger('current_semester')->default(1);
            $table->string('academic_status', 20)->default('active'); // active, leave, graduated, dismissed, inactive
            $table->timestamps();

            $table->index('program_id');
            $table->index('academic_status');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE students ADD CONSTRAINT chk_student_academic_status CHECK (academic_status IN ('active', 'leave', 'graduated', 'dismissed', 'inactive'))");
            DB::statement("ALTER TABLE students ADD CONSTRAINT chk_student_semester_positive CHECK (current_semester > 0)");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('students');
    }
};
