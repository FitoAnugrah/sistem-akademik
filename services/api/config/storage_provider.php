<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Active Storage Driver
    |--------------------------------------------------------------------------
    |
    | Controls which StorageProviderInterface implementation is bound in the
    | service container. Supported values:
    |
    |   'local'  — LocalStorageAdapter (development / automated tests only)
    |   'vm2'    — Vm2StorageAdapter   (production: existing VM2 storage system)
    |
    | Set STORAGE_PROVIDER=vm2 in production/staging .env when VM2 is ready.
    | Do NOT use 'local' in production.
    |
    */
    'driver' => env('STORAGE_PROVIDER', 'local'),

    /*
    |--------------------------------------------------------------------------
    | VM2 Storage Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for the existing VM2 storage system.
    | Fill these in .env when the VM2 API contract is finalized.
    |
    | See: docs/vm2-storage-contract.md for the expected VM2 API surface.
    |
    */
    'vm2' => [
        // Base URL of the VM2 storage API (e.g. https://storage.domain.ac.id)
        'base_url' => env('STORAGE_VM2_BASE_URL', ''),

        // Bearer token or API key for VM1 → VM2 authentication
        // TODO: VM2_CONTRACT — confirm auth mechanism (Bearer token vs API key header)
        'token' => env('STORAGE_VM2_TOKEN', ''),

        // Scope/bucket identifier for private SIAKAD documents
        'private_scope' => env('STORAGE_VM2_PRIVATE_SCOPE', 'private'),

        // Scope/bucket identifier for public documents
        'public_scope' => env('STORAGE_VM2_PUBLIC_SCOPE', 'public'),

        // HTTP request timeout in seconds
        'timeout_seconds' => (int) env('STORAGE_VM2_TIMEOUT_SECONDS', 10),

        // Number of automatic retries on transient VM2 errors
        'retry' => (int) env('STORAGE_VM2_RETRY', 2),
    ],

    /*
    |--------------------------------------------------------------------------
    | Local Storage Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for the local filesystem adapter (dev only).
    |
    */
    'local' => [
        'disk' => env('STORAGE_LOCAL_DISK', 'local'),
    ],
];
