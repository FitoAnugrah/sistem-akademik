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
