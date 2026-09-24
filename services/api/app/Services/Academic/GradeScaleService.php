<?php

namespace App\Services\Academic;

use InvalidArgumentException;

class GradeScaleService
{
    /**
     * Confirmed 9-tier grade point mapping.
     *
     * @var array<string, float>
     */
    public const SCALE = [
        'A'  => 4.00,
        'A-' => 3.75,
        'B+' => 3.50,
        'B'  => 3.00,
        'B-' => 2.75,
        'C+' => 2.50,
        'C'  => 2.00,
        'D'  => 1.00,
        'E'  => 0.00,
    ];

    /**
     * Project-confirmed numeric score (0–100) to letter grade and grade point conversion.
     *
     * Confirmed breakpoints:
     *   85.00–100.00 → A  (4.00)
     *   80.00–84.99  → A- (3.75)
     *   75.00–79.99  → B+ (3.50)
     *   70.00–74.99  → B  (3.00)
     *   65.00–69.99  → B- (2.75)
     *   60.00–64.99  → C+ (2.50)
     *   55.00–59.99  → C  (2.00)
     *   40.00–54.99  → D  (1.00)
     *    0.00–39.99  → E  (0.00)
     *
     * @param float $numericScore
     * @return array{letter_value: string, grade_point: float}
     */
    public function resolveFromNumeric(float $numericScore): array
    {
        if ($numericScore < 0.00 || $numericScore > 100.00) {
            throw new InvalidArgumentException("Nilai angka harus berada dalam rentang 0.00 hingga 100.00. Diberikan: {$numericScore}");
        }

        $letter = match (true) {
            $numericScore >= 85.00 => 'A',
            $numericScore >= 80.00 => 'A-',
            $numericScore >= 75.00 => 'B+',
            $numericScore >= 70.00 => 'B',
            $numericScore >= 65.00 => 'B-',
            $numericScore >= 60.00 => 'C+',
            $numericScore >= 55.00 => 'C',
            $numericScore >= 40.00 => 'D',
            default                => 'E',
        };

        return [
            'letter_value' => $letter,
            'grade_point'  => self::SCALE[$letter],
        ];
    }

    /**
     * Resolve grade point from letter grade directly.
     *
     * @param string $letter
     * @return array{letter_value: string, grade_point: float}
     */
    public function resolveFromLetter(string $letter): array
    {
        $normalized = strtoupper(trim($letter));
        if (!isset(self::SCALE[$normalized])) {
            throw new InvalidArgumentException("Nilai huruf tidak valid: '{$letter}'. Pilihan valid: " . implode(', ', array_keys(self::SCALE)));
        }

        return [
            'letter_value' => $normalized,
            'grade_point' => self::SCALE[$normalized],
        ];
    }

    /**
     * Determine if a grade qualifies as passing for credit accumulation.
     */
    public function isPassing(string $letter): bool
    {
        $normalized = strtoupper(trim($letter));
        $point = self::SCALE[$normalized] ?? 0.00;
        return $point >= 1.00; // D (1.00) and above pass; E (0.00) fails
    }
}
