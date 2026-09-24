<?php

namespace Tests\Fakes;

use App\Contracts\StorageProviderInterface;
use App\Exceptions\Storage\StorageObjectNotFoundException;
use App\Exceptions\Storage\StorageUploadException;

/**
 * In-memory fake storage provider for automated tests.
 *
 * Implements StorageProviderInterface without any filesystem, network,
 * or external service dependency. All operations are performed against
 * an in-memory store.
 *
 * Tests must use this fake — they must NOT instantiate LocalStorageAdapter
 * or Vm2StorageAdapter directly. This ensures document business logic is
 * verified independently of any storage implementation.
 */
class FakeStorageProvider implements StorageProviderInterface
{
    /** @var array<string, string> objectKey => contents */
    private array $store = [];

    /** @var array<string, string> objectKey => mimeType */
    private array $mimeTypes = [];

    /** When true, the next upload call will throw StorageUploadException. */
    private bool $failNextUpload = false;

    /** When true, healthCheck() returns false. */
    private bool $unhealthy = false;

    // -------------------------------------------------------------------------
    // Interface implementation
    // -------------------------------------------------------------------------

    public function upload(string $objectKey, string $contents, string $mimeType, array $options = []): string
    {
        if ($this->failNextUpload) {
            $this->failNextUpload = false;
            throw new StorageUploadException("FakeStorageProvider: simulated upload failure.");
        }

        $this->store[$objectKey]     = $contents;
        $this->mimeTypes[$objectKey] = $mimeType;

        return $objectKey;
    }

    public function temporaryUrl(string $objectKey, int $ttlMinutes = 15): array
    {
        if (!isset($this->store[$objectKey])) {
            throw new StorageObjectNotFoundException(
                "FakeStorageProvider: object [{$objectKey}] not found."
            );
        }

        $expiresAt = now()->addMinutes($ttlMinutes);

        return [
            'url'        => "https://fake-storage.test/signed/{$objectKey}?ttl={$ttlMinutes}",
            'expires_at' => $expiresAt->toISOString(),
        ];
    }

    public function publicUrl(string $objectKey): string
    {
        if (!isset($this->store[$objectKey])) {
            throw new StorageObjectNotFoundException(
                "FakeStorageProvider: object [{$objectKey}] not found."
            );
        }

        return "https://fake-cdn.test/{$objectKey}";
    }

    public function delete(string $objectKey): void
    {
        // Idempotent: no-op if not found
        unset($this->store[$objectKey], $this->mimeTypes[$objectKey]);
    }

    public function exists(string $objectKey): bool
    {
        return isset($this->store[$objectKey]);
    }

    public function healthCheck(): bool
    {
        return !$this->unhealthy;
    }

    public function driverName(): string
    {
        return 'fake';
    }

    // -------------------------------------------------------------------------
    // Test helpers
    // -------------------------------------------------------------------------

    /**
     * Assert that an object with the given key exists in the fake store.
     */
    public function assertStored(string $objectKey): self
    {
        \PHPUnit\Framework\Assert::assertArrayHasKey(
            $objectKey,
            $this->store,
            "FakeStorageProvider: expected object [{$objectKey}] to be stored, but it was not."
        );
        return $this;
    }

    /**
     * Assert that NO object with the given key exists in the fake store.
     */
    public function assertNotStored(string $objectKey): self
    {
        \PHPUnit\Framework\Assert::assertArrayNotHasKey(
            $objectKey,
            $this->store,
            "FakeStorageProvider: expected object [{$objectKey}] NOT to be stored, but it was."
        );
        return $this;
    }

    /**
     * Assert the total number of stored objects.
     */
    public function assertStoredCount(int $count): self
    {
        \PHPUnit\Framework\Assert::assertCount(
            $count,
            $this->store,
            "FakeStorageProvider: expected {$count} stored objects, got " . count($this->store) . "."
        );
        return $this;
    }

    /**
     * Cause the next upload call to throw StorageUploadException.
     */
    public function failNextUpload(): self
    {
        $this->failNextUpload = true;
        return $this;
    }

    /**
     * Make healthCheck() return false.
     */
    public function makeUnhealthy(): self
    {
        $this->unhealthy = true;
        return $this;
    }

    /**
     * Reset the fake store to empty.
     */
    public function reset(): self
    {
        $this->store          = [];
        $this->mimeTypes      = [];
        $this->failNextUpload = false;
        $this->unhealthy      = false;
        return $this;
    }
}
