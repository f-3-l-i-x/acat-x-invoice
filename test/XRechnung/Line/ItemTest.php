<?php

declare(strict_types=1);

namespace Test\XRechnung\Line;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Test;
use XInvoice\XRechnung\Line\Item;
use XInvoice\XRechnung\Type\Identifier;
use XInvoice\XRechnung\Code\VatCategory;
use XInvoice\XRechnung\Line\InvoiceLine;
use XInvoice\XRechnung\Tax\TaxCategory;
use XInvoice\XRechnung\Line\ItemProperty;
use XInvoice\XRechnung\Line\ItemClassificationCode;

class ItemTest extends LineTestCase
{

    private const string ITEM = '/*/cac:InvoiceLine/cac:Item';

    private function fullItem() : Item
    {
        return new Item(
            description: 'A long description',
            name: 'Product',
            buyersItemId: 'B-1',
            sellersItemId: 'S-1',
            standardItemId: new Identifier('4012345678901', '0160'),
            originCountry: 'DE',
            classifications: [
                new ItemClassificationCode('12345678', 'STI', '2024'),
                new ItemClassificationCode('0815', 'IB'),
            ],
            classifiedTaxCategory: new TaxCategory(VatCategory::Exempt, 0, 'VATEX-EU-132', 'Exempt'),
            properties: [new ItemProperty('Colour', 'Red'), new ItemProperty('Size', 'XL')],
        );
    }

    #[Test]
    public function writesAllMembersInUblOrder() : void
    {
        $xpath = $this->build(new InvoiceLine('1', item: $this->fullItem()));

        $this->assertSame(
            ['cbc:Description', 'cbc:Name', 'cac:BuyersItemIdentification', 'cac:SellersItemIdentification',
             'cac:StandardItemIdentification', 'cac:OriginCountry', 'cac:CommodityClassification',
             'cac:CommodityClassification', 'cac:ClassifiedTaxCategory', 'cac:AdditionalItemProperty',
             'cac:AdditionalItemProperty'],
            $this->childNames($xpath, self::ITEM)
        );
        $this->assertSame('B-1', $this->value($xpath, self::ITEM . '/cac:BuyersItemIdentification/cbc:ID'));
        $this->assertSame('S-1', $this->value($xpath, self::ITEM . '/cac:SellersItemIdentification/cbc:ID'));
        $this->assertSame('DE', $this->value($xpath, self::ITEM . '/cac:OriginCountry/cbc:IdentificationCode'));
    }

    #[Test]
    public function writesStandardIdentifierWithScheme() : void
    {
        $xpath = $this->build(new InvoiceLine('1', item: $this->fullItem()));
        $id = self::ITEM . '/cac:StandardItemIdentification/cbc:ID';

        $this->assertSame('4012345678901', $this->value($xpath, $id));
        $this->assertSame('0160', $this->value($xpath, "$id/@schemeID"));
    }

    #[Test]
    public function writesEachClassificationInItsOwnCommodityClassification() : void
    {
        $xpath = $this->build(new InvoiceLine('1', item: $this->fullItem()));
        $first = self::ITEM . '/cac:CommodityClassification[1]';
        $second = self::ITEM . '/cac:CommodityClassification[2]';

        $this->assertSame(['cbc:ItemClassificationCode'], $this->childNames($xpath, $first));
        $this->assertSame('12345678', $this->value($xpath, "$first/cbc:ItemClassificationCode"));
        $this->assertSame('STI', $this->value($xpath, "$first/cbc:ItemClassificationCode/@listID"));
        $this->assertSame('2024', $this->value($xpath, "$first/cbc:ItemClassificationCode/@listVersionID"));
        $this->assertSame(['cbc:ItemClassificationCode'], $this->childNames($xpath, $second));
        $this->assertSame('IB', $this->value($xpath, "$second/cbc:ItemClassificationCode/@listID"));
        $this->assertSame(0.0, $xpath->evaluate("count($second/cbc:ItemClassificationCode/@listVersionID)"));
    }

    #[Test]
    public function writesClassifiedTaxCategory() : void
    {
        $xpath = $this->build(new InvoiceLine('1', item: $this->fullItem()));
        $category = self::ITEM . '/cac:ClassifiedTaxCategory';

        // The exemption reason of the TaxCategory belongs to the VAT breakdown only (UBL-CR-600, UBL-CR-601).
        $this->assertSame(['cbc:ID', 'cbc:Percent', 'cac:TaxScheme'], $this->childNames($xpath, $category));
        $this->assertSame('0', $this->value($xpath, "$category/cbc:Percent"));
        $this->assertSame('E', $this->value($xpath, "$category/cbc:ID"));
        $this->assertSame('VAT', $this->value($xpath, "$category/cac:TaxScheme/cbc:ID"));
    }

    #[Test]
    public function writesEachAttributeAsAdditionalItemProperty() : void
    {
        $xpath = $this->build(new InvoiceLine('1', item: $this->fullItem()));
        $second = self::ITEM . '/cac:AdditionalItemProperty[2]';

        $this->assertSame(['cbc:Name', 'cbc:Value'], $this->childNames($xpath, $second));
        $this->assertSame('Size', $this->value($xpath, "$second/cbc:Name"));
        $this->assertSame('XL', $this->value($xpath, "$second/cbc:Value"));
    }


    #[Test]
    public function rejectsAClassificationOfTheWrongType() : void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('$classifications');

        new Item(name: 'Product', classifications: ['12345678']);
    }

    #[Test]
    public function rejectsAPropertyOfTheWrongType() : void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('$properties');

        new Item(name: 'Product', properties: [new ItemClassificationCode('12345678', 'STI')]);
    }

}
