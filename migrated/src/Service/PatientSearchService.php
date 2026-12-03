<?php

declare(strict_types=1);

namespace MedCare\Service;

use InvalidArgumentException;
use MedCare\Repository\PatientRepositoryInterface;
use MedCare\Support\Logger;
use PDOException;

/**
 * Patient directory logic extracted from legacy PatientsController::index() and Patient model.
 */
final class PatientSearchService
{
    public const STATUSES = ['active', 'inactive', 'pending', 'archived'];

    private const EMAIL_PATTERN = '/^[a-z0-9._-]+@[a-z0-9.-]+\.[a-z]{2,6}$/i'; // legacy eregi() pattern
    private const PHONE_PATTERN = '/^\+?[0-9\-]{7,18}$/';                     // legacy ereg() pattern

    public function __construct(
        private readonly PatientRepositoryInterface $patients,
        private readonly ?Logger $logger = null,
    ) {
    }

    /**
     * MED-101: '' and '0' (legacy bookmarks) both mean "all statuses".
     *
     * @return array{patients: list<array<string, mixed>>, total: int, active_count: int, pending_count: int}
     */
    public function search(int $tenantId, string $keyword = '', string $status = ''): array
    {
        self::assertTenant($tenantId);

        $keyword = trim($keyword);
        $status  = trim($status);
        $filter  = ($status === '' || $status === '0') ? null : $status;

        $patients = [];
        $active   = 0;
        $pending  = 0;
        foreach ($this->patients->searchByTenant($tenantId, $keyword, $filter) as $patient) {
            $patient['full_name'] = trim((string) ($patient['first_name'] ?? '') . ' ' . (string) ($patient['last_name'] ?? ''));
            $patients[] = $patient;

            if (($patient['status'] ?? '') === 'active') {
                $active++;
            } elseif (($patient['status'] ?? '') === 'pending') {
                $pending++;
            }
        }

        return [
            'patients'      => $patients,
            'total'         => count($patients),
            'active_count'  => $active,
            'pending_count' => $pending,
        ];
    }

    /**
     * Replaces Patient::createPatientForTenant(). Throws InvalidArgumentException with a user-safe message.
     *
     * @param array<string, string> $input raw form fields
     */
    public function create(int $tenantId, array $input): int
    {
        self::assertTenant($tenantId);

        $field = static fn (string $key): string => trim($input[$key] ?? '');
        $nullable = static function (string $key) use ($field): ?string {
            $value = $field($key);

            return $value === '' ? null : $value;
        };

        $mrn       = $field('mrn');
        $firstName = $field('first_name');
        $lastName  = $field('last_name');
        if ($mrn === '' || $firstName === '' || $lastName === '') {
            throw new InvalidArgumentException('MRN, first name and last name are required.');
        }

        $email = $nullable('email');
        if ($email !== null && preg_match(self::EMAIL_PATTERN, $email) !== 1) {
            throw new InvalidArgumentException('Invalid email format');
        }

        $phone = $nullable('phone');
        if ($phone !== null && preg_match(self::PHONE_PATTERN, $phone) !== 1) {
            throw new InvalidArgumentException('Invalid phone format');
        }

        $dob = $nullable('dob');
        if ($dob !== null && !self::isValidDate($dob)) {
            throw new InvalidArgumentException('Date of birth must be YYYY-MM-DD.');
        }

        $gender = strtoupper($field('gender'));
        if (!in_array($gender, ['M', 'F', 'O'], true)) {
            $gender = 'O';
        }

        try {
            $id = $this->patients->createForTenant($tenantId, [
                'mrn'                 => $mrn,
                'first_name'          => $firstName,
                'last_name'           => $lastName,
                'dob'                 => $dob, // NULL instead of legacy '0000-00-00'
                'gender'              => $gender,
                'national_id'         => $nullable('national_id'),
                'phone'               => $phone,
                'email'               => $email,
                'address'             => $nullable('address'),
                'insurance_provider'  => $nullable('insurance_provider'),
                'insurance_policy_no' => $nullable('insurance_policy_no'),
            ]);
        } catch (PDOException $e) {
            if ((string) $e->getCode() === '23000') {
                throw new InvalidArgumentException('A patient with this MRN already exists in your clinic.', 0, $e);
            }
            throw $e;
        }

        // PII-safe: never log the submitted payload (national_id, address, ...).
        $this->logger?->info('Patient created', ['tenant_id' => $tenantId, 'patient_id' => $id]);

        return $id;
    }

    public static function assertTenant(int $tenantId): void
    {
        if ($tenantId <= 0) {
            throw new InvalidArgumentException('A valid tenant id is required.');
        }
    }

    public static function isValidDate(string $value): bool
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $date !== false && $date->format('Y-m-d') === $value;
    }
}
