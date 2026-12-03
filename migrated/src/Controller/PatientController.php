<?php

declare(strict_types=1);

namespace MedCare\Controller;

use InvalidArgumentException;
use MedCare\Http\Request;
use MedCare\Http\Response;
use MedCare\Security\CurrentUser;
use MedCare\Service\PatientSearchService;
use MedCare\View\View;

/**
 * Thin replacement for the legacy fat PatientsController::index().
 */
final class PatientController extends AbstractController
{
    private const CREATE_FIELDS = [
        'mrn', 'first_name', 'last_name', 'dob', 'gender', 'national_id', 'phone', 'email',
        'address', 'insurance_provider', 'insurance_policy_no',
    ];

    public function __construct(View $view, private readonly PatientSearchService $patients)
    {
        parent::__construct($view);
    }

    public function index(Request $request, CurrentUser $user): Response
    {
        $message = '';
        $isError = false;

        if ($request->isPost() && $request->post('action') === 'create_patient') {
            $input = [];
            foreach (self::CREATE_FIELDS as $field) {
                $input[$field] = $request->post($field);
            }

            try {
                $id      = $this->patients->create($user->tenantId, $input);
                $message = 'Patient created with ID #' . $id;
            } catch (InvalidArgumentException $e) {
                $message = 'Error: ' . $e->getMessage();
                $isError = true;
            }
        }

        $keyword = $request->query('q');
        $status  = $request->query('status');
        $result  = $this->patients->search($user->tenantId, $keyword, $status);

        return $this->render('patients/index', [
            'message'  => $message,
            'isError'  => $isError,
            'keyword'  => $keyword,
            'status'   => $status,
            'statuses' => PatientSearchService::STATUSES,
            'result'   => $result,
        ], 'Patients');
    }
}
