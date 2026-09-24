<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Helpers\ApiResponse;
use App\Http\Resources\Api\V1\RoomResource;
use App\Models\Room;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RoomController extends Controller
{
    /**
     * List rooms, optionally filtered by building.
     */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'building' => 'sometimes|string|max:100',
            'search' => 'sometimes|string|max:100',
        ]);

        $query = Room::orderBy('code');

        if ($request->filled('building')) {
            $query->where('building', 'like', "%{$request->query('building')}%");
        }

        if ($request->filled('search')) {
            $search = $request->query('search');
            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                  ->orWhere('name', 'like', "%{$search}%");
            });
        }

        $rooms = $query->get();

        return ApiResponse::success(
            RoomResource::collection($rooms),
            'Daftar ruangan berhasil diambil.'
        );
    }
}
