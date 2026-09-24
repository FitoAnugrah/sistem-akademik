<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Helpers\ApiResponse;
use App\Http\Resources\Api\V1\AcademicPeriodResource;
use App\Models\AcademicPeriod;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AcademicPeriodController extends Controller
{
    /**
     * List academic periods, optionally filtered by status.
     */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'status' => 'sometimes|string|in:upcoming,active,closed',
        ]);

        $query = AcademicPeriod::orderByDesc('year')->orderByDesc('code');

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        $periods = $query->get();

        return ApiResponse::success(
            AcademicPeriodResource::collection($periods),
            'Daftar periode akademik berhasil diambil.'
        );
    }
}
