<?php

namespace App\Services\Storage;

use App\Contracts\StorageProviderInterface;
use App\Exceptions\Storage\StorageObjectNotFoundException;
use App\Exceptions\Storage\StorageTimeoutException;
use App\Exceptions\Storage\StorageUnavailableException;
use App\Exceptions\Storage\StorageUploadException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;

/**
 * VM2 Storage Adapter — INTEGRATION CONTRACT STUB.
 *
 * This adapter maps StorageProviderInterface to the existing VM2 storage system.
 *
 * CURRENT STATUS: STUB — NOT YET CONNECTED TO REAL VM2.
 *
 * All methods are architecturally complete (error handling, logging, config wiring)
 * but the actual VM2 endpoint paths, request format, and response format are marked
 * as TBD (To Be Determined). They will be filled in once the VM2 API contract is
 * confirmed by the VM2 owner.
 *
 * To complete this adapter:
 * 1. Read docs/vm2-storage-contract.md
 * 2. Confirm VM2 API endpoints with the VM2 owner
 * 3. Replace all TBD_* placeholder strings with real endpoint paths
 * 4. Run integration tests
 * 5. Set STORAGE_PROVIDER=vm2 in staging .env
 *
 * @see docs/vm2-storage-contract.md
 */
class Vm2StorageAdapter implements StorageProviderInterface
{
    private readonly string $baseUrl;
    private readonly string $token;
    private readonly string $privateScope;
    private readonly string $publicScope;
    private readonly int $timeoutSeconds;
    private readonly int $retry;

    public function __construct()
    {
        $this->baseUrl       = rtrim((string) config('storage_provider.vm2.base_url', ''), '/');
        $this->token         = (string) config('storage_provider.vm2.token', '');
        $this->privateScope  = (string) config('storage_provider.vm2.private_scope', 'private');
        $this->publicScope   = (string) config('storage_provider.vm2.public_scope', 'public');
        $this->timeoutSeconds = (int) config('storage_provider.vm2.timeout_seconds', 10);
        $this->retry         = (int) config('storage_provider.vm2.retry', 2);
    }

    /**
     * {@inheritdoc}
     *
     * TBD: VM2 upload endpoint path, multipart field names, and response shape.
     *
     * Expected VM2 contract (see docs/vm2-storage-contract.md §B.2):
     *   POST {base_url}/TBD_UPLOAD_PATH
     *   Response: { "object_key": string, "size_bytes": int }
     */
    public function upload(string $objectKey, string $contents, string $mimeType, array $options = []): string
    {
        $scope = $options['scope'] ?? $this->privateScope;

        try {
            // TODO: VM2_CONTRACT — replace TBD_UPLOAD_PATH with the confirmed VM2 upload endpoint.
            $response = $this->http()
                ->retry($this->retry, 500)
                ->attach('file', $contents, basename($objectKey), ['Content-Type' => $mimeType])
                ->post($this->baseUrl . '/TBD_UPLOAD_PATH', [
                    'scope'     => $scope,
                    'key'       => $objectKey,
                    'mime_type' => $mimeType,
                ]);

            if ($response->failed()) {
                $this->logError('upload', $objectKey, $response->body());
                throw new StorageUploadException(
                    "Vm2StorageAdapter: upload failed for [{$objectKey}]. VM2 status: {$response->status()}."
                );
            }

            // TODO: VM2_CONTRACT — confirm the response field name ('object_key' assumed).
            return $response->json('object_key', $objectKey);
        } catch (StorageUploadException $e) {
            throw $e;
        } catch (ConnectionException $e) {
            throw new StorageUnavailableException(
                "Vm2StorageAdapter: VM2 storage is unreachable: {$e->getMessage()}",
                previous: $e
            );
        }
    }

    /**
     * {@inheritdoc}
     *
     * TBD: VM2 signed URL endpoint path, request body, and response shape.
     *
     * Expected VM2 contract (see docs/vm2-storage-contract.md §B.3):
     *   POST {base_url}/TBD_SIGNED_URL_PATH
     *   Body: { "object_key": string, "ttl_minutes": int }
     *   Response: { "url": string, "expires_at": string }
     */
    public function temporaryUrl(string $objectKey, int $ttlMinutes = 15): array
    {
        try {
            // TODO: VM2_CONTRACT — replace TBD_SIGNED_URL_PATH with confirmed VM2 signed URL endpoint.
            $response = $this->http()
                ->retry($this->retry, 500)
                ->post($this->baseUrl . '/TBD_SIGNED_URL_PATH', [
                    'object_key'  => $objectKey,
                    'ttl_minutes' => $ttlMinutes,
                ]);

            if ($response->status() === 404) {
                throw new StorageObjectNotFoundException(
                    "Vm2StorageAdapter: object [{$objectKey}] not found on VM2."
                );
            }

            if ($response->failed()) {
                $this->logError('temporaryUrl', $objectKey, $response->body());
                throw new StorageUnavailableException(
                    "Vm2StorageAdapter: failed to generate signed URL for [{$objectKey}]. VM2 status: {$response->status()}."
                );
            }

            // TODO: VM2_CONTRACT — confirm response field names ('url', 'expires_at' assumed).
            return [
                'url'        => (string) $response->json('url'),
                'expires_at' => (string) $response->json('expires_at'),
            ];
        } catch (StorageObjectNotFoundException | StorageUnavailableException $e) {
            throw $e;
        } catch (ConnectionException $e) {
            throw new StorageTimeoutException(
                "Vm2StorageAdapter: timeout while requesting signed URL for [{$objectKey}]: {$e->getMessage()}",
                previous: $e
            );
        }
    }

