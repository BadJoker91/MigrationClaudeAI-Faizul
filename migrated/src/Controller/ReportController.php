<?php

declare(strict_types=1);

namespace MedCare\Controller;

use InvalidArgumentException;
use MedCare\Http\Request;
use MedCare\Http\Response;
use MedCare\Security\CurrentUser;
use MedCare\Service\RevenueReportService;
use MedCare\View\View;

final class ReportController extends AbstractController
{
    public function __construct(View $view, private readonly RevenueReportService $reports)
    {
        parent::__construct($view);
    }

    public function index(Request $request, CurrentUser $user): Response
    {
        $from  = $request->query('from');
        $to    = $request->query('to');
        $error = '';

        try {
            $report = $this->reports->buildDoctorSummary($user->tenantId, $from, $to);
        } catch (InvalidArgumentException $e) {
            $error  = $e->getMessage();
            $report = ['doctors' => [], 'grand_total' => 0.0, 'collected_total' => 0.0, 'outstanding_total' => 0.0];
        }

        if ($error === '' && $request->query('export') === 'csv') {
            return Response::csv($this->reports->renderCsv($report['doctors']), 'clinic_report.csv');
        }

        return $this->render('reports/index', [
            'from'   => $from,
            'to'     => $to,
            'error'  => $error,
            'report' => $report,
        ], 'Reports');
    }
}
