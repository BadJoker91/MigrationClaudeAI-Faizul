<?php

declare(strict_types=1);

namespace MedCare\Service;

use DateTimeImmutable;
use InvalidArgumentException;
use MedCare\Repository\PdoAppointmentRepository;
use MedCare\Support\Logger;

/**
 * Logic from legacy AppointmentsController::index().
 * MED-102 security fix: patient and doctor must belong to the caller's tenant.
 * (MED-102's open business questions - fee summary rules, doctor visibility - are NOT decided here.)
 */
final class AppointmentService
{
    public const STATUSES    = ['scheduled', 'completed', 'cancelled', 'no_show'];
    public const VISIT_TYPES = ['consultation', 'follow_up', 'lab_review', 'vaccination'];

    public function __construct(
        private readonly PdoAppointmentRepository $appointments,
        private readonly ?Logger $logger = null,
    ) {
    }

    /** @return list<array<string, mixed>> */
    public function list(int $tenantId, string $status = ''): array
    {
        PatientSearchService::assertTenant($tenantId);

        return $this->appointments->listForTenant($tenantId, $status === '' ? null : $status);
    }

    /** @return list<array<string, mixed>> */
    public function doctors(int $tenantId): array
    {
        return $this->appointments->doctorsForTenant($tenantId);
    }

    /** @param array<string, string> $input raw form fields */
    public function schedule(int $tenantId, array $input): int
    {
        PatientSearchService::assertTenant($tenantId);

        $patientId = (int) ($input['patient_id'] ?? 0);
        $doctorId  = (int) ($input['doctor_id'] ?? 0);
        if ($patientId <= 0 || !$this->appointments->patientBelongsToTenant($tenantId, $patientId)) {
            throw new InvalidArgumentException('Unknown patient for this clinic.');
        }
        if ($doctorId <= 0 || !$this->appointments->doctorBelongsToTenant($tenantId, $doctorId)) {
            throw new InvalidArgumentException('Unknown doctor for this clinic.');
        }

        $date = self::parseDateTime(trim($input['appointment_date'] ?? ''));
        if ($date === null) {
            throw new InvalidArgumentException('Appointment date must be a valid date and time.');
        }

        $visitType = trim($input['visit_type'] ?? '');
        if (!in_array($visitType, self::VISIT_TYPES, true)) {
            throw new InvalidArgumentException('Unknown visit type.');
        }

        $feeRaw = trim($input['consultation_fee'] ?? '0');
        if ($feeRaw === '') {
            $feeRaw = '0';
        }
        if (!is_numeric($feeRaw) || (float) $feeRaw < 0) {
            throw new InvalidArgumentException('Consultation fee must be a positive number.');
        }

        $id = $this->appointments->create($tenantId, [
            'patient_id'       => $patientId,
            'doctor_id'        => $doctorId,
            'appointment_date' => $date,
            'visit_type'       => $visitType,
            'chief_complaint'  => mb_substr(trim($input['chief_complaint'] ?? ''), 0, 255),
            'consultation_fee' => round((float) $feeRaw, 2),
        ]);

        $this->logger?->info('Appointment scheduled', ['tenant_id' => $tenantId, 'appointment_id' => $id]);

        return $id;
    }

    /** Accepts HTML datetime-local (Y-m-d\TH:i) and Y-m-d H:i[:s]; returns Y-m-d H:i:s. */
    public static function parseDateTime(string $value): ?string
    {
        foreach (['!Y-m-d\TH:i', '!Y-m-d\TH:i:s', '!Y-m-d H:i', '!Y-m-d H:i:s'] as $format) {
            $date = DateTimeImmutable::createFromFormat($format, $value);
            $errors = DateTimeImmutable::getLastErrors();
            if ($date !== false && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))) {
                return $date->format('Y-m-d H:i:s');
            }
        }

        return null;
    }
}
