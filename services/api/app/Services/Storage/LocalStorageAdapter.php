<?php

namespace App\Services\Storage;

use App\Contracts\StorageProviderInterface;
use App\Exceptions\Storage\StorageObjectNotFoundException;
use App\Exceptions\Storage\StorageUploadException;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Local filesystem storage adapter.
 *
 * Used in local development and in automated tests.
 * Routes all operations through Laravel's built-in 'local' disk.
 *
 * NEVER use this adapter in staging or production environments.
 * Set STORAGE_PROVIDER=vm2 (or another production driver) in staging/.env.
 */
class LocalStorageAdapter implements StorageProviderInterface
{
    public function __construct(
        private readonly string $disk = 'local',
    ) {}

    /**
     * {@inheritdoc}
     */
    public function upload(string $objectKey, string $contents, string $mimeType, array $options = []): string
    {
        try {
            $success = Storage::disk($this->disk)->put($objectKey, $contents);

            if (!$success) {
                throw new StorageUploadException(
                    "LocalStorageAdapter: failed to write object [{$objectKey}] to disk [{$this->disk}]."
                );
            }
        } catch (StorageUploadException $e) {
            throw $e;
        } catch (Throwable $e) {
            throw new StorageUploadException(
                "LocalStorageAdapter: upload error for [{$objectKey}]: {$e->getMessage()}",
                previous: $e
            );
        }

        return $objectKey;
    }

    /**
     * {@inheritdoc}
     *
     * Note: Laravel's local disk does not natively produce HMAC-signed URLs.
     * In local dev, this returns a route-signed internal URL that is valid for the TTL.
     * For production security, use Vm2StorageAdapter or an S3-compatible driver.
     */
    public function temporaryUrl(string $objectKey, int $ttlMinutes = 15): array
    {
        if (!Storage::disk($this->disk)->exists($objectKey)) {
            throw new StorageObjectNotFoundException(
                "LocalStorageAdapter: object [{$objectKey}] not found on disk [{$this->disk}]."
            );
        }

        $expiresAt = now()->addMinutes($ttlMinutes);

        // Generate a Laravel signed URL pointing to the local document download route.
        $url = \Illuminate\Support\Facades\URL::temporarySignedRoute(
            'documents.local-serve',
            $expiresAt,
            ['path' => $objectKey],
        );

        return [
            'url'        => $url,
            'expires_at' => $expiresAt->toISOString(),
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function publicUrl(string $objectKey): string
    {
        return Storage::disk($this->disk)->url($objectKey);
    }

    /**
     * {@inheritdoc}
     * Idempotent: deleting a non-existent object is a no-op.
     */
    public function delete(string $objectKey): void
    {
        Storage::disk($this->disk)->delete($objectKey);
    }

    /**
     * {@inheritdoc}
     */
    public function exists(string $objectKey): bool
    {
        return Storage::disk($this->disk)->exists($objectKey);
    }

    /**
     * {@inheritdoc}
     * Local disk is always "healthy" — returns true unconditionally.
     */
    public function healthCheck(): bool
    {
        return true;
    }

    /**
     * {@inheritdoc}
     */
    public function driverName(): string
    {
        return 'local';
    }
}
