<?php

namespace App\Contracts\Academic;

interface StudentAcademicHistoryInterface
{
    /**
     * Determine if the student has passed the specified course with at least the minimum grade.
     *
     * @param string $studentId UUID of the student
     * @param string $courseId UUID of the prerequisite course
     * @param string|null $minimumGrade Required letter threshold (e.g. 'C')
     * @return bool
     */
    public function hasPassedCourse(string $studentId, string $courseId, ?string $minimumGrade = null): bool;

    /**
     * Retrieve all course completions for the student as an associative array: course_id => letter_grade.
     *
     * @param string $studentId
     * @return array<string, string>
     */
    public function getCompletedCourses(string $studentId): array;

    /**
     * Determine if official historical grades are available for this student.
     *
     * @param string $studentId
     * @return bool
     */
    public function isHistoryAvailable(string $studentId): bool;
}
