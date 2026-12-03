<?php

declare(strict_types=1);

namespace MedCare\Repository;

use PDO;

/**
 * Replaces legacy app/Model/Patient.php (mysql_* + string-built SQL).
 *
 * MED-101: the keyword OR-group is parenthesised so it can never escape the tenant_id filter.
 */
final class PdoPatientRepository implements PatientRepositoryInterface
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function searchByTenant(int $tenantId, string $keyword = '', ?string $status = null): array
    {
        $sql = 'SELECT id, tenant_id, mrn, first_name, last_name, dob, gender, phone, email, insurance_provider, status'
             . ' FROM patients WHERE tenant_id = :tenant_id';
        $params = ['tenant_id' => $tenantId];

        if ($keyword !== '') {
            $sql .= ' AND (first_name LIKE :kw_first OR last_name LIKE :kw_last OR mrn = :kw_mrn)';
            $like = '%' . addcslashes($keyword, '%_\\') . '%';
            $params['kw_first'] = $like;
            $params['kw_last']  = $like;
            $params['kw_mrn']   = $keyword;
        }

        if ($status !== null) {
            $sql .= ' AND status = :status';
            $params['status'] = $status;
        }

        $sql .= ' ORDER BY last_name ASC, first_name ASC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        /** @var list<array<string, mixed>> $rows */
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return $rows;
    }

    public function findByIdForTenant(int $tenantId, int $patientId): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM patients WHERE id = :id AND tenant_id = :tenant_id LIMIT 1');
        $stmt->execute(['id' => $patientId, 'tenant_id' => $tenantId]);

        /** @var array<string, mixed>|false $row */
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $row;
    }

    public function createForTenant(int $tenantId, array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO patients (tenant_id, mrn, first_name, last_name, dob, gender, national_id, phone, email,'
            . ' address, insurance_provider, insurance_policy_no, status)'
            . ' VALUES (:tenant_id, :mrn, :first_name, :last_name, :dob, :gender, :national_id, :phone, :email,'
            . ' :address, :insurance_provider, :insurance_policy_no, \'active\')'
        );
        $stmt->execute(['tenant_id' => $tenantId] + $data);

        return (int) $this->pdo->lastInsertId();
    }
}
