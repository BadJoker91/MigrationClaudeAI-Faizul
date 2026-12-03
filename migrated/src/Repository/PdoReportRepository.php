<?php

declare(strict_types=1);

namespace MedCare\Repository;

use PDO;

/**
 * Replaces the inline SQL in legacy app/Controller/ReportsController.php.
 */
final class PdoReportRepository implements ReportRepositoryInterface
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function fetchInvoicesForReport(int $tenantId, string $from = '', string $to = ''): array
    {
        $sql = 'SELECT i.invoice_no, i.status, i.total_due, i.amount_paid, i.issued_date,'
             . ' p.mrn, p.first_name, p.last_name, u.full_name AS doctor_name'
             . ' FROM invoices i'
             . ' JOIN patients p ON p.id = i.patient_id AND p.tenant_id = i.tenant_id'
             . ' LEFT JOIN appointments a ON a.id = i.appointment_id AND a.tenant_id = i.tenant_id'
             . ' LEFT JOIN users u ON u.id = a.doctor_id'
             . ' WHERE i.tenant_id = :tenant_id';
        $params = ['tenant_id' => $tenantId];

        if ($from !== '' && $to !== '') {
            $sql .= ' AND i.issued_date BETWEEN :from AND :to';
            $params['from'] = $from;
            $params['to']   = $to;
        }
        $sql .= ' ORDER BY i.issued_date DESC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        /** @var list<array<string, mixed>> $rows */
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return $rows;
    }
}
