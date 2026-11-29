<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Exceptions\Storage\StorageException;
use App\Http\Controllers\Controller;
use App\Http\Helpers\ApiResponse;
use App\Http\Requests\Document\UploadDocumentRequest;
use App\Http\Resources\Document\DocumentResource;
use App\Models\Document;
use App\Services\Document\DocumentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AdminDocumentController extends Controller
{
    public function __construct(
        private readonly DocumentService $documentService,
    ) {}

    /**
     * List all documents across students (finance, superadmin).
     *
     * GET /api/v1/admin/documents
     */
    public function index(Request $request): JsonResponse
    {
        $query = Document::with(['student.user', 'uploader'])->latest();

        if ($request->filled('category')) {
            $query->where('category', $request->query('category'));
        }

        if ($request->filled('student_id')) {
            $query->where('student_id', $request->query('student_id'));
        }

        if ($request->filled('search')) {
            $search = strtolower((string) $request->query('search'));
            $query->where(function ($q) use ($search) {
                $q->whereRaw('LOWER(title) LIKE ?', ["%{$search}%"])
                  ->orWhereHas('student', function ($sq) use ($search) {
                      $sq->whereRaw('LOWER(full_name) LIKE ?', ["%{$search}%"])
                         ->orWhereRaw('LOWER(nim) LIKE ?', ["%{$search}%"]);
                  });
            });
        }

        $perPage = min(max((int) $request->query('per_page', 25), 1), 100);
        $paginated = $query->paginate($perPage);

        return ApiResponse::success(
            DocumentResource::collection($paginated->items()),
            'Daftar dokumen berhasil dimuat.',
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
     * Upload a document for a student.
     *
     * Finance: may upload Document::CATEGORY_PAYMENT_PROOF only.
     * Admin: may upload any category in Document::ALLOWED_CATEGORIES.
     * Enforced via DocumentPolicy::create and DocumentService::upload.
     *
     * POST /api/v1/admin/documents
     */
    public function store(UploadDocumentRequest $request): JsonResponse
    {
        Gate::authorize('create', [Document::class, $request->validated('category')]);

        try {
            $document = $this->documentService->upload($request, $request->user());
        } catch (StorageException $e) {
            return ApiResponse::error(
                'Upload gagal: layanan penyimpanan tidak tersedia. Coba beberapa saat lagi.',
                503
            );
        } catch (\RuntimeException $e) {
            return ApiResponse::error('Upload gagal: ' . $e->getMessage(), 422);
        }

        return ApiResponse::success(
            new DocumentResource($document),
            'Dokumen berhasil diupload.',
            201
        );
    }

    /**
     * Soft-delete a document (admin only).
     *
     * DELETE /api/v1/admin/documents/{id}
     */
    public function destroy(string $id): JsonResponse
    {
        $document = Document::find($id);

        if (!$document) {
            return ApiResponse::error('Dokumen tidak ditemukan.', 404);
        }

        Gate::authorize('delete', $document);

        try {
            $this->documentService->delete($document);
        } catch (StorageException $e) {
            // Document record is soft-deleted; storage deletion may have failed.
            // Logged internally. Return success because the record is gone from the system.
        }

        return ApiResponse::success(null, 'Dokumen berhasil dihapus.', 200);
    }
}

