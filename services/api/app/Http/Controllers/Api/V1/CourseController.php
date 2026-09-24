<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Helpers\ApiResponse;
use App\Http\Resources\Api\V1\CourseResource;
use App\Models\Course;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CourseController extends Controller
{
    /**
     * Paginated list of courses with optional filters.
     */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'is_active' => 'sometimes|boolean',
            'search' => 'sometimes|string|max:100',
            'per_page' => 'sometimes|integer|min:1|max:100',
            'page' => 'sometimes|integer|min:1',
        ]);

        $query = Course::orderBy('code');

        if ($request->has('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        if ($request->filled('search')) {
            $search = $request->query('search');
            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                  ->orWhere('name', 'like', "%{$search}%");
            });
        }

        $perPage = (int) $request->query('per_page', 20);
        $paginated = $query->paginate($perPage);

        return ApiResponse::success(
            CourseResource::collection($paginated->items()),
            'Daftar mata kuliah berhasil diambil.',
            200,
            [
                'current_page' => $paginated->currentPage(),
                'per_page' => $paginated->perPage(),
                'total' => $paginated->total(),
                'last_page' => $paginated->lastPage(),
            ]
        );
    }

    /**
     * Course details with prerequisite tree.
     */
    public function show(string $id): JsonResponse
    {
        $course = Course::with(['prerequisites', 'prerequisiteFor'])->find($id);

        if (!$course) {
            return ApiResponse::notFound('Mata kuliah tidak ditemukan.');
        }

        return ApiResponse::success(
            new CourseResource($course),
            'Detail mata kuliah berhasil diambil.'
        );
    }
}