    /**
     * {@inheritdoc}
     *
     * TBD: VM2 public URL endpoint.
     *
     * Expected VM2 contract (see docs/vm2-storage-contract.md §B.4):
     *   GET {base_url}/TBD_PUBLIC_URL_PATH/{object_key}
     *   Response: { "url": string }
     */
    public function publicUrl(string $objectKey): string
    {
        try {
            // TODO: VM2_CONTRACT — replace with confirmed VM2 public URL resolution endpoint.
            $response = $this->http()
                ->get($this->baseUrl . '/TBD_PUBLIC_URL_PATH/' . ltrim($objectKey, '/'));

            if ($response->status() === 404) {
                throw new StorageObjectNotFoundException(
                    "Vm2StorageAdapter: public object [{$objectKey}] not found on VM2."
                );
            }

            if ($response->failed()) {
                $this->logError('publicUrl', $objectKey, $response->body());
                throw new StorageUnavailableException(
                    "Vm2StorageAdapter: failed to get public URL for [{$objectKey}]. VM2 status: {$response->status()}."
                );
            }

            // TODO: VM2_CONTRACT — confirm response field name ('url' assumed).
            return (string) $response->json('url');
        } catch (StorageObjectNotFoundException | StorageUnavailableException $e) {
            throw $e;
        } catch (ConnectionException $e) {
            throw new StorageUnavailableException(
                "Vm2StorageAdapter: VM2 unreachable when resolving public URL: {$e->getMessage()}",
                previous: $e
            );
        }
    }

    /**
     * {@inheritdoc}
     *
     * TBD: VM2 delete endpoint.
     *
     * Expected VM2 contract (see docs/vm2-storage-contract.md §B.5):
     *   DELETE {base_url}/TBD_DELETE_PATH/{object_key}
     *   Success: 204 No Content
     *   Not found: 404 (treated as no-op for idempotency)
     */
    public function delete(string $objectKey): void
    {
        try {
            // TODO: VM2_CONTRACT — replace TBD_DELETE_PATH with confirmed VM2 delete endpoint.
            $response = $this->http()
                ->retry($this->retry, 500)
                ->delete($this->baseUrl . '/TBD_DELETE_PATH/' . ltrim($objectKey, '/'));

            // 404 is treated as idempotent success
            if ($response->status() === 404) {
                return;
            }

            if ($response->failed()) {
                $this->logError('delete', $objectKey, $response->body());
                throw new StorageUnavailableException(
                    "Vm2StorageAdapter: delete failed for [{$objectKey}]. VM2 status: {$response->status()}."
                );
            }
        } catch (StorageUnavailableException $e) {
            throw $e;
        } catch (ConnectionException $e) {
            throw new StorageUnavailableException(
                "Vm2StorageAdapter: VM2 unreachable during delete of [{$objectKey}]: {$e->getMessage()}",
                previous: $e
            );
        }
    }

    /**
     * {@inheritdoc}
     *
     * TBD: VM2 existence check endpoint.
     *
     * Expected VM2 contract (see docs/vm2-storage-contract.md §B.6):
     *   HEAD {base_url}/TBD_EXISTS_PATH/{object_key}
     *   Exists: 200, Not exists: 404
     */
    public function exists(string $objectKey): bool
    {
        try {
            // TODO: VM2_CONTRACT — replace TBD_EXISTS_PATH with confirmed VM2 existence check endpoint.
            $response = $this->http()
                ->head($this->baseUrl . '/TBD_EXISTS_PATH/' . ltrim($objectKey, '/'));

            return $response->successful();
        } catch (ConnectionException $e) {
            throw new StorageUnavailableException(
                "Vm2StorageAdapter: VM2 unreachable during existence check for [{$objectKey}]: {$e->getMessage()}",
                previous: $e
            );
        }
    }

    /**
     * {@inheritdoc}
     *
     * TBD: VM2 health check endpoint.
     *
     * Expected VM2 contract (see docs/vm2-storage-contract.md §B.7):
     *   GET {base_url}/TBD_HEALTH_PATH
     *   Healthy: 200 { "status": "ok" }
     */
    public function healthCheck(): bool
    {
        try {
            // TODO: VM2_CONTRACT — replace TBD_HEALTH_PATH with confirmed VM2 health endpoint.
            $response = Http::timeout(5)->get($this->baseUrl . '/TBD_HEALTH_PATH');
            return $response->successful();
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * {@inheritdoc}
     */
    public function driverName(): string
    {
        return 'vm2';
    }

    /**
     * Build a pre-configured HTTP client for VM2 communication.
     */
    private function http(): \Illuminate\Http\Client\PendingRequest
    {
        return Http::withToken($this->token)
            ->timeout($this->timeoutSeconds)
            ->acceptJson();
    }

    /**
     * Log VM2 error without exposing credentials or sensitive storage paths.
     */
    private function logError(string $operation, string $objectKey, string $rawBody): void
    {
        Log::error('Vm2StorageAdapter: storage operation failed', [
            'operation'  => $operation,
            'object_key' => $objectKey,
            // Log only first 500 chars of response body to avoid log explosion
            'vm2_response_excerpt' => substr($rawBody, 0, 500),
        ]);
    }
}
