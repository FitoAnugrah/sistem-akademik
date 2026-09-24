<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Helpers\ApiResponse;
use App\Http\Resources\Api\V1\ProgramResource;
use App\Models\Program;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProgramController extends Controller
{
    /**
     * List study programs, optionally filtered by faculty_id.
     */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'faculty_id' => 'sometimes|uuid|exists:faculties,id',
        ]);

        $query = Program::with('faculty')->orderBy('code');

        if ($request->filled('faculty_id')) {
            $query->where('faculty_id', $request->query('faculty_id'));
        }

        $programs = $query->get();

        return ApiResponse::success(
            ProgramResource::collection($programs),
            'Daftar program studi berhasil diambil.'
        );
    }
}
