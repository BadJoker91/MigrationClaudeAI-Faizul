<?php

declare(strict_types=1);

namespace MedCare\Tests\Unit;

use InvalidArgumentException;
use MedCare\Repository\ReportRepositoryInterface;
use MedCare\Service\RevenueReportService;
use PHPUnit\Framework\TestCase;

/**
 * MED-104 / MED-105: replaces each(), switch/continue, create_function() and reversed implode().
 */
final class RevenueReportServiceTest extends TestCase
{
    /** @param list<array<string, mixed>> $rows */
    private function service(array $rows): RevenueReportService
    {
        return new RevenueReportService(new class ($rows) implements ReportRepositoryInterface {
            /** @param list<array<string, mixed>> $rows */
            public function __construct(private readonly array $rows)
            {
            }

            public function fetchInvoicesForReport(int $tenantId, string $from = '', string $to = ''): array
            {
                return $this->rows;
            }
        });
    }

    public function testVoidSkippedUnassignedAndSortedWithCents(): void
    {
        $report = $this->service([
            ['invoice_no' => 'INV-1', 'status' => 'paid',    'total_due' => '10.00', 'amount_paid' => '10.00', 'doctor_name' => 'Dr. A'],
            ['invoice_no' => 'INV-2', 'status' => 'void',    'total_due' => '99.00', 'amount_paid' => '0.00',  'doctor_name' => 'Dr. A'],
            ['invoice_no' => 'INV-3', 'status' => 'unpaid',  'total_due' => '10.50', 'amount_paid' => '0.00',  'doctor_name' => 'Dr. B'],
            ['invoice_no' => 'INV-4', 'status' => 'partial', 'total_due' => '5.00',  'amount_paid' => '2.00',  'doctor_name' => null],
        ])->buildDoctorSummary(1);

        // Dr. B (10.50) must sort above Dr. A (10.00): legacy `$b - $a` truncated the 0.50 difference.
        self::assertSame(['Dr. B', 'Dr. A', 'Unassigned'], array_column($report['doctors'], 'doctor'));
        self::assertSame(['INV-1'], $report['doctors'][1]['invoices']);
        self::assertEqualsWithDelta(25.50, $report['grand_total'], 0.00001);
        self::assertEqualsWithDelta(12.00, $report['collected_total'], 0.00001);
        self::assertEqualsWithDelta(13.50, $report['outstanding_total'], 0.00001);
    }

    public function testCsvJoinsInvoicesAndNeutralisesFormulas(): void
    {
        $csv = $this->service([])->renderCsv([
            ['doctor' => '=HYPERLINK("x")', 'billed' => 10.5, 'collected' => 2.0, 'invoices' => ['INV-1', 'INV-2']],
        ]);

        $lines = explode("\n", trim($csv));
        self::assertSame('Doctor,Billed,Collected,Invoices', $lines[0]);
        self::assertSame('"\'=HYPERLINK(""x"")",10.50,2.00,"INV-1; INV-2"', $lines[1]);
    }

    public function testInvalidDateIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->service([])->buildDoctorSummary(1, '2026-13-01', '2026-12-31');
    }

    public function testReversedRangeIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->service([])->buildDoctorSummary(1, '2026-12-31', '2026-01-01');
    }

    public function testSingleDateIgnoredLikeLegacy(): void
    {
        self::assertSame(['', ''], RevenueReportService::validateRange('2026-01-01', ''));
    }
}
