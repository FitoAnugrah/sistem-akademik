<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Helpers\ApiResponse;
use App\Http\Requests\Grades\SaveGradesRequest;
use App\Http\Resources\Grades\LecturerClassGradeResource;
use App\Models\CourseClass;
use App\Models\Grade;
use App\Models\Krs;
use App\Models\KrsItem;
use App\Models\Lecturer;
use App\Services\Academic\GradeEntryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LecturerGradeController extends Controller
{
    public function __construct(
        protected GradeEntryService $gradeEntryService
    ) {}

    /**
     * List course classes taught by the authenticated lecturer.
     */
    public function classes(Request $request): JsonResponse
    {
        $lecturer = Lecturer::where('user_id', $request->user()?->id)->first();
        if (!$lecturer && !$request->user()?->hasAnyRole(['academic_admin', 'super_admin'])) {
            return ApiResponse::error('Akun Anda tidak terdaftar sebagai dosen.', 403, 'NOT_A_LECTURER');
        }

        $query = CourseClass::with(['course', 'academicPeriod', 'schedules.room']);

        if ($lecturer && !$request->user()->hasAnyRole(['academic_admin', 'super_admin'])) {
            $query->where('lecturer_id', $lecturer->id);
        }

        if ($request->filled('academic_period_id')) {
            $query->where('academic_period_id', $request->query('academic_period_id'));
        }

        $classes = $query->orderBy('class_code')->get();

        $data = $classes->map(function ($class) {
            $enrolledCount = KrsItem::where('course_class_id', $class->id)
                ->whereHas('krs', fn($q) => $q->where('status', Krs::STATUS_APPROVED))
                ->count();

            $publishedCount = Grade::where('course_class_id', $class->id)
                ->where('status', Grade::STATUS_PUBLISHED)
                ->count();

            $draftCount = Grade::where('course_class_id', $class->id)
                ->where('status', Grade::STATUS_DRAFT)
                ->count();

            return [
                'id' => $class->id,
                'class_code' => $class->class_code,
                'course' => [
                    'id' => $class->course?->id,
                    'code' => $class->course?->code,
                    'name' => $class->course?->name,
                    'credits' => $class->course?->credits,
                ],
                'academic_period' => [
                    'id' => $class->academicPeriod?->id,
                    'code' => $class->academicPeriod?->code,
                    'name' => $class->academicPeriod?->name,
                ],
                'enrolled_count' => $enrolledCount,
                'draft_count' => $draftCount,
                'published_count' => $publishedCount,
                'is_fully_published' => $enrolledCount > 0 && $publishedCount >= $enrolledCount,
            ];
        });

        return ApiResponse::success($data, 'Daftar kelas perkuliahan dosen berhasil diambil.');
    }

    /**
     * Get enrolled students and grading status for a specific class.
     */
    public function classGrades(Request $request, string $classId): JsonResponse
    {
        $class = CourseClass::with(['course', 'academicPeriod'])->findOrFail($classId);
        $this->gradeEntryService->authorizeLecturerOrAdmin($request->user(), $class);

        // Fetch all students officially enrolled via approved KRS
        $enrolledItems = KrsItem::where('course_class_id', $class->id)
            ->whereHas('krs', fn($q) => $q->where('status', Krs::STATUS_APPROVED))
            ->with(['krs.student'])
            ->get();

        $students = $enrolledItems->map(fn($item) => $item->krs?->student)
            ->filter()
            ->unique('id')
            ->values();

        // Fetch existing grades recorded for this class
        $existingGrades = Grade::where('course_class_id', $class->id)
            ->get()
            ->keyBy('student_id');

        $rows = $students->map(function ($student) use ($existingGrades) {
            /** @var Grade|null $grade */
            $grade = $existingGrades->get($student->id);

            return [
                'student_id' => $student->id,
                'nim' => $student->nim,
                'full_name' => $student->full_name,
                'grade_id' => $grade?->id,
                'numeric_value' => $grade?->numeric_value,
                'letter_value' => $grade?->letter_value,
                'grade_point' => $grade?->grade_point,
                'status' => $grade?->status ?? 'not_entered',
                'published_at' => $grade?->published_at?->toISOString(),
            ];
        });

        return ApiResponse::success(
            LecturerClassGradeResource::collection($rows),
            'Daftar nilai mahasiswa kelas berhasil diambil.'
        );
    }

    /**
     * Save draft scores for students in a class.
     */
    public function save(SaveGradesRequest $request, string $classId): JsonResponse
    {
        $class = CourseClass::findOrFail($classId);
        $savedGrades = $this->gradeEntryService->saveDraftGrades(
            $request->user(),
            $class,
            $request->validated('grades')
        );

        return ApiResponse::success(
            ['count' => $savedGrades->count()],
            "Berhasil menyimpan {$savedGrades->count()} draf nilai."
        );
    }

    /**
     * Publish all draft scores for a class.
     */
    public function publish(Request $request, string $classId): JsonResponse
    {
        $class = CourseClass::findOrFail($classId);
        $publishedGrades = $this->gradeEntryService->publishGrades($request->user(), $class);

        return ApiResponse::success(
            ['count' => $publishedGrades->count()],
            "Berhasil mempublikasikan {$publishedGrades->count()} nilai resmi."
        );
    }
}
