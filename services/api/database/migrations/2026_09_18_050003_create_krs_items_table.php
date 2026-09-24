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
        Schema::create('krs_items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('krs_id')->constrained('krs')->cascadeOnDelete();
            $table->foreignUuid('course_class_id')->constrained('course_classes')->restrictOnDelete();
            $table->smallInteger('credits_snapshot');
            $table->timestamps();

            $table->unique(['krs_id', 'course_class_id']);
            $table->index('course_class_id');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE krs_items ADD CONSTRAINT chk_krs_items_credits_range CHECK (credits_snapshot >= 1 AND credits_snapshot <= 6)');
        } elseif (DB::getDriverName() === 'sqlite') {
            DB::statement("
                CREATE TRIGGER IF NOT EXISTS chk_krs_items_credits_insert BEFORE INSERT ON krs_items
                FOR EACH ROW WHEN NEW.credits_snapshot < 1 OR NEW.credits_snapshot > 6
                BEGIN
                    SELECT RAISE(ABORT, 'CHECK constraint failed: krs_items credits_snapshot range');
                END;
            ");
            DB::statement("
                CREATE TRIGGER IF NOT EXISTS chk_krs_items_credits_update BEFORE UPDATE ON krs_items
                FOR EACH ROW WHEN NEW.credits_snapshot < 1 OR NEW.credits_snapshot > 6
                BEGIN
                    SELECT RAISE(ABORT, 'CHECK constraint failed: krs_items credits_snapshot range');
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
            DB::statement('DROP TRIGGER IF EXISTS chk_krs_items_credits_insert');
            DB::statement('DROP TRIGGER IF EXISTS chk_krs_items_credits_update');
        }

        Schema::dropIfExists('krs_items');
    }
};
