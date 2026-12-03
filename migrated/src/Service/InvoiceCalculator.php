<?php

declare(strict_types=1);

namespace MedCare\Service;

use MedCare\Config\App;

/**
 * Port of legacy calculate_invoice_total($discount_percent = 0, $subtotal, ...).
 *
 * PHP 8 fix: required $subtotal now comes first (optional-before-required is deprecated).
 * The maths is deliberately UNCHANGED: tax is applied before insurance is deducted and a
 * negative total_due is not clamped. Both are open MED-103 questions that need Finance sign-off.
 */
final class InvoiceCalculator
{
    /**
     * @return array{subtotal: float, discount_amount: float, insurance_coverage: float, tax_amount: float, total_due: float}
     */
    public static function calculate(
        float $subtotal,
        float $discountPercent = 0.0,
        float $insuranceCoverage = 0.0,
        float $taxRate = App::TAX_RATE,
    ): array {
        $discountAmount = $subtotal * ($discountPercent / 100);
        $afterDiscount  = $subtotal - $discountAmount;
        $taxAmount      = round($afterDiscount * $taxRate, 2);
        $totalDue       = round($afterDiscount - $insuranceCoverage + $taxAmount, 2);

        return [
            'subtotal'           => round($subtotal, 2),
            'discount_amount'    => round($discountAmount, 2),
            'insurance_coverage' => round($insuranceCoverage, 2),
            'tax_amount'         => $taxAmount,
            'total_due'          => $totalDue,
        ];
    }
}
