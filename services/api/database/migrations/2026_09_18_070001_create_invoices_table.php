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
        Schema::create('invoices', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('student_id')->constrained('students')->restrictOnDelete();
            $table->string('invoice_number', 50)->unique();
            $table->foreignUuid('academic_period_id')->nullable()->constrained('academic_periods')->restrictOnDelete();
            $table->dateTime('issued_at');
            $table->dateTime('due_at');
            $table->string('status', 20)->default('draft');
            $table->decimal('subtotal', 15, 2)->default(0.00);
            $table->decimal('discount', 15, 2)->default(0.00);
            $table->decimal('total', 15, 2)->default(0.00);
            $table->decimal('paid_total', 15, 2)->default(0.00);
            $table->string('currency', 10)->default('IDR');
            $table->text('notes')->nullable();
            $table->dateTime('paid_at')->nullable();
            $table->dateTime('cancelled_at')->nullable();
            $table->text('cancellation_reason')->nullable();
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('student_id');
            $table->index('academic_period_id');
            $table->index('status');
            $table->index('due_at');
            $table->index('created_by');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE invoices ADD CONSTRAINT chk_invoice_status CHECK (status IN ('draft', 'issued', 'partially_paid', 'paid', 'overdue', 'cancelled'))");
            DB::statement("ALTER TABLE invoices ADD CONSTRAINT chk_invoice_amounts CHECK (subtotal >= 0 AND discount >= 0 AND total >= 0 AND paid_total >= 0)");
        } elseif (DB::getDriverName() === 'sqlite') {
            DB::statement("
                CREATE TRIGGER IF NOT EXISTS chk_invoice_status_insert BEFORE INSERT ON invoices
                FOR EACH ROW WHEN NEW.status NOT IN ('draft', 'issued', 'partially_paid', 'paid', 'overdue', 'cancelled')
                BEGIN
                    SELECT RAISE(ABORT, 'CHECK constraint failed: invoice status');
                END;
            ");
            DB::statement("
                CREATE TRIGGER IF NOT EXISTS chk_invoice_status_update BEFORE UPDATE ON invoices
                FOR EACH ROW WHEN NEW.status NOT IN ('draft', 'issued', 'partially_paid', 'paid', 'overdue', 'cancelled')
                BEGIN
                    SELECT RAISE(ABORT, 'CHECK constraint failed: invoice status');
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
            DB::statement('DROP TRIGGER IF EXISTS chk_invoice_status_insert');
            DB::statement('DROP TRIGGER IF EXISTS chk_invoice_status_update');
        }

        Schema::dropIfExists('invoices');
    }
};
