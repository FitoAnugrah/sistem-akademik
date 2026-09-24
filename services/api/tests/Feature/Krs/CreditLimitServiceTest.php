<?php

use App\Models\AcademicPeriod;
use App\Models\Program;
use App\Models\Student;
use App\Services\Academic\CreditLimitService;

beforeEach(function () {
    $this->creditService = new CreditLimitService();
});

test('credit limit service derives max credits from student program', function () {
    $program = Program::factory()->create(['max_credits_per_term' => 20]);
    $student = Student::factory()->create(['program_id' => $program->id]);
    $period = AcademicPeriod::factory()->create();

    $max = $this->creditService->getMaxCredits($student, $period);
    expect($max)->toBe(20);
});

test('credit evaluation passes when total credits is below limit', function () {
    $result = $this->creditService->evaluate(currentCredits: 15, candidateCredits: 3, maxCredits: 24);

    expect($result->isValid)->toBeTrue()
        ->and($result->details['total_credits'])->toBe(18)
        ->and($result->details['remaining_credits'])->toBe(6);
});

test('credit evaluation passes when total credits exactly reaches limit', function () {
    $result = $this->creditService->evaluate(currentCredits: 21, candidateCredits: 3, maxCredits: 24);

    expect($result->isValid)->toBeTrue()
        ->and($result->details['total_credits'])->toBe(24)
        ->and($result->details['remaining_credits'])->toBe(0);
});

test('credit evaluation fails when total credits exceeds limit', function () {
    $result = $this->creditService->evaluate(currentCredits: 22, candidateCredits: 3, maxCredits: 24);

    expect($result->isValid)->toBeFalse()
        ->and($result->code)->toBe('CREDIT_LIMIT_EXCEEDED')
        ->and($result->message)->toContain('25/24 SKS')
        ->and($result->details['total_credits'])->toBe(25);
});
