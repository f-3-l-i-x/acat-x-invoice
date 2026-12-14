<?php

declare(strict_types=1);

namespace Test\XRechnung;

use InvalidArgumentException;
use XInvoice\XRechnung\Line\Item;
use XInvoice\XRechnung\Line\Price;
use XInvoice\XRechnung\Type\Amount;
use PHPUnit\Framework\Attributes\Test;
use Test\XRechnung\Line\LineTestCase;
use XInvoice\XRechnung\AllowanceCharge;
use XInvoice\XRechnung\Code\VatCategory;
use XInvoice\XRechnung\Line\InvoiceLine;
use XInvoice\XRechnung\Tax\TaxCategory;
use XInvoice\XRechnung\Line\CreditNoteLine;
use XInvoice\XRechnung\Tax\TaxCategoryRate;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Allowances and charges at document level, line level and as price discount, and the line VAT category.
 */
class AllowanceChargeTest extends LineTestCase
{

    #[Test]
    public function reducesTheTaxCategoryToCategoryAndRate() : void
    {
        $charge = new AllowanceCharge(
            chargeIndicator: true,
            reason: 'Fracht',
            amount: new Amount('15.00', 'EUR'),
            taxCategory: new TaxCategory(VatCategory::Exempt, '0', 'VATEX-EU-132-1I', 'Bildungsleistung'),
        );
        $xpath = $this->build($charge);

        $this->assertInstanceOf(TaxCategoryRate::class, $charge->taxCategory);
        $this->assertSame(
            ['cbc:ID', 'cbc:Percent', 'cac:TaxScheme'],
            $this->childNames($xpath, '/*/cac:AllowanceCharge/cac:TaxCategory')
        );
        $this->assertSame('E', $this->value($xpath, '/*/cac:AllowanceCharge/cac:TaxCategory/cbc:ID'));
    }

    #[Test]
    public function writesTheMembersInUblOrder() : void
    {
        $xpath = $this->build(new AllowanceCharge(
            chargeIndicator: false,
            reasonCode: '95',
            reason: 'Rabatt',
            multiplier: '10',
            amount: new Amount('10.00', 'EUR'),
            baseAmount: new Amount('100.00', 'EUR'),
            taxCategory: new TaxCategoryRate(VatCategory::Standard, '19'),
        ));

        $this->assertSame(
            ['cbc:ChargeIndicator', 'cbc:AllowanceChargeReasonCode', 'cbc:AllowanceChargeReason',
             'cbc:MultiplierFactorNumeric', 'cbc:Amount', 'cbc:BaseAmount', 'cac:TaxCategory'],
            $this->childNames($xpath, '/*/cac:AllowanceCharge')
        );
    }

    #[Test]
    public function rejectsAMissingAmount() : void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('$amount');

        new AllowanceCharge(false, '95', 'Rabatt');
    }

    #[Test]
    public function reducesTheLineTaxCategoryToCategoryAndRate() : void
    {
        $item = new Item(name: 'Kurs', classifiedTaxCategory: new TaxCategory(VatCategory::Exempt, '0', 'VATEX-EU-132-1I'));

        $this->assertInstanceOf(TaxCategoryRate::class, $item->classifiedTaxCategory);
        $this->assertSame('0', $item->classifiedTaxCategory->percent);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function lineClasses() : iterable
    {
        yield 'invoice line' => [InvoiceLine::class];
        yield 'credit note line' => [CreditNoteLine::class];
    }

    #[Test]
    #[DataProvider('lineClasses')]
    public function rejectsATaxCategoryOnALineAllowance(string $lineClass) : void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('UBL-CR-558');

        new $lineClass('1', allowanceCharges: [new AllowanceCharge(
            chargeIndicator: false,
            amount: new Amount('1.00', 'EUR'),
            taxCategory: new TaxCategoryRate(VatCategory::Standard, '19'),
        )]);
    }

    #[Test]
    public function rejectsAChargeAsPriceDiscount() : void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('must be an allowance');

        new Price(new Amount('9.50', 'EUR'), allowanceCharge: new AllowanceCharge(true, amount: new Amount('0.50', 'EUR')));
    }

    #[Test]
    public function rejectsReasonMultiplierAndTaxCategoryOnAPriceDiscount() : void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('not reason, multiplier, taxCategory');

        new Price(new Amount('9.50', 'EUR'), allowanceCharge: new AllowanceCharge(
            chargeIndicator: false,
            reason: 'Rabatt',
            multiplier: '5',
            amount: new Amount('0.50', 'EUR'),
            taxCategory: new TaxCategoryRate(VatCategory::Standard, '19'),
        ));
    }

}
