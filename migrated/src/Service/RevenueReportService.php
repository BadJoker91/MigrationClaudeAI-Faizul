<?php

declare(strict_types=1);

namespace MedCare\Service;

use InvalidArgumentException;
use MedCare\Repository\ReportRepositoryInterface;
use RuntimeException;

/**
 * Clinic revenue / doctor utilisation report (legacy ReportsController::index(), MED-104 / MED-105).
 * Replaces each(), switch/continue, create_function() and the reversed implode().
 */
final class RevenueReportService
{
    public function __construct(private readonly ReportRepositoryInterface $reports)
    {
    }

    /**
     * @return array{
     *     doctors: list<array{doctor: string, billed: float, collected: float, invoices: list<string>}>,
     *     grand_total: float, collected_total: float, outstanding_total: float
     * }
     */
    public function buildDoctorSummary(int $tenantId, string $from = '', string $to = ''): array
    {
        PatientSearchService::assertTenant($tenantId);
        [$from, $to] = self::validateRange($from, $to);

        /** @var array<string, array{doctor: string, billed: float, collected: float, invoices: list<string>}> $byDoctor */
        $byDoctor  = [];
        $grand     = 0.0;
        $collected = 0.0;

        foreach ($this->reports->fetchInvoicesForReport($tenantId, $from, $to) as $row) {
            $status = (string) ($row['status'] ?? '');
            if (!in_array($status, ['paid', 'partial', 'unpaid'], true)) {
                continue; // 'void' (and anything unknown) is excluded from revenue.
            }

            $doctor = trim((string) ($row['doctor_name'] ?? ''));
            if ($doctor === '') {
                $doctor = 'Unassigned';
            }

            $byDoctor[$doctor] ??= ['doctor' => $doctor, 'billed' => 0.0, 'collected' => 0.0, 'invoices' => []];
            $byDoctor[$doctor]['billed']     += (float) ($row['total_due'] ?? 0);
            $byDoctor[$doctor]['collected']  += (float) ($row['amount_paid'] ?? 0);
            $byDoctor[$doctor]['invoices'][]  = (string) ($row['invoice_no'] ?? '');

            $grand     += (float) ($row['total_due'] ?? 0);
            $collected += (float) ($row['amount_paid'] ?? 0);
        }

        $doctors = [];
        foreach ($byDoctor as $item) {
            $item['billed']    = round($item['billed'], 2);
            $item['collected'] = round($item['collected'], 2);
            $doctors[] = $item;
        }
        // Spaceship keeps fractional cents (legacy `$b - $a` truncated 0.50 to 0).
        usort(
            $doctors,
            /**
             * @param array{billed: float} $a
             * @param array{billed: float} $b
             */
            static fn (array $a, array $b): int => $b['billed'] <=> $a['billed']
        );

        return [
            'doctors'           => $doctors,
            'grand_total'       => round($grand, 2),
            'collected_total'   => round($collected, 2),
            'outstanding_total' => round($grand - $collected, 2),
        ];
    }

    /**
     * RFC 4180 CSV with spreadsheet formula-injection neutralised on text cells.
     *
     * @param list<array{doctor: string, billed: float, collected: float, invoices: list<string>}> $doctors
     */
    public function renderCsv(array $doctors): string
    {
        $handle = fopen('php://temp', 'r+');
        if ($handle === false) {
            throw new RuntimeException('Cannot open php://temp');
        }

        fputcsv($handle, ['Doctor', 'Billed', 'Collected', 'Invoices'], ',', '"', '');
        foreach ($doctors as $item) {
            fputcsv($handle, [
                self::csvText($item['doctor']),
                number_format($item['billed'], 2, '.', ''),
                number_format($item['collected'], 2, '.', ''),
                self::csvText(implode('; ', $item['invoices'])),
            ], ',', '"', '');
        }

        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return $csv === false ? '' : $csv;
    }

    public static function csvText(string $value): string
    {
        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $value;
        }

        return $value;
    }

    /**
     * Both dates or neither (legacy behaviour); each must be Y-m-d and from <= to.
     *
     * @return array{0: string, 1: string}
     */
    public static function validateRange(string $from, string $to): array
    {
        $from = trim($from);
        $to   = trim($to);
        if ($from === '' || $to === '') {
            return ['', ''];
        }

        if (!PatientSearchService::isValidDate($from) || !PatientSearchService::isValidDate($to)) {
            throw new InvalidArgumentException('Dates must be in YYYY-MM-DD format.');
        }
        if ($from > $to) {
            throw new InvalidArgumentException('"From" date must not be after "To" date.');
        }

        return [$from, $to];
    }
}
