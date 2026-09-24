<?php

namespace Database\Factories;

use App\Models\AcademicPeriod;
use App\Models\Krs;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Krs>
 */
class KrsFactory extends Factory
{
    protected $model = Krs::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'student_id' => Student::factory(),
            'academic_period_id' => AcademicPeriod::factory(),
            'status' => Krs::STATUS_DRAFT,
            'submitted_at' => null,
            'approved_at' => null,
            'approved_by' => null,
            'rejection_reason' => null,
        ];
    }

    /**
     * Set the KRS status to submitted.
     */
    public function submitted(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => Krs::STATUS_SUBMITTED,
            'submitted_at' => now(),
        ]);
    }

    /**
     * Set the KRS status to approved.
     */
    public function approved(?User $approver = null): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => Krs::STATUS_APPROVED,
            'submitted_at' => now()->subDay(),
            'approved_at' => now(),
            'approved_by' => $approver?->id ?? User::factory(),
        ]);
    }

    /**
     * Set the KRS status to rejected.
     */
    public function rejected(?string $reason = null): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => Krs::STATUS_REJECTED,
            'submitted_at' => now()->subDay(),
            'rejection_reason' => $reason ?? 'SKS melebihi batas yang diizinkan untuk semester ini.',
        ]);
    }
}
