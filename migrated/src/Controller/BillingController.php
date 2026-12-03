<?php

declare(strict_types=1);

namespace MedCare\Controller;

use InvalidArgumentException;
use MedCare\Http\Request;
use MedCare\Http\Response;
use MedCare\Security\CurrentUser;
use MedCare\Service\BillingService;
use MedCare\View\View;

final class BillingController extends AbstractController
{
    public function __construct(View $view, private readonly BillingService $billing)
    {
        parent::__construct($view);
    }

    public function index(Request $request, CurrentUser $user): Response
    {
        $notice  = '';
        $isError = false;
        $action  = $request->isPost() ? $request->post('action') : '';

        if ($action === 'record_payment') {
            try {
                $res = $this->billing->recordPayment(
                    $user->tenantId,
                    (int) $request->post('invoice_id'),
                    self::number($request->post('amount')),
                    $request->post('payment_method'),
                    $user->id,
                    $request->post('card_number'),
                    $request->clientIp()
                );
                $notice = 'Payment recorded (' . $res['reference_no'] . '). New status: ' . $res['status'];
            } catch (InvalidArgumentException $e) {
                $notice  = 'Payment error: ' . $e->getMessage();
                $isError = true;
            }
        }

        if ($action === 'preview_total') {
            $calc = $this->billing->previewTotal(
                self::number($request->post('subtotal')),
                self::number($request->post('discount_percent')),
                self::number($request->post('insurance_coverage'))
            );
            $notice = 'Preview Total Due: $' . number_format($calc['total_due'], 2)
                    . ' (Tax: $' . number_format($calc['tax_amount'], 2) . ')';
        }

        $status = $request->query('status');

        return $this->render('billing/index', [
            'notice'   => $notice,
            'isError'  => $isError,
            'status'   => $status,
            'statuses' => BillingService::STATUSES,
            'invoices' => $this->billing->listInvoices($user->tenantId, $status),
        ], 'Billing');
    }

    private static function number(string $value): float
    {
        return is_numeric($value) ? (float) $value : 0.0;
    }
}
