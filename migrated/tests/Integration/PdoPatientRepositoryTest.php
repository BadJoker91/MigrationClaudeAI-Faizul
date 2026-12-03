<?php

declare(strict_types=1);

namespace MedCare\Tests\Integration;

use MedCare\Database\ConnectionFactory;
use MedCare\Repository\PdoPatientRepository;
use PDO;
use PDOException;
use PHPUnit\Framework\TestCase;

/**
 * MED-101 regression against the seeded medcare_php8_XX DB from .env. Read-only.
 * Skipped when the database is unreachable.
 */
final class PdoPatientRepositoryTest extends TestCase
{
    private static ?PDO $pdo = null;
    private static string $skipReason = '';

    public static function setUpBeforeClass(): void
    {
        try {
            self::$pdo = ConnectionFactory::fromEnv();
        } catch (PDOException $e) {
            self::$skipReason = 'Database unreachable: ' . $e->getMessage();
        }
    }

    private function repo(): PdoPatientRepository
    {
        if (self::$pdo === null) {
            self::markTestSkipped(self::$skipReason);
        }

        return new PdoPatientRepository(self::$pdo);
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return list<mixed>
     */
    private static function mrns(array $rows): array
    {
        return array_column($rows, 'mrn');
    }

    public function testKeywordSearchStaysInsideTenant(): void
    {
        self::assertSame(['MRN-1001'], self::mrns($this->repo()->searchByTenant(1, 'Chua')));
    }

    public function testPendingFilterReturnsOnlyPendingPatients(): void
    {
        self::assertSame(['MRN-1003'], self::mrns($this->repo()->searchByTenant(1, '', 'pending')));
    }

    public function testAllStatusesSortedByLastName(): void
    {
        $rows = $this->repo()->searchByTenant(1, '', null);

        // Rows created through the UI may exist alongside the seed, so check the
        // seeded patients keep their relative order instead of an exact list.
        $seeded = ['MRN-1001', 'MRN-1003', 'MRN-1002', 'MRN-1004']; // Chua, Koh, Nadia, Wong
        self::assertSame(
            $seeded,
            array_values(array_intersect(self::mrns($rows), $seeded))
        );

        // Every row belongs to tenant 1 and the whole list is sorted by last name.
        self::assertSame([1], array_values(array_unique(array_map('intval', array_column($rows, 'tenant_id')))));
        $lastNames = array_column($rows, 'last_name');
        $sorted = $lastNames;
        sort($sorted, SORT_STRING | SORT_FLAG_CASE);
        self::assertSame($sorted, $lastNames);
    }

    public function testSqlInjectionPayloadReturnsNothing(): void
    {
        self::assertSame([], $this->repo()->searchByTenant(1, "' OR '1'='1"));
    }

    public function testOtherTenantNeverSeesTenantOnePatients(): void
    {
        $mrns = self::mrns($this->repo()->searchByTenant(2, 'Chua'));

        self::assertSame(['MRN-2001'], $mrns);
    }
}
