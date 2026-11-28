<?php

namespace App\Services\Document;

use App\Contracts\StorageProviderInterface;
use App\Exceptions\Storage\StorageException;
use App\Http\Requests\Document\UploadDocumentRequest;
use App\Models\Document;
use App\Models\Student;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Document domain service.
 *
 * All document file I/O goes through StorageProviderInterface.
 * No direct Storage::disk() or filesystem calls are made here.
 * This ensures storage provider swappability via configuration.
 */
class DocumentService
{
    /** Signed URL TTL in minutes for private documents. */
    private const SIGNED_URL_TTL_MINUTES = 15;

    public function __construct(
        private readonly StorageProviderInterface $storage,
    ) {}

    /**
     * List documents belonging to a student, with optional filters.
     *
     * @param  array{category?: string, status?: string, per_page?: int}  $filters
     */
    public function listForStudent(Student $student, array $filters = []): LengthAwarePaginator
    {
        $query = Document::forStudent($student->id)
            ->orderBy('created_at', 'desc');

        if (!empty($filters['category'])) {
            $query->category($filters['category']);
        }

        $status = $filters['status'] ?? Document::STATUS_ACTIVE;
        $query->where('status', $status);

        $perPage = min(50, max(1, (int) ($filters['per_page'] ?? 20)));

        return $query->paginate($perPage);
    }

    /**
     * Upload a document file and create the Document record.
     *
     * The caller is responsible for authorization (DocumentPolicy::create).
     *
     * @throws \App\Exceptions\Storage\StorageException on storage failure
     */
    public function upload(UploadDocumentRequest $request, User $uploader): Document
    {
        $validated = $request->validated();
        $category  = $validated['category'];

        // Defense-in-depth: enforce role + category authorization before reading or uploading file
        Gate::forUser($uploader)->authorize('create', [Document::class, $category]);

        $student    = Student::findOrFail($validated['student_id']);
        $file       = $request->file('file');
        $mimeType   = $file->getMimeType() ?? 'application/octet-stream';
        $extension  = $file->getClientOriginalExtension();
        $uuid       = Str::uuid()->toString();
        $objectKey  = "documents/{$student->id}/{$category}/{$uuid}.{$extension}";

        // Determine scope: all SIAKAD document categories are private by default
        $scope = in_array($category, Document::PRIVATE_CATEGORIES, true)
            ? Document::SCOPE_PRIVATE
            : Document::SCOPE_PUBLIC;

        $contents = file_get_contents($file->getRealPath());

        if ($contents === false) {
            throw new \RuntimeException('Gagal membaca konten file yang diupload.');
        }

        $confirmedKey = $this->storage->upload($objectKey, $contents, $mimeType, ['scope' => $scope]);

        return DB::transaction(function () use ($validated, $student, $uploader, $confirmedKey, $scope, $mimeType, $file) {
            $doc = Document::create([
                'student_id'         => $student->id,
                'category'           => $validated['category'],
                'storage_scope'      => $scope,
                'storage_object_key' => $confirmedKey,
                'title'              => $validated['title'],
                'description'        => $validated['description'] ?? null,
                'mime_type'          => $mimeType,
                'file_size_bytes'    => $file->getSize(),
                'status'             => Document::STATUS_ACTIVE,
                'issued_at'          => $validated['issued_at'] ?? null,
                'expires_at'         => null,
                'uploaded_by'        => $uploader->id,
                'metadata'           => $validated['metadata'] ?? null,
            ]);

            DB::afterCommit(fn () => event(new \App\Events\Document\DocumentAvailableEvent($doc)));

            return $doc;
        });
    }

    /**
     * Generate a download URL for a document.
     *
     * - Private documents: returns a signed temporary URL (TTL: 15 min).
     * - Public documents: returns the direct public URL.
     *
     * The caller is responsible for authorization (DocumentPolicy::download).
     *
     * @return array{url: string, expires_at: string|null, is_temporary: bool}
     * @throws HttpException  when the document is expired
     * @throws StorageException on storage provider failure
     */
    public function getDownloadUrl(Document $document, User $requester): array
    {
        if ($document->isExpired()) {
            abort(410, 'Dokumen ini sudah kadaluarsa.');
        }

        if ($document->isPrivate()) {
            $result = $this->storage->temporaryUrl(
                $document->storage_object_key,
                self::SIGNED_URL_TTL_MINUTES
            );

            $this->logAccess($document, $requester, 'download_signed_url');

            return [
                'url'          => $result['url'],
                'expires_at'   => $result['expires_at'],
                'is_temporary' => true,
            ];
        }

        $url = $this->storage->publicUrl($document->storage_object_key);
        $this->logAccess($document, $requester, 'download_public_url');

        return [
            'url'          => $url,
            'expires_at'   => null,
            'is_temporary' => false,
        ];
    }

    /**
     * Soft-delete a document and remove the underlying object from storage.
     *
     * The caller is responsible for authorization (DocumentPolicy::delete).
     */
    public function delete(Document $document): void
    {
        DB::transaction(function () use ($document) {
            // Soft-delete the record first to mark it gone in the DB
            $document->delete();

            // Best-effort: delete from storage. Log error if it fails but don't
            // roll back — the record is soft-deleted and the object will be orphaned,
            // which is safer than leaving the record visible.
            try {
                $this->storage->delete($document->storage_object_key);
            } catch (StorageException $e) {
                Log::error('DocumentService: failed to delete storage object after soft-delete', [
                    'document_id' => $document->id,
                    'error'       => $e->getMessage(),
                ]);
            }
        });
    }

    /**
     * Store a generated PDF (e.g. KHS) via the storage abstraction and
     * create a Document record for the given student.
     *
     * Used by background jobs (GenerateKhsPdf etc.) so that PDF storage
     * destination can be switched from local to VM2 via configuration only.
     *
     * @param  string  $pdfContents  Raw PDF binary content
     * @param  array{student_id: string, category: string, title: string, metadata?: array}  $meta
     */
    public function storeGeneratedPdf(string $pdfContents, array $meta): Document
    {
        $student   = Student::findOrFail($meta['student_id']);
        $category  = $meta['category'];
        $uuid      = Str::uuid()->toString();
        $objectKey = "documents/{$student->id}/{$category}/{$uuid}.pdf";

        $confirmedKey = $this->storage->upload(
            $objectKey,
            $pdfContents,
            'application/pdf',
            ['scope' => Document::SCOPE_PRIVATE]
        );

        return Document::create([
            'student_id'         => $student->id,
            'category'           => $category,
            'storage_scope'      => Document::SCOPE_PRIVATE,
            'storage_object_key' => $confirmedKey,
            'title'              => $meta['title'],
            'description'        => $meta['description'] ?? null,
            'mime_type'          => 'application/pdf',
            'file_size_bytes'    => strlen($pdfContents),
            'status'             => Document::STATUS_ACTIVE,
            'issued_at'          => now(),
            'expires_at'         => null,
            'uploaded_by'        => null,
            'metadata'           => $meta['metadata'] ?? null,
        ]);
    }

    // -------------------------------------------------------------------------
    // Internal helpers
    // -------------------------------------------------------------------------

    private function logAccess(Document $document, User $requester, string $action): void
    {
        Log::info('Document access', [
            'action'      => $action,
            'document_id' => $document->id,
            'category'    => $document->category,
            'student_id'  => $document->student_id,
            'requester'   => $requester->id,
            // Note: storage_object_key is intentionally NOT logged to avoid
            // sensitive storage paths appearing in application logs.
        ]);
    }
}
