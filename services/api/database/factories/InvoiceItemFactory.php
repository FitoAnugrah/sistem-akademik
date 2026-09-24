<?php

namespace Database\Factories;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InvoiceItem>
 */
class InvoiceItemFactory extends Factory
{
    protected $model = InvoiceItem::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'invoice_id' => Invoice::factory(),
            'code' => 'UKT',
            'description' => 'Uang Kuliah Tunggal (UKT) Semester Berjalan',
            'quantity' => 1,
            'unit_price' => 5000000.00,
            'total' => 5000000.00,
        ];
    }
}
