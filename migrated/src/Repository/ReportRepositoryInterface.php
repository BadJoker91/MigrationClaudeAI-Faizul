<?php

declare(strict_types=1);

namespace MedCare\Repository;

interface ReportRepositoryInterface
{
    /**
     * Invoices of ONE tenant with patient + doctor name, newest first.
     * The issued_date filter is applied only when both $from and $to (Y-m-d) are given.
     *
     * @return list<array<string, mixed>> keys: invoice_no, status, total_due, amount_paid, issued_date,
     *                                    mrn, first_name, last_name, doctor_name
     */
    public function fetchInvoicesForReport(int $tenantId, string $from = '', string $to = ''): array;
}
