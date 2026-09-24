<?php

namespace App\Events\Billing;

use App\Models\Invoice;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PaymentSettledEvent
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly Invoice $invoice,
        public readonly ?string $transactionId = null,
        public readonly ?float $amount = null,
        public readonly ?string $paymentMethod = null
    ) {}
}
