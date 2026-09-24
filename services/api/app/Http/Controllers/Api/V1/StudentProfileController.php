<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Helpers\ApiResponse;
use App\Http\Requests\Student\UpdateProfileRequest;
use App\Http\Resources\Api\V1\StudentProfileResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StudentProfileController extends Controller
{
    /**
     * Get the authenticated student's profile.
     */
    public function show(Request $request): JsonResponse
    {
        $student = $request->user()->student;

        if (!$student) {
            return ApiResponse::notFound('Profil mahasiswa tidak ditemukan untuk akun ini.');
        }

        $student->load(['program.faculty', 'user']);

        return ApiResponse::success(
            new StudentProfileResource($student),
            'Profil mahasiswa berhasil diambil.'
        );
    }

    /**
     * Update the authenticated student's editable profile fields.
     */
    public function update(UpdateProfileRequest $request): JsonResponse
    {
        $student = $request->user()->student;

        if (!$student) {
            return ApiResponse::notFound('Profil mahasiswa tidak ditemukan untuk akun ini.');
        }

        // Whitelisted editable fields only
        $student->update($request->validated());
        $student->load(['program.faculty', 'user']);

        return ApiResponse::success(
            new StudentProfileResource($student),
            'Profil mahasiswa berhasil diperbarui.'
        );
    }
}
