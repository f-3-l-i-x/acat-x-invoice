<?php

declare(strict_types=1);

namespace Test\XRechnung\Line;

use InvalidArgumentException;
use DOMDocument;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\Test;
use XInvoice\XRechnung\Type\Amount;
use XInvoice\XRechnung\Type\Period;
use XInvoice\XRechnung\Line\Item;
use XInvoice\XRechnung\Line\Price;
use XInvoice\XRechnung\Type\Quantity;
use XInvoice\XRechnung\AllowanceCharge;
use XInvoice\XRechnung\Code\VatCategory;
use XInvoice\XRechnung\Line\InvoiceLine;
use XInvoice\XRechnung\Tax\TaxCategory;
use XInvoice\XRechnung\Line\ObjectIdentifier;

class InvoiceLineTest extends LineTestCase
{

    private function fullLine() : InvoiceLine
    {
        return new InvoiceLine(
            id: '1',
            note: 'Line note',
            quantity: new Quantity('10', 'C62'),
            lineExtensionAmount: new Amount('95.00', 'EUR'),
            accountingCost: 'KST-4711',
            invoicePeriod: new Period(new DateTimeImmutable('2025-01-01'), new DateTimeImmutable('2025-01-31')),
            orderLineReference: '3',
            objectIdentifier: new ObjectIdentifier('AB-123', 'ABZ'),
            allowanceCharges: [
                new AllowanceCharge(false, '95', 'Discount', amount: new Amount('10.00', 'EUR')),
                new AllowanceCharge(true, 'ABK', 'Freight', amount: new Amount('5.00', 'EUR')),
            ],
            item: new Item(name: 'Product', classifiedTaxCategory: new TaxCategory(VatCategory::Standard, 19)),
            price: new Price(new Amount('10.00', 'EUR')),
        );
    }

    #[Test]
    public function writesAllMembersInUblOrder() : void
    {
        $xpath = $this->build($this->fullLine());

        $this->assertSame(1.0, $xpath->evaluate('count(/*/cac:InvoiceLine)'));
        $this->assertSame(
            ['cbc:ID', 'cbc:Note', 'cbc:InvoicedQuantity', 'cbc:LineExtensionAmount', 'cbc:AccountingCost',
             'cac:InvoicePeriod', 'cac:OrderLineReference', 'cac:DocumentReference', 'cac:AllowanceCharge',
             'cac:AllowanceCharge', 'cac:Item', 'cac:Price'],
            $this->childNames($xpath, '/*/cac:InvoiceLine')
        );
    }

    #[Test]
    public function writesQuantityAmountsAndPeriod() : void
    {
        $xpath = $this->build($this->fullLine());
        $line = '/*/cac:InvoiceLine';

        $this->assertSame('10', $this->value($xpath, "$line/cbc:InvoicedQuantity"));
        $this->assertSame('C62', $this->value($xpath, "$line/cbc:InvoicedQuantity/@unitCode"));
        $this->assertSame('95.00', $this->value($xpath, "$line/cbc:LineExtensionAmount"));
        $this->assertSame('EUR', $this->value($xpath, "$line/cbc:LineExtensionAmount/@currencyID"));
        $this->assertSame(['cbc:StartDate', 'cbc:EndDate'], $this->childNames($xpath, "$line/cac:InvoicePeriod"));
        $this->assertSame('2025-01-31', $this->value($xpath, "$line/cac:InvoicePeriod/cbc:EndDate"));
        $this->assertSame('3', $this->value($xpath, "$line/cac:OrderLineReference/cbc:LineID"));
    }

    #[Test]
    public function writesObjectIdentifierWithSchemeAndTypeCode130() : void
    {
        $xpath = $this->build($this->fullLine());
        $reference = '/*/cac:InvoiceLine/cac:DocumentReference';

        $this->assertSame(['cbc:ID', 'cbc:DocumentTypeCode'], $this->childNames($xpath, $reference));
        $this->assertSame('AB-123', $this->value($xpath, "$reference/cbc:ID"));
        $this->assertSame('ABZ', $this->value($xpath, "$reference/cbc:ID/@schemeID"));
        $this->assertSame('130', $this->value($xpath, "$reference/cbc:DocumentTypeCode"));
    }

    #[Test]
    public function writesObjectIdentifierWithoutScheme() : void
    {
        $xpath = $this->build(new InvoiceLine('1', objectIdentifier: new ObjectIdentifier('AB-123')));

        $this->assertSame(0.0, $xpath->evaluate('count(/*/cac:InvoiceLine/cac:DocumentReference/cbc:ID/@schemeID)'));
        $this->assertSame('130', $this->value($xpath, '/*/cac:InvoiceLine/cac:DocumentReference/cbc:DocumentTypeCode'));
    }

    #[Test]
    public function writesLineAllowancesAndChargesWithoutTaxCategory() : void
    {
        $xpath = $this->build($this->fullLine());
        $first = '/*/cac:InvoiceLine/cac:AllowanceCharge[1]';

        $this->assertSame(
            ['cbc:ChargeIndicator', 'cbc:AllowanceChargeReasonCode', 'cbc:AllowanceChargeReason', 'cbc:Amount'],
            $this->childNames($xpath, $first)
        );
        $this->assertSame('false', $this->value($xpath, "$first/cbc:ChargeIndicator"));
        $this->assertSame('true', $this->value($xpath, '/*/cac:InvoiceLine/cac:AllowanceCharge[2]/cbc:ChargeIndicator'));
    }

    #[Test]
    public function leavesOutOptionalMembers() : void
    {
        $line = new InvoiceLine(
            id: '1',
            quantity: new Quantity('1', 'XPP'),
            lineExtensionAmount: new Amount('29.95', 'EUR'),
            item: new Item(name: 'Produkt 1', classifiedTaxCategory: new TaxCategory(VatCategory::Standard, 19)),
            price: new Price(new Amount('29.95', 'EUR')),
        );
        $xpath = $this->build($line);

        $this->assertSame(
            ['cbc:ID', 'cbc:InvoicedQuantity', 'cbc:LineExtensionAmount', 'cac:Item', 'cac:Price'],
            $this->childNames($xpath, '/*/cac:InvoiceLine')
        );
    }

    #[Test]
    public function matchesLineOfReferenceInvoice() : void
    {
        $line = new InvoiceLine(
            id: '1',
            quantity: new Quantity('1', 'XPP'),
            lineExtensionAmount: new Amount('29.95', 'EUR'),
            item: new Item(name: 'Produkt 1', classifiedTaxCategory: new TaxCategory(VatCategory::Standard, 19)),
            price: new Price(new Amount('29.95', 'EUR')),
        );
        $built = $this->build($line)->query('/*/cac:InvoiceLine')->item(0);

        $expected = new DOMDocument();
        $expected->preserveWhiteSpace = false;
        $expected->load(__DIR__ . '/../../resources/02.05a-INVOICE_ubl.xml');
        $reference = $this->xpath($expected)->query('/*/cac:InvoiceLine[1]')->item(0);

        $this->assertSame($reference->C14N(true), $built->C14N(true));
    }


    #[Test]
    public function rejectsAnAllowanceChargeOfTheWrongType() : void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('$allowanceCharges');

        new InvoiceLine('1', allowanceCharges: [new Amount('1.00', 'EUR')]);
    }

}
