<?php

namespace Tests\Fakes;

use App\Contracts\Academic\StudentAcademicHistoryInterface;

class FakeAcademicHistoryService implements StudentAcademicHistoryInterface
{
    /**
     * @var array<string, array<string, string>> studentId => [courseId => grade]
     */
    protected array $completions = [];

    /**
     * @var array<string, bool> studentId => isAvailable
     */
    protected array $availability = [];

    protected const GRADE_POINTS = [
        'A' => 4.0,
        'B' => 3.0,
        'C' => 2.0,
        'D' => 1.0,
        'E' => 0.0,
    ];

    public function setPassed(string $studentId, string $courseId, string $grade = 'A'): self
    {
        $this->completions[$studentId][$courseId] = strtoupper($grade);
        $this->availability[$studentId] = true;
        return $this;
    }

    public function setHistoryAvailable(string $studentId, bool $available): self
    {
        $this->availability[$studentId] = $available;
        return $this;
    }

    public function hasPassedCourse(string $studentId, string $courseId, ?string $minimumGrade = null): bool
    {
        if (!isset($this->completions[$studentId][$courseId])) {
            return false;
        }

        if ($minimumGrade === null) {
            return true;
        }

        $studentGrade = $this->completions[$studentId][$courseId];
        $studentPoint = self::GRADE_POINTS[$studentGrade] ?? 0.0;
        $minPoint = self::GRADE_POINTS[strtoupper($minimumGrade)] ?? 2.0;

        return $studentPoint >= $minPoint;
    }

    public function getCompletedCourses(string $studentId): array
    {
        return $this->completions[$studentId] ?? [];
    }

    public function isHistoryAvailable(string $studentId): bool
    {
        return $this->availability[$studentId] ?? false;
    }

    public function clear(): void
    {
        $this->completions = [];
        $this->availability = [];
    }
}
