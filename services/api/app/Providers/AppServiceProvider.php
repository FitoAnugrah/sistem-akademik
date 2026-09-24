<?php

namespace App\Providers;

use App\Contracts\StorageProviderInterface;
use App\Services\Storage\LocalStorageAdapter;
use App\Services\Storage\Vm2StorageAdapter;
use Illuminate\Support\ServiceProvider;
use RuntimeException;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(
            \App\Contracts\Academic\StudentAcademicHistoryInterface::class,
            \App\Services\Academic\DatabaseAcademicHistoryService::class
        );

        $this->app->bind(
            \App\Contracts\Academic\CreditLimitServiceInterface::class,
            \App\Services\Academic\CreditLimitService::class
        );

        $this->app->bind(
            \App\Contracts\Academic\AdvisorResolutionInterface::class,
            \App\Services\Academic\DefaultAdvisorResolutionService::class
        );

        $this->app->bind(
            \App\Contracts\PaymentGatewayInterface::class,
            \App\Services\Payment\ExistingVm3GatewayService::class
        );

        // Storage Provider binding: resolved from STORAGE_PROVIDER env variable.
        // 'local' → LocalStorageAdapter (development / test only)
        // 'vm2'   → Vm2StorageAdapter   (production — requires VM2 API contract completion)
        $this->app->singleton(StorageProviderInterface::class, function ($app) {
            $driver = config('storage_provider.driver', 'local');

            return match ($driver) {
                'local' => new LocalStorageAdapter(
                    disk: config('storage_provider.local.disk', 'local'),
                ),
                'vm2' => new Vm2StorageAdapter(),
                default => throw new RuntimeException(
                    "Unsupported STORAGE_PROVIDER driver: [{$driver}]. Supported: 'local', 'vm2'."
                ),
            };
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        \Illuminate\Auth\Notifications\ResetPassword::createUrlUsing(function ($user, string $token) {
            $frontendUrl = rtrim(env('FRONTEND_URL', 'http://localhost:3000'), '/');
            return "{$frontendUrl}/reset-password?token={$token}&email=".urlencode($user->email);
        });

        // ────────────────────────────────────────────────────────────
        // Phase 10: Notification Domain Events & Listeners Registration
        // ────────────────────────────────────────────────────────────
        \Illuminate\Support\Facades\Event::listen(
            \App\Events\Krs\KrsSubmittedEvent::class,
            [\App\Listeners\Notification\SendKrsNotificationListener::class, 'handleSubmitted']
        );
        \Illuminate\Support\Facades\Event::listen(
            \App\Events\Krs\KrsApprovedEvent::class,
            [\App\Listeners\Notification\SendKrsNotificationListener::class, 'handleApproved']
        );
        \Illuminate\Support\Facades\Event::listen(
            \App\Events\Krs\KrsRejectedEvent::class,
            [\App\Listeners\Notification\SendKrsNotificationListener::class, 'handleRejected']
        );
        \Illuminate\Support\Facades\Event::listen(
            \App\Events\Krs\KrsPeriodOpenedEvent::class,
            [\App\Listeners\Notification\SendKrsNotificationListener::class, 'handlePeriodOpened']
        );

        \Illuminate\Support\Facades\Event::listen(
            \App\Events\Grade\GradesPublishedEvent::class,
            [\App\Listeners\Notification\SendGradeNotificationListener::class, 'handle']
        );

        \Illuminate\Support\Facades\Event::listen(
            \App\Events\Billing\InvoiceIssuedEvent::class,
            [\App\Listeners\Notification\SendBillingNotificationListener::class, 'handleInvoiceIssued']
        );
        \Illuminate\Support\Facades\Event::listen(
            \App\Events\Billing\PaymentSettledEvent::class,
            [\App\Listeners\Notification\SendBillingNotificationListener::class, 'handlePaymentSettled']
        );
        \Illuminate\Support\Facades\Event::listen(
            \App\Events\Billing\PaymentFailedEvent::class,
            [\App\Listeners\Notification\SendBillingNotificationListener::class, 'handlePaymentFailed']
        );

        \Illuminate\Support\Facades\Event::listen(
            \App\Events\Document\DocumentAvailableEvent::class,
            [\App\Listeners\Notification\SendDocumentNotificationListener::class, 'handle']
        );
    }
}
