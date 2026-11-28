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
use Illuminate\Support\Facades\Gate;

class AdminDocumentController extends Controller
{
    public function __construct(
        private readonly DocumentService $documentService,
    ) {}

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

