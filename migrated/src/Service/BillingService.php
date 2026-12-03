<?php

declare(strict_types=1);

namespace MedCare\Service;

use InvalidArgumentException;
use MedCare\Repository\PdoInvoiceRepository;
use MedCare\Support\Logger;
use MedCare\Support\Pci;
use PDO;
use Throwable;

/**
 * Replaces legacy Invoice::listInvoices() / Invoice::recordPayment().
 *
 * MED-103 integrity fixes: payment insert + invoice update + audit row run in ONE transaction
 * with the invoice row locked; zero/negative amounts, void/paid invoices and overpayments are rejected.
 * PCI DSS: only the last 4 card digits are ever written to the audit log or app log.
 */
final class BillingService
{
    public const STATUSES = ['unpaid', 'partial', 'paid', 'void'];

    public function __construct(
        private readonly PDO $pdo,
        private readonly PdoInvoiceRepository $invoices,
        private readonly ?Logger $logger = null,
    ) {
    }

    /** @return list<array<string, mixed>> sorted by total_due, highest first */
    public function listInvoices(int $tenantId, string $status = ''): array
    {
        PatientSearchService::assertTenant($tenantId);

        $rows = $this->invoices->listForTenant($tenantId, $status === '' ? null : $status);
        usort(
            $rows,
            /**
             * @param array<string, mixed> $a
             * @param array<string, mixed> $b
             */
            static fn (array $a, array $b): int => (float) ($b['total_due'] ?? 0) <=> (float) ($a['total_due'] ?? 0)
        );

        return $rows;
    }

    /** @return array{subtotal: float, discount_amount: float, insurance_coverage: float, tax_amount: float, total_due: float} */
    public function previewTotal(float $subtotal, float $discountPercent, float $insuranceCoverage): array
    {
        return InvoiceCalculator::calculate($subtotal, $discountPercent, $insuranceCoverage);
    }

    /**
     * @return array{reference_no: string, new_paid: float, status: string}
     * @throws InvalidArgumentException for business-rule violations (safe to show to the user)
     */
    public function recordPayment(
        int $tenantId,
        int $invoiceId,
        float $amount,
        string $paymentMethod,
        int $recordedBy,
        string $cardInput = '',
        string $ipAddress = '',
    ): array {
        PatientSearchService::assertTenant($tenantId);

        $amount = round($amount, 2);
        if ($amount <= 0) {
            throw new InvalidArgumentException('Payment amount must be greater than zero.');
        }
        if ($invoiceId <= 0) {
            throw new InvalidArgumentException('Invoice not found.');
        }

        $method = substr(trim($paymentMethod), 0, 32);
        if ($method === '') {
            $method = 'cash';
        }
        $cardLast4 = Pci::last4($cardInput);

        $this->pdo->beginTransaction();
        try {
            $invoice = $this->invoices->lockForTenant($tenantId, $invoiceId);
            if ($invoice === null) {
                throw new InvalidArgumentException('Invoice not found.');
            }

            $status = (string) ($invoice['status'] ?? '');
            if ($status === 'void') {
                throw new InvalidArgumentException('Invoice is void.');
            }
            if ($status === 'paid') {
                throw new InvalidArgumentException('Invoice is already paid.');
            }

            $totalDue    = (float) ($invoice['total_due'] ?? 0);
            $alreadyPaid = (float) ($invoice['amount_paid'] ?? 0);
            $outstanding = round($totalDue - $alreadyPaid, 2);
            if ($amount > $outstanding) {
                throw new InvalidArgumentException(sprintf('Amount exceeds the outstanding balance of %.2f.', $outstanding));
            }

            $newPaid   = round($alreadyPaid + $amount, 2);
            $newStatus = $newPaid >= $totalDue ? 'paid' : 'partial';
            // Letter separator keeps the reference from looking like a card number to Pci::maskPan().
            $reference = 'PAY-' . date('YmdHis') . 'R' . strtoupper(bin2hex(random_bytes(3)));

            $this->invoices->insertPayment($tenantId, $invoiceId, $amount, $method, $reference, $recordedBy);
            $this->invoices->updatePaid($tenantId, $invoiceId, $newPaid, $newStatus);
            $this->invoices->insertAudit($tenantId, $recordedBy, 'payment_recorded', 'invoice', $invoiceId, [
                'reference_no' => $reference,
                'amount'       => $amount,
                'method'       => $method,
                'card_last4'   => $cardLast4,
                'new_status'   => $newStatus,
            ], $ipAddress);

            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }

        $this->logger?->info('Payment recorded', [
            'tenant_id'    => $tenantId,
            'invoice_id'   => $invoiceId,
            'amount'       => $amount,
            'method'       => $method,
            'card_last4'   => $cardLast4,
            'reference_no' => $reference,
        ]);

        return ['reference_no' => $reference, 'new_paid' => $newPaid, 'status' => $newStatus];
    }
}
