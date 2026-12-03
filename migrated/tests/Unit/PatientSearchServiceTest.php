<?php

declare(strict_types=1);

namespace MedCare\Tests\Unit;

use InvalidArgumentException;
use MedCare\Repository\PatientRepositoryInterface;
use MedCare\Service\PatientSearchService;
use PHPUnit\Framework\TestCase;

/**
 * MED-101 behaviour of the extracted service, with an in-memory repository (no DB).
 */
final class PatientSearchServiceTest extends TestCase
{
    /** @var PatientRepositoryInterface&object{calls: list<array{int, string, ?string}>, created: list<array<string, mixed>>} */
    private PatientRepositoryInterface $repo;

    protected function setUp(): void
    {
        $this->repo = new class () implements PatientRepositoryInterface {
            /** @var list<array{int, string, ?string}> */
            public array $calls = [];
            /** @var list<array<string, mixed>> */
            public array $created = [];

            public function searchByTenant(int $tenantId, string $keyword = '', ?string $status = null): array
            {
                $this->calls[] = [$tenantId, $keyword, $status];

                return [
                    ['mrn' => 'MRN-1001', 'first_name' => 'Daniel', 'last_name' => 'Chua', 'status' => 'active'],
                    ['mrn' => 'MRN-1002', 'first_name' => 'Siti', 'last_name' => 'Nadia', 'status' => 'active'],
                    ['mrn' => 'MRN-1003', 'first_name' => 'Raymond', 'last_name' => 'Koh', 'status' => 'pending'],
                    ['mrn' => 'MRN-1004', 'first_name' => 'Grace', 'last_name' => 'Wong', 'status' => 'inactive'],
                ];
            }

            public function findByIdForTenant(int $tenantId, int $patientId): ?array
            {
                return null;
            }

            public function createForTenant(int $tenantId, array $data): int
            {
                $this->created[] = ['tenant_id' => $tenantId] + $data;

                return 99;
            }
        };
    }

    public function testStatusZeroMeansAllStatuses(): void
    {
        (new PatientSearchService($this->repo))->search(1, 'Chua', '0');

        self::assertSame([[1, 'Chua', null]], $this->repo->calls);
    }

    public function testEmptyStatusMeansAllStatuses(): void
    {
        (new PatientSearchService($this->repo))->search(1, '', '');

        self::assertSame([[1, '', null]], $this->repo->calls);
    }

    public function testPendingStatusIsPassedThrough(): void
    {
        (new PatientSearchService($this->repo))->search(1, '  ', 'pending');

        self::assertSame([[1, '', 'pending']], $this->repo->calls);
    }

    public function testCountsAndFullName(): void
    {
        $result = (new PatientSearchService($this->repo))->search(1);

        self::assertSame(4, $result['total']);
        self::assertSame(2, $result['active_count']);
        self::assertSame(1, $result['pending_count']);
        self::assertSame('Daniel Chua', $result['patients'][0]['full_name']);
    }

    public function testInvalidTenantIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new PatientSearchService($this->repo))->search(0);
    }

    public function testCreateRejectsInvalidEmail(): void
    {
        $this->expectExceptionMessage('Invalid email format');

        (new PatientSearchService($this->repo))->create(1, $this->validInput(['email' => 'not-an-email']));
    }

    public function testCreateRejectsInvalidPhone(): void
    {
        $this->expectExceptionMessage('Invalid phone format');

        (new PatientSearchService($this->repo))->create(1, $this->validInput(['phone' => 'call me']));
    }

    public function testCreateStoresNullDobInsteadOfZeroDate(): void
    {
        $id = (new PatientSearchService($this->repo))->create(1, $this->validInput(['dob' => '']));

        self::assertSame(99, $id);
        self::assertNull($this->repo->created[0]['dob']);
        self::assertSame(1, $this->repo->created[0]['tenant_id']);
    }

    /**
     * @param array<string, string> $overrides
     * @return array<string, string>
     */
    private function validInput(array $overrides = []): array
    {
        return $overrides + [
            'mrn'        => 'MRN-1999',
            'first_name' => 'Test',
            'last_name'  => 'Patient',
            'dob'        => '1990-01-01',
            'gender'     => 'F',
            'phone'      => '+65-8000-0999',
            'email'      => 'test.patient@example.test',
        ];
    }
}
