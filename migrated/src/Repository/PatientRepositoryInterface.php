<?php

declare(strict_types=1);

namespace MedCare\Repository;

interface PatientRepositoryInterface
{
    /**
     * Patients of ONE tenant, ordered by last_name, first_name.
     *
     * @param string|null $status null = all statuses
     * @return list<array<string, mixed>>
     */
    public function searchByTenant(int $tenantId, string $keyword = '', ?string $status = null): array;

    /** @return array<string, mixed>|null */
    public function findByIdForTenant(int $tenantId, int $patientId): ?array;

    /**
     * @param array{mrn: string, first_name: string, last_name: string, dob: ?string, gender: string,
     *              national_id: ?string, phone: ?string, email: ?string, address: ?string,
     *              insurance_provider: ?string, insurance_policy_no: ?string} $data
     * @return int new patient id
     */
    public function createForTenant(int $tenantId, array $data): int;
}
