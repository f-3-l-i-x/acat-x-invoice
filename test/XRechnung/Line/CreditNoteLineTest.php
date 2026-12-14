<?php

declare(strict_types=1);

namespace Test\XRechnung\Line;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Test;
use XInvoice\XRechnung\Type\Amount;
use XInvoice\XRechnung\Line\Item;
use XInvoice\XRechnung\Line\Price;
use XInvoice\XRechnung\Type\Quantity;
use XInvoice\XRechnung\AllowanceCharge;
use XInvoice\XRechnung\Code\VatCategory;
use XInvoice\XRechnung\Tax\TaxCategory;
use XInvoice\XRechnung\Line\CreditNoteLine;
use XInvoice\XRechnung\Line\ObjectIdentifier;

class CreditNoteLineTest extends LineTestCase
{

    #[Test]
    public function writesCreditNoteElementNamesInUblOrder() : void
    {
        $line = new CreditNoteLine(
            id: '1',
            note: 'Returned goods',
            quantity: new Quantity('2', 'C62'),
            lineExtensionAmount: new Amount('20.00', 'EUR'),
            accountingCost: 'KST-4711',
            orderLineReference: '7',
            objectIdentifier: new ObjectIdentifier('AB-123'),
            allowanceCharges: [new AllowanceCharge(true, 'ABK', amount: new Amount('1.00', 'EUR'))],
            item: new Item(name: 'Product', classifiedTaxCategory: new TaxCategory(VatCategory::Standard, 19)),
            price: new Price(new Amount('9.50', 'EUR')),
        );
        $xpath = $this->build($line);

        $this->assertSame(0.0, $xpath->evaluate('count(/*/cac:InvoiceLine)'));
        $this->assertSame(
            ['cbc:ID', 'cbc:Note', 'cbc:CreditedQuantity', 'cbc:LineExtensionAmount', 'cbc:AccountingCost',
             'cac:OrderLineReference', 'cac:DocumentReference', 'cac:AllowanceCharge', 'cac:Item', 'cac:Price'],
            $this->childNames($xpath, '/*/cac:CreditNoteLine')
        );
        $this->assertSame('2', $this->value($xpath, '/*/cac:CreditNoteLine/cbc:CreditedQuantity'));
        $this->assertSame('C62', $this->value($xpath, '/*/cac:CreditNoteLine/cbc:CreditedQuantity/@unitCode'));
    }


    #[Test]
    public function rejectsAnAllowanceChargeOfTheWrongType() : void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('$allowanceCharges');

        new CreditNoteLine('1', allowanceCharges: [new Amount('1.00', 'EUR')]);
    }

}
