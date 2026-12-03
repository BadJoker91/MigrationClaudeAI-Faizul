<?php

declare(strict_types=1);

namespace MedCare\Repository;

use PDO;

/**
 * Replaces legacy app/Model/Invoice.php. All writes are expected to run inside a
 * transaction opened by MedCare\Service\BillingService on the same PDO connection.
 */
final class PdoInvoiceRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /** @return list<array<string, mixed>> */
    public function listForTenant(int $tenantId, ?string $status = null): array
    {
        $sql = 'SELECT i.*, p.first_name, p.last_name, p.mrn'
             . ' FROM invoices i'
             . ' JOIN patients p ON p.id = i.patient_id AND p.tenant_id = i.tenant_id'
             . ' WHERE i.tenant_id = :tenant_id';
        $params = ['tenant_id' => $tenantId];

        if ($status !== null) {
            $sql .= ' AND i.status = :status';
            $params['status'] = $status;
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        /** @var list<array<string, mixed>> $rows */
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return $rows;
    }

    /**
     * Row-locks the invoice (SELECT ... FOR UPDATE). Call inside a transaction.
     *
     * @return array<string, mixed>|null
     */
    public function lockForTenant(int $tenantId, int $invoiceId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM invoices WHERE id = :id AND tenant_id = :tenant_id LIMIT 1 FOR UPDATE'
        );
        $stmt->execute(['id' => $invoiceId, 'tenant_id' => $tenantId]);

        /** @var array<string, mixed>|false $row */
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $row;
    }

    public function insertPayment(
        int $tenantId,
        int $invoiceId,
        float $amount,
        string $method,
        string $referenceNo,
        int $recordedBy,
    ): int {
        $stmt = $this->pdo->prepare(
            'INSERT INTO payments (tenant_id, invoice_id, amount, payment_method, reference_no, recorded_by)'
            . ' VALUES (:tenant_id, :invoice_id, :amount, :method, :reference_no, :recorded_by)'
        );
        $stmt->execute([
            'tenant_id'    => $tenantId,
            'invoice_id'   => $invoiceId,
            'amount'       => number_format($amount, 2, '.', ''),
            'method'       => $method,
            'reference_no' => $referenceNo,
            'recorded_by'  => $recordedBy,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function updatePaid(int $tenantId, int $invoiceId, float $newPaid, string $status): void
    {
        $paidAt = $status === 'paid' ? 'NOW()' : 'NULL';
        $stmt = $this->pdo->prepare(
            "UPDATE invoices SET amount_paid = :amount_paid, status = :status, paid_at = $paidAt"
            . ' WHERE id = :id AND tenant_id = :tenant_id'
        );
        $stmt->execute([
            'amount_paid' => number_format($newPaid, 2, '.', ''),
            'status'      => $status,
            'id'          => $invoiceId,
            'tenant_id'   => $tenantId,
        ]);
    }

    /** @param array<string, mixed> $details already redacted (no PAN / PII) */
    public function insertAudit(
        int $tenantId,
        ?int $userId,
        string $action,
        string $entityType,
        ?int $entityId,
        array $details,
        string $ipAddress,
    ): void {
        $stmt = $this->pdo->prepare(
            'INSERT INTO audit_logs (tenant_id, user_id, action, entity_type, entity_id, details, ip_address)'
            . ' VALUES (:tenant_id, :user_id, :action, :entity_type, :entity_id, :details, :ip_address)'
        );
        $stmt->execute([
            'tenant_id'   => $tenantId,
            'user_id'     => $userId,
            'action'      => $action,
            'entity_type' => $entityType,
            'entity_id'   => $entityId,
            'details'     => json_encode($details, JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR) ?: '{}',
            'ip_address'  => $ipAddress === '' ? null : substr($ipAddress, 0, 45),
        ]);
    }
}
