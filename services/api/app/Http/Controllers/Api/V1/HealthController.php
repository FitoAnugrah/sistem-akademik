<?php

namespace App\Http\Controllers\Api\V1;

use App\Contracts\StorageProviderInterface;
use App\Http\Controllers\Controller;
use App\Http\Helpers\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;

class HealthController extends Controller
{
    /**
     * Check health status of API and its backing services.
     */
    public function check(): JsonResponse
    {
        $dbStatus = 'ok';
        try {
            DB::connection()->getPdo();
        } catch (\Throwable $e) {
            $dbStatus = 'unavailable: '.$e->getMessage();
        }

        $redisStatus = 'ok';
        try {
            Redis::ping();
        } catch (\Throwable $e) {
            $redisStatus = 'unavailable';
        }

        return ApiResponse::success([
            'status' => 'healthy',
            'app_name' => config('app.name'),
            'environment' => config('app.env'),
            'timestamp' => now()->toIso8601String(),
            'services' => [
                'database' => $dbStatus,
                'redis' => $redisStatus,
            ],
        ], 'System is healthy.');
    }

    /**
     * Check storage provider connectivity.
     * Restricted to super_admin role only.
     *
     * GET /api/v1/health/storage
     */
    public function storageCheck(Request $request, StorageProviderInterface $storage): JsonResponse
    {
        if (!$request->user()?->hasRole('super_admin')) {
            return ApiResponse::error('Akses ditolak.', 403);
        }

        $start      = microtime(true);
        $isHealthy  = $storage->healthCheck();
        $latencyMs  = (int) round((microtime(true) - $start) * 1000);

        return ApiResponse::success([
            'status'    => $isHealthy ? 'ok' : 'unavailable',
            'driver'    => $storage->driverName(),
            'latency_ms' => $latencyMs,
            'timestamp' => now()->toIso8601String(),
        ], $isHealthy ? 'Storage provider is healthy.' : 'Storage provider is unavailable.');
    }
}

