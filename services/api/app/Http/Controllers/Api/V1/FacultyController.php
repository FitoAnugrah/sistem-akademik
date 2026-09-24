<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Helpers\ApiResponse;
use App\Http\Resources\Api\V1\FacultyResource;
use App\Models\Faculty;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FacultyController extends Controller
{
    /**
     * List all faculties with their programs count.
     */
    public function index(Request $request): JsonResponse
    {
        $faculties = Faculty::withCount('programs')
            ->orderBy('code')
            ->get();

        return ApiResponse::success(
            FacultyResource::collection($faculties),
            'Daftar fakultas berhasil diambil.'
        );
    }
}
