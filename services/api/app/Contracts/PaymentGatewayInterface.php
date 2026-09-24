<?php

namespace App\Contracts;

/**
 * Payment gateway abstraction interface.
 * As defined in PAYMENT-INTEGRATION.md.
 * Provider-specific logic must be implemented via this contract, never leaked to controllers.
 */
interface PaymentGatewayInterface
{
    /**
     * Create a payment transaction with the external gateway.
     */
    public function createPayment(mixed $request): mixed;

    /**
     * Query the status of an external payment transaction.
     */
    public function getPaymentStatus(string $externalId): mixed;

    /**
     * Cancel a pending payment transaction if supported by the provider.
     */
    public function cancelPayment(string $externalId): void;

    /**
     * Verify the cryptographic signature or authenticity of a webhook request.
     */
    public function verifyWebhook(array $headers, string $rawBody): bool;

    /**
     * Parse the webhook payload into a normalized internal event representation.
     */
    public function parseWebhook(array $headers, string $rawBody): mixed;
}
