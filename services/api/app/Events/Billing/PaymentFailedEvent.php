<?php

namespace App\Events\Billing;

use App\Models\Invoice;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PaymentFailedEvent
{
    use Dispatchable, SerializesModels;

    /**
     * Emitted ONLY after a legitimate VM1-side state transition originating from
     * an authoritative gateway status/reconciliation result or authorized expiry/cancellation flow.
     * Client-side/browser redirects must never emit this event.
     */
    public function __construct(
        public readonly Invoice $invoice,
        public readonly ?string $transactionId = null,
        public readonly ?string $reason = null
    ) {}
}
