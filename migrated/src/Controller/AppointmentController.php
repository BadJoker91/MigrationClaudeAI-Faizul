<?php

declare(strict_types=1);

namespace MedCare\Controller;

use InvalidArgumentException;
use MedCare\Http\Request;
use MedCare\Http\Response;
use MedCare\Security\CurrentUser;
use MedCare\Service\AppointmentService;
use MedCare\Service\PatientSearchService;
use MedCare\View\View;

final class AppointmentController extends AbstractController
{
    private const SCHEDULE_FIELDS = [
        'patient_id', 'doctor_id', 'appointment_date', 'visit_type', 'chief_complaint', 'consultation_fee',
    ];

    public function __construct(
        View $view,
        private readonly AppointmentService $appointments,
        private readonly PatientSearchService $patients,
    ) {
        parent::__construct($view);
    }

    public function index(Request $request, CurrentUser $user): Response
    {
        $notice  = '';
        $isError = false;

        if ($request->isPost() && $request->post('action') === 'schedule') {
            $input = [];
            foreach (self::SCHEDULE_FIELDS as $field) {
                $input[$field] = $request->post($field);
            }

            try {
                $this->appointments->schedule($user->tenantId, $input);
                $notice = 'Appointment scheduled.';
            } catch (InvalidArgumentException $e) {
                $notice  = 'Could not schedule appointment: ' . $e->getMessage();
                $isError = true;
            }
        }

        $filterStatus = $request->query('status');

        return $this->render('appointments/index', [
            'notice'       => $notice,
            'isError'      => $isError,
            'filterStatus' => $filterStatus,
            'statuses'     => AppointmentService::STATUSES,
            'visitTypes'   => AppointmentService::VISIT_TYPES,
            'appointments' => $this->appointments->list($user->tenantId, $filterStatus),
            'patients'     => $this->patients->search($user->tenantId)['patients'],
            'doctors'      => $this->appointments->doctors($user->tenantId),
        ], 'Appointments');
    }
}
