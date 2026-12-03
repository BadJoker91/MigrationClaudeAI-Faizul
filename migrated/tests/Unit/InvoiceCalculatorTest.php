<?php

declare(strict_types=1);

namespace MedCare\Tests\Unit;

use MedCare\Service\InvoiceCalculator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Characterisation tests: pin the CURRENT legacy calculate_invoice_total() maths (TAX_RATE 0.09).
 * Tax is applied before insurance and totals are not clamped - open MED-103 questions for Finance.
 */
final class InvoiceCalculatorTest extends TestCase
{
    /** @return array<string, array{float, float, float, float, float, float}> */
    public static function cases(): array
    {
        // subtotal, discount %, insurance, expected discount_amount, expected tax, expected total_due
        return [
            'standard'                       => [100.00, 0.0, 0.0, 0.00, 9.00, 109.00],
            'discounted + insured (INV-0001)' => [80.00, 10.0, 20.0, 8.00, 6.48, 58.48], // seed row shows 56.68 (MED-103)
            'insurance covered (INV-0002)'    => [60.00, 0.0, 30.0, 0.00, 5.40, 35.40],  // seed row shows 32.70 (MED-103)
            'discount only (INV-0003)'        => [95.00, 5.0, 0.0, 4.75, 8.12, 98.37],   // matches seed
            'over-insured goes negative'      => [50.00, 0.0, 100.0, 0.00, 4.50, -45.50],
        ];
    }

    #[DataProvider('cases')]
    public function testMatchesLegacyOutput(
        float $subtotal,
        float $discount,
        float $insurance,
        float $expectedDiscount,
        float $expectedTax,
        float $expectedTotal,
    ): void {
        $result = InvoiceCalculator::calculate($subtotal, $discount, $insurance);

        self::assertEqualsWithDelta($subtotal, $result['subtotal'], 0.00001);
        self::assertEqualsWithDelta($expectedDiscount, $result['discount_amount'], 0.00001);
        self::assertEqualsWithDelta($insurance, $result['insurance_coverage'], 0.00001);
        self::assertEqualsWithDelta($expectedTax, $result['tax_amount'], 0.00001);
        self::assertEqualsWithDelta($expectedTotal, $result['total_due'], 0.00001);
    }

    public function testRequiredSubtotalComesFirst(): void
    {
        // Legacy signature was ($discount_percent = 0, $subtotal, ...) - deprecated in PHP 8.0.
        $result = InvoiceCalculator::calculate(200.0);

        self::assertEqualsWithDelta(218.00, $result['total_due'], 0.00001);
    }
}
