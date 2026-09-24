<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Helpers\ApiResponse;
use App\Http\Resources\Api\V1\ScheduleResource;
use App\Models\Schedule;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ScheduleController extends Controller
{
    /**
     * List schedules with filters and relationships.
     */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'academic_period_id' => 'sometimes|uuid|exists:academic_periods,id',
            'course_class_id' => 'sometimes|uuid|exists:course_classes,id',
            'room_id' => 'sometimes|uuid|exists:rooms,id',
            'day_of_week' => 'sometimes|integer|min:1|max:7',
            'per_page' => 'sometimes|integer|min:1|max:100',
            'page' => 'sometimes|integer|min:1',
        ]);

        $query = Schedule::with(['courseClass.course', 'courseClass.lecturer', 'room'])
            ->orderBy('day_of_week')
            ->orderBy('starts_at');

        if ($request->filled('academic_period_id')) {
            $periodId = $request->query('academic_period_id');
            $query->whereHas('courseClass', function ($q) use ($periodId) {
                $q->where('academic_period_id', $periodId);
            });
        }

        if ($request->filled('course_class_id')) {
            $query->where('course_class_id', $request->query('course_class_id'));
        }

        if ($request->filled('room_id')) {
            $query->where('room_id', $request->query('room_id'));
        }

        if ($request->filled('day_of_week')) {
            $query->where('day_of_week', (int) $request->query('day_of_week'));
        }

        $perPage = (int) $request->query('per_page', 50);
        $paginated = $query->paginate($perPage);

        return ApiResponse::success(
            ScheduleResource::collection($paginated->items()),
            'Daftar jadwal perkuliahan berhasil diambil.',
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
