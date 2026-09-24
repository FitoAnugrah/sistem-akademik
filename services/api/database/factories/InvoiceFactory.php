<?php

namespace Database\Factories;

use App\Models\AcademicPeriod;
use App\Models\Invoice;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Invoice>
 */
class InvoiceFactory extends Factory
{
    protected $model = Invoice::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $year = now()->format('Y');
        $month = now()->format('m');
        $randomSeq = str_pad((string) fake()->unique()->numberBetween(1, 99999), 5, '0', STR_PAD_LEFT);
        $invoiceNumber = "INV/{$year}{$month}/{$randomSeq}";

        return [
            'student_id' => Student::factory(),
            'invoice_number' => $invoiceNumber,
            'academic_period_id' => AcademicPeriod::factory(),
            'issued_at' => now(),
            'due_at' => now()->addDays(30),
            'status' => Invoice::STATUS_ISSUED,
            'subtotal' => 5000000.00,
            'discount' => 0.00,
            'total' => 5000000.00,
            'paid_total' => 0.00,
            'currency' => 'IDR',
            'notes' => 'Tagihan Biaya Operasional Pendidikan (BOP/UKT)',
            'paid_at' => null,
            'cancelled_at' => null,
            'cancellation_reason' => null,
            'created_by' => null,
        ];
    }

    public function draft(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => Invoice::STATUS_DRAFT,
            'paid_total' => 0.00,
            'paid_at' => null,
        ]);
    }

    public function issued(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => Invoice::STATUS_ISSUED,
            'paid_total' => 0.00,
            'paid_at' => null,
        ]);
    }

    public function paid(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => Invoice::STATUS_PAID,
            'paid_total' => $attributes['total'] ?? 5000000.00,
            'paid_at' => now(),
        ]);
    }

    public function partiallyPaid(float $amount = 2500000.00): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => Invoice::STATUS_PARTIALLY_PAID,
            'paid_total' => $amount,
            'paid_at' => now(),
        ]);
    }

    public function overdue(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => Invoice::STATUS_OVERDUE,
            'issued_at' => now()->subDays(45),
            'due_at' => now()->subDays(15),
            'paid_total' => 0.00,
            'paid_at' => null,
        ]);
    }

    public function cancelled(string $reason = 'Dibatalkan oleh administrasi keuangan'): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => Invoice::STATUS_CANCELLED,
            'cancelled_at' => now(),
            'cancellation_reason' => $reason,
        ]);
    }
}
