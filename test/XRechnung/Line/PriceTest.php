<?php

declare(strict_types=1);

namespace Test\XRechnung\Line;

use PHPUnit\Framework\Attributes\Test;
use XInvoice\XRechnung\Type\Amount;
use XInvoice\XRechnung\Line\Price;
use XInvoice\XRechnung\Type\Quantity;
use XInvoice\XRechnung\AllowanceCharge;
use XInvoice\XRechnung\Line\InvoiceLine;

class PriceTest extends LineTestCase
{

    private const string PRICE = '/*/cac:InvoiceLine/cac:Price';

    #[Test]
    public function writesPriceWithBaseQuantityAndDiscountInUblOrder() : void
    {
        $price = new Price(
            amount: new Amount('9.50', 'EUR'),
            baseQuantity: new Quantity('1', 'C62'),
            allowanceCharge: new AllowanceCharge(
                false,
                amount: new Amount('0.50', 'EUR'),
                baseAmount: new Amount('10.00', 'EUR'),
            ),
        );
        $xpath = $this->build(new InvoiceLine('1', price: $price));

        $this->assertSame(
            ['cbc:PriceAmount', 'cbc:BaseQuantity', 'cac:AllowanceCharge'],
            $this->childNames($xpath, self::PRICE)
        );
        $this->assertSame('9.50', $this->value($xpath, self::PRICE . '/cbc:PriceAmount'));
        $this->assertSame('EUR', $this->value($xpath, self::PRICE . '/cbc:PriceAmount/@currencyID'));
        $this->assertSame('C62', $this->value($xpath, self::PRICE . '/cbc:BaseQuantity/@unitCode'));
        $this->assertSame(
            ['cbc:ChargeIndicator', 'cbc:Amount', 'cbc:BaseAmount'],
            $this->childNames($xpath, self::PRICE . '/cac:AllowanceCharge')
        );
        $this->assertSame('false', $this->value($xpath, self::PRICE . '/cac:AllowanceCharge/cbc:ChargeIndicator'));
        $this->assertSame('10.00', $this->value($xpath, self::PRICE . '/cac:AllowanceCharge/cbc:BaseAmount'));
    }

    #[Test]
    public function writesOnlyPriceAmountByDefault() : void
    {
        $xpath = $this->build(new InvoiceLine('1', price: new Price(new Amount('16', 'EUR'))));

        $this->assertSame(['cbc:PriceAmount'], $this->childNames($xpath, self::PRICE));
    }

}
