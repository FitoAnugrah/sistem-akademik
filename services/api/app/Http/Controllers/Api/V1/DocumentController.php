<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\Storage\StorageException;
use App\Exceptions\Storage\StorageObjectNotFoundException;
use App\Http\Controllers\Controller;
use App\Http\Helpers\ApiResponse;
use App\Http\Resources\Document\DocumentResource;
use App\Models\Document;
use App\Services\Document\DocumentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class DocumentController extends Controller
{
    public function __construct(
        private readonly DocumentService $documentService,
    ) {}

    /**
     * List documents for the authenticated student.
     *
     * Strictly returns only the authenticated student's own documents.
     * Supports filtering by category and pagination.
     *
     * GET /api/v1/documents
     */
    public function index(Request $request): JsonResponse
    {
        $student = $request->user()?->student;

        if (!$student) {
            return ApiResponse::error('Profil mahasiswa tidak ditemukan.', 404);
        }

        Gate::authorize('viewAny', Document::class);

        $paginator = $this->documentService->listForStudent($student, [
            'category' => $request->query('category'),
            'status'   => $request->query('status', Document::STATUS_ACTIVE),
            'per_page' => $request->query('per_page', 20),
        ]);

        $resourceCollection = DocumentResource::collection($paginator)->response()->getData(true);

        return ApiResponse::success(
            $resourceCollection['data'],
            'Daftar dokumen berhasil diambil.',
            200,
            $resourceCollection['meta'] ?? []
        );
    }

    /**
     * Get metadata for a specific document.
     *
     * Students can only access their own document metadata.
     * Storage path is never exposed.
     *
     * GET /api/v1/documents/{id}
     */
    public function show(Request $request, string $id): JsonResponse
    {
        $student = $request->user()?->student;

        if (!$student) {
            return ApiResponse::error('Profil mahasiswa tidak ditemukan.', 404);
        }

        $document = Document::find($id);

        if (!$document) {
            return ApiResponse::error('Dokumen tidak ditemukan.', 404);
        }

        // Strict IDOR prevention: student can only view their own document
        if ($document->student_id !== $student->id) {
            return ApiResponse::error('Anda tidak memiliki otorisasi untuk mengakses dokumen ini.', 403);
        }

        return ApiResponse::success(
            new DocumentResource($document),
            'Detail dokumen berhasil diambil.'
        );
    }

    /**
     * Request a download URL for a document.
     *
     * For private documents: returns a signed temporary URL (15 min TTL).
     * For public documents: returns the direct public URL.
     * The storage object key is NEVER included in the response.
     *
     * GET /api/v1/documents/{id}/download
     */
    public function download(Request $request, string $id): JsonResponse
    {
        $student = $request->user()?->student;

        if (!$student) {
            return ApiResponse::error('Profil mahasiswa tidak ditemukan.', 404);
        }

        $document = Document::find($id);

        if (!$document) {
            return ApiResponse::error('Dokumen tidak ditemukan.', 404);
        }

        // Strict IDOR: student can only download their own document
        if ($document->student_id !== $student->id) {
            return ApiResponse::error('Anda tidak memiliki otorisasi untuk mengunduh dokumen ini.', 403);
        }

        Gate::authorize('download', $document);

        try {
            $result = $this->documentService->getDownloadUrl($document, $request->user());
        } catch (StorageObjectNotFoundException $e) {
            return ApiResponse::error('File dokumen tidak ditemukan di storage.', 404);
        } catch (StorageException $e) {
            return ApiResponse::error(
                'Layanan penyimpanan sedang tidak tersedia. Coba beberapa saat lagi.',
                503
            );
        }

        return ApiResponse::success($result, 'URL unduhan berhasil dibuat.');
    }
}
