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
        Schema::create('krs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('student_id')->constrained('students')->restrictOnDelete();
            $table->foreignUuid('academic_period_id')->constrained('academic_periods')->restrictOnDelete();
            $table->string('status', 20)->default('draft');
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->foreignUuid('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('rejection_reason')->nullable();
            $table->timestamps();

            $table->unique(['student_id', 'academic_period_id']);
            $table->index('status');
            $table->index('approved_by');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE krs ADD CONSTRAINT chk_krs_status CHECK (status IN ('draft', 'submitted', 'approved', 'rejected'))");
        } elseif (DB::getDriverName() === 'sqlite') {
            DB::statement("
                CREATE TRIGGER IF NOT EXISTS chk_krs_status_insert BEFORE INSERT ON krs
                FOR EACH ROW WHEN NEW.status NOT IN ('draft', 'submitted', 'approved', 'rejected')
                BEGIN
                    SELECT RAISE(ABORT, 'CHECK constraint failed: krs status');
                END;
            ");
            DB::statement("
                CREATE TRIGGER IF NOT EXISTS chk_krs_status_update BEFORE UPDATE ON krs
                FOR EACH ROW WHEN NEW.status NOT IN ('draft', 'submitted', 'approved', 'rejected')
                BEGIN
                    SELECT RAISE(ABORT, 'CHECK constraint failed: krs status');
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
            DB::statement('DROP TRIGGER IF EXISTS chk_krs_status_insert');
            DB::statement('DROP TRIGGER IF EXISTS chk_krs_status_update');
        }

        Schema::dropIfExists('krs');
    }
};
