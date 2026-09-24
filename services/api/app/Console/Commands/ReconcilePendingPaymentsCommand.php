<?php

namespace App\Console\Commands;

use App\Contracts\PaymentGatewayInterface;
use App\Models\Invoice;
use App\Models\PaymentEvent;
use App\Models\PaymentTransaction;
use App\Services\Billing\InvoiceService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ReconcilePendingPaymentsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'payments:reconcile {--minutes=15 : Reconcile pending transactions older than this number of minutes}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Reconcile stale pending payment gateway transactions with VM3';

    /**
     * Execute the console command.
     */
    public function handle(PaymentGatewayInterface $gateway, InvoiceService $invoiceService): int
    {
        $minutes = (int) $this->option('minutes');
        $cutoff = Carbon::now()->subMinutes($minutes);

        $pendingTransactions = PaymentTransaction::with('invoice')
            ->where('status', PaymentTransaction::STATUS_PENDING)
            ->where('created_at', '<=', $cutoff)
            ->get();

        $this->info("Found {$pendingTransactions->count()} pending payment transaction(s) older than {$minutes} minutes.");

        $settled = 0;
        $failed = 0;
        $unchanged = 0;

        foreach ($pendingTransactions as $transaction) {
            $this->line("Checking external transaction: {$transaction->external_transaction_id}...");

            $statusData = $gateway->getPaymentStatus($transaction->external_transaction_id);

            if (!$statusData) {
                $this->warn("  Could not reach gateway or transaction not found on provider.");
                $unchanged++;
                continue;
            }

            // Normalize provider status
            $providerStatus = strtoupper($statusData['status'] ?? $statusData['data']['status'] ?? 'UNKNOWN');

            if ($providerStatus === 'SUCCESS' || $providerStatus === 'PAID') {
                $invoice = $transaction->invoice;

                if ($invoice && $invoice->isPayable()) {
                    $invoiceService->recordManualPayment(
                        $invoice,
                        (float) $transaction->amount,
                        "Settled via reconciliation job (External ID: {$transaction->external_transaction_id})",
                        null
                    );
                }

                $transaction->update([
                    'status' => PaymentTransaction::STATUS_PAID,
                    'paid_at' => now(),
                ]);

                PaymentEvent::create([
                    'event_id' => "reconcile_{$transaction->external_transaction_id}_" . time(),
                    'external_transaction_id' => $transaction->external_transaction_id,
                    'event_type' => 'payment.reconciled',
                    'payload' => $statusData,
                    'status' => PaymentEvent::STATUS_PROCESSED,
                    'processed_at' => now(),
                ]);

                $this->info("  [SETTLED] Transaction {$transaction->external_transaction_id} successfully marked as PAID.");
                $settled++;
            } elseif (in_array($providerStatus, ['FAILED', 'CANCELLED', 'EXPIRED'])) {
                $transaction->update([
                    'status' => strtolower($providerStatus),
                ]);

                $this->warn("  [{$providerStatus}] Transaction {$transaction->external_transaction_id} marked as {$providerStatus}.");
                $failed++;
            } else {
                $this->line("  [PENDING] Transaction remains {$providerStatus} on gateway.");
                $unchanged++;
            }
        }

        $this->info("Reconciliation complete. Settled: {$settled}, Failed/Cancelled: {$failed}, Unchanged: {$unchanged}");

        return Command::SUCCESS;
    }
}
