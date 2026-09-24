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
        Schema::create('payment_transactions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('invoice_id')->constrained('invoices')->restrictOnDelete();
            $table->string('external_transaction_id', 100)->nullable();
            $table->string('checkout_token', 128)->nullable();
            $table->decimal('amount', 15, 2);
            $table->string('currency', 10)->default('IDR');
            $table->string('status', 30)->default('pending');
            $table->string('payment_method', 100)->nullable();
            $table->text('checkout_url')->nullable();
            $table->json('payload')->nullable();
            $table->dateTime('paid_at')->nullable();
            $table->timestamps();

            $table->index('invoice_id');
            $table->index('external_transaction_id');
            $table->index('checkout_token');
            $table->index('status');
        });

        Schema::create('payment_events', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('event_id', 100)->unique();
            $table->string('external_transaction_id', 100)->nullable();
            $table->string('event_type', 50)->default('payment.settled');
            $table->json('payload');
            $table->string('status', 30)->default('received');
            $table->dateTime('processed_at')->nullable();
            $table->timestamps();

            $table->index('external_transaction_id');
            $table->index('status');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE payment_transactions ADD CONSTRAINT chk_payment_trx_status CHECK (status IN ('pending', 'processing', 'paid', 'failed', 'cancelled'))");
            DB::statement("ALTER TABLE payment_transactions ADD CONSTRAINT chk_payment_trx_amount CHECK (amount > 0)");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payment_events');
        Schema::dropIfExists('payment_transactions');
    }
};
