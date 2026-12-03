<?php

declare(strict_types=1);

namespace MedCare\Repository;

use PDO;

/**
 * Replaces the inline SQL in legacy app/Controller/AppointmentsController.php.
 */
final class PdoAppointmentRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /** @return list<array<string, mixed>> */
    public function listForTenant(int $tenantId, ?string $status = null): array
    {
        $sql = 'SELECT a.*, p.mrn, p.first_name, p.last_name, u.full_name AS doctor_name'
             . ' FROM appointments a'
             . ' JOIN patients p ON p.id = a.patient_id AND p.tenant_id = a.tenant_id'
             . ' JOIN users u ON u.id = a.doctor_id'
             . ' WHERE a.tenant_id = :tenant_id';
        $params = ['tenant_id' => $tenantId];

        if ($status !== null) {
            $sql .= ' AND a.status = :status';
            $params['status'] = $status;
        }
        $sql .= ' ORDER BY a.appointment_date DESC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        /** @var list<array<string, mixed>> $rows */
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return $rows;
    }

    /** @return list<array<string, mixed>> active doctors of the tenant (id, full_name) */
    public function doctorsForTenant(int $tenantId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT id, full_name FROM users WHERE tenant_id = :tenant_id AND role = 'doctor' AND is_active = 1"
            . ' ORDER BY full_name'
        );
        $stmt->execute(['tenant_id' => $tenantId]);

        /** @var list<array<string, mixed>> $rows */
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return $rows;
    }

    public function patientBelongsToTenant(int $tenantId, int $patientId): bool
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM patients WHERE id = :id AND tenant_id = :tenant_id LIMIT 1');
        $stmt->execute(['id' => $patientId, 'tenant_id' => $tenantId]);

        return $stmt->fetchColumn() !== false;
    }

    public function doctorBelongsToTenant(int $tenantId, int $doctorId): bool
    {
        $stmt = $this->pdo->prepare(
            "SELECT 1 FROM users WHERE id = :id AND tenant_id = :tenant_id AND role = 'doctor' AND is_active = 1 LIMIT 1"
        );
        $stmt->execute(['id' => $doctorId, 'tenant_id' => $tenantId]);

        return $stmt->fetchColumn() !== false;
    }

    /**
     * @param array{patient_id: int, doctor_id: int, appointment_date: string, visit_type: string,
     *              chief_complaint: string, consultation_fee: float} $data
     */
    public function create(int $tenantId, array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO appointments'
            . ' (tenant_id, patient_id, doctor_id, appointment_date, visit_type, status, chief_complaint, consultation_fee)'
            . " VALUES (:tenant_id, :patient_id, :doctor_id, :appointment_date, :visit_type, 'scheduled',"
            . ' :chief_complaint, :consultation_fee)'
        );
        $stmt->execute(['tenant_id' => $tenantId] + $data);

        return (int) $this->pdo->lastInsertId();
    }
}
