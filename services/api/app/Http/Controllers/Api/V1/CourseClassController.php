<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Helpers\ApiResponse;
use App\Http\Resources\Api\V1\CourseClassResource;
use App\Models\CourseClass;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CourseClassController extends Controller
{
    /**
     * Paginated list of course classes with filters.
     */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'academic_period_id' => 'sometimes|uuid|exists:academic_periods,id',
            'course_id' => 'sometimes|uuid|exists:courses,id',
            'lecturer_id' => 'sometimes|uuid|exists:lecturers,id',
            'status' => 'sometimes|string|in:open,closed,cancelled',
            'per_page' => 'sometimes|integer|min:1|max:100',
            'page' => 'sometimes|integer|min:1',
        ]);

        $query = CourseClass::with(['course', 'academicPeriod', 'lecturer', 'schedules.room'])
            ->orderBy('class_code');

        if ($request->filled('academic_period_id')) {
            $query->where('academic_period_id', $request->query('academic_period_id'));
        }

        if ($request->filled('course_id')) {
            $query->where('course_id', $request->query('course_id'));
        }

        if ($request->filled('lecturer_id')) {
            $query->where('lecturer_id', $request->query('lecturer_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        $perPage = (int) $request->query('per_page', 20);
        $paginated = $query->paginate($perPage);

        return ApiResponse::success(
            CourseClassResource::collection($paginated->items()),
            'Daftar kelas perkuliahan berhasil diambil.',
            200,
            [
                'current_page' => $paginated->currentPage(),
                'per_page' => $paginated->perPage(),
                'total' => $paginated->total(),
                'last_page' => $paginated->lastPage(),
            ]
        );
    }
}
