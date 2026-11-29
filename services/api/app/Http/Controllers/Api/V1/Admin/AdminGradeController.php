<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Helpers\ApiResponse;
use App\Http\Requests\Grades\OverrideGradeRequest;
use App\Http\Resources\Grades\StudentGradeResource;
use App\Models\Grade;
use App\Services\Academic\GradeEntryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminGradeController extends Controller
{
    public function __construct(
        protected GradeEntryService $gradeEntryService
    ) {}

    /**
     * List grades across students and classes for Super Admin inspection/override.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Grade::with(['student', 'courseClass.course', 'courseClass.academicPeriod'])
            ->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        if ($request->filled('academic_period_id')) {
            $periodId = $request->query('academic_period_id');
            $query->whereHas('courseClass', fn($q) => $q->where('academic_period_id', $periodId));
        }

        if ($request->filled('search')) {
            $search = strtolower((string) $request->query('search'));
            $query->where(function ($q) use ($search) {
                $q->whereHas('student', function ($sq) use ($search) {
                    $sq->whereRaw('LOWER(full_name) LIKE ?', ["%{$search}%"])
                       ->orWhereRaw('LOWER(nim) LIKE ?', ["%{$search}%"]);
                })->orWhereHas('courseClass.course', function ($cq) use ($search) {
                    $cq->whereRaw('LOWER(name) LIKE ?', ["%{$search}%"])
                       ->orWhereRaw('LOWER(code) LIKE ?', ["%{$search}%"]);
                });
            });
        }

        $perPage = min(max((int) $request->query('per_page', 25), 1), 100);
        $paginated = $query->paginate($perPage);

        $items = collect($paginated->items())->map(fn(Grade $g) => [
            'id' => $g->id,
            'numeric_value' => $g->numeric_value !== null ? (float) $g->numeric_value : null,
            'letter_value' => $g->letter_value,
            'grade_point' => $g->grade_point !== null ? (float) $g->grade_point : null,
            'status' => $g->status,
            'published_at' => $g->published_at?->toIso8601String(),
            'student' => [
                'id' => $g->student?->id,
                'nim' => $g->student?->nim,
                'full_name' => $g->student?->full_name,
            ],
            'course_class' => [
                'id' => $g->courseClass?->id,
                'class_code' => $g->courseClass?->class_code,
                'course' => [
                    'code' => $g->courseClass?->course?->code,
                    'name' => $g->courseClass?->course?->name,
                    'credits' => $g->courseClass?->course?->credits,
                ],
                'academic_period' => [
                    'id' => $g->courseClass?->academicPeriod?->id,
                    'name' => $g->courseClass?->academicPeriod?->name,
                ],
            ],
        ]);

        return ApiResponse::success(
            $items,
            'Daftar nilai mahasiswa berhasil dimuat.',
            200,
            [
                'total' => $paginated->total(),
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'per_page' => $paginated->perPage(),
            ]
        );
    }

    /**
     * Override / correct a published grade with audited explanation.
     */
    public function override(OverrideGradeRequest $request, string $gradeId): JsonResponse
    {
        $grade = Grade::with(['student', 'courseClass.course'])->findOrFail($gradeId);

        $revised = $this->gradeEntryService->overrideGrade(
            $request->user(),
            $grade,
            $request->validated(),
            $request->validated('reason')
        );

        return ApiResponse::success(
            new StudentGradeResource($revised),
            'Nilai resmi berhasil direvisi dan dicatat dalam log audit.'
        );
    }
}
