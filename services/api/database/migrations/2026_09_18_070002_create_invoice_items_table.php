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
        Schema::create('invoice_items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('invoice_id')->constrained('invoices')->cascadeOnDelete();
            $table->string('code', 50);
            $table->string('description', 255);
            $table->integer('quantity')->default(1);
            $table->decimal('unit_price', 15, 2)->default(0.00);
            $table->decimal('total', 15, 2)->default(0.00);
            $table->timestamps();

            $table->index('invoice_id');
            $table->index('code');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE invoice_items ADD CONSTRAINT chk_invoice_item_quantity CHECK (quantity > 0)");
            DB::statement("ALTER TABLE invoice_items ADD CONSTRAINT chk_invoice_item_amounts CHECK (unit_price >= 0 AND total >= 0)");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('invoice_items');
    }
};
