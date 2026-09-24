<?php

namespace App\Contracts;

use App\Exceptions\Storage\StorageObjectNotFoundException;
use App\Exceptions\Storage\StorageUploadException;
use App\Exceptions\Storage\StorageUnavailableException;

/**
 * Storage provider abstraction for SIAKAD document storage.
 *
 * All file I/O in the document domain must go through this interface.
 * No controller, model, or service may reference a specific driver
 * (local, S3, VM2 API) directly. This ensures that future VM2 integration
 * requires only a configuration change and a completed Vm2StorageAdapter —
 * no domain logic changes.
 *
 * @see \App\Services\Storage\LocalStorageAdapter   (local dev driver)
 * @see \App\Services\Storage\Vm2StorageAdapter     (VM2 integration driver)
 * @see docs/vm2-storage-contract.md                (VM2 API contract)
 */
interface StorageProviderInterface
{
    /**
     * Upload file content to storage under the given object key.
     *
     * @param  string  $objectKey  Unique path/key for the object (e.g. documents/{student_id}/{category}/{uuid}.pdf)
     * @param  string  $contents   Raw file contents (binary or string)
     * @param  string  $mimeType   MIME type of the file (e.g. application/pdf)
     * @param  array<string,mixed>  $options  Driver-specific options (e.g. ['scope' => 'private'])
     * @return string              The confirmed object key as stored (may differ from suggested key if provider overrides)
     *
     * @throws StorageUploadException     When the upload fails
     * @throws StorageUnavailableException When the storage provider cannot be reached
     */
    public function upload(string $objectKey, string $contents, string $mimeType, array $options = []): string;

    /**
     * Generate a time-limited, signed download URL for a private object.
     *
     * The URL is valid for at most $ttlMinutes minutes.
     * After expiry, the URL must not grant access.
     *
     * @param  string  $objectKey    The object key stored in the document record
     * @param  int     $ttlMinutes   Maximum URL validity in minutes (default: 15)
     * @return array{url: string, expires_at: string}  expires_at is ISO 8601
     *
     * @throws StorageObjectNotFoundException When the object does not exist
     * @throws StorageUnavailableException    When the storage provider cannot be reached
     */
    public function temporaryUrl(string $objectKey, int $ttlMinutes = 15): array;

    /**
     * Return the permanent public URL for a public-scope object.
     *
     * Only valid for objects uploaded with scope 'public'.
     * Do NOT call this for private documents.
     *
     * @param  string  $objectKey  The public object key
     * @return string              The publicly accessible URL
     *
     * @throws StorageObjectNotFoundException When the object does not exist
     */
    public function publicUrl(string $objectKey): string;

    /**
     * Delete an object from storage.
     *
     * Implementations should treat delete-of-nonexistent-object as a no-op
     * (idempotent delete) rather than throwing.
     *
     * @param  string  $objectKey  The object key to delete
     *
     * @throws StorageUnavailableException When the storage provider cannot be reached
     */
    public function delete(string $objectKey): void;

    /**
     * Check whether an object exists in storage.
     *
     * @param  string  $objectKey  The object key to check
     * @return bool
     *
     * @throws StorageUnavailableException When the storage provider cannot be reached
     */
    public function exists(string $objectKey): bool;

    /**
     * Perform a connectivity/health check against the storage provider.
     *
     * Returns true if the provider is reachable and operational.
     * Should NOT throw — return false on failure instead.
     *
     * @return bool
     */
    public function healthCheck(): bool;

    /**
     * Return the driver identifier string for observability/logging.
     *
     * @return string  e.g. 'local', 'vm2'
     */
    public function driverName(): string;
}
