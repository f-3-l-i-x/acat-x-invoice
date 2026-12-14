<?php

declare(strict_types=1);

namespace Test\XRechnung\Tax;

use InvalidArgumentException;
use DOMXPath;
use DOMDocument;
use PHPUnit\Framework\TestCase;
use XInvoice\Mapping\XInvoiceRoot;
use XInvoice\Builder\DocumentBuilder;
use XInvoice\XRechnung\Type\Amount;
use XInvoice\XRechnung\Tax\TaxTotal;
use XInvoice\Mapping\XInvoiceNamespace;
use XInvoice\XRechnung\Tax\TaxSubtotal;
use XInvoice\XRechnung\Tax\TaxCategory;
use PHPUnit\Framework\Attributes\Test;
use XInvoice\XRechnung\Code\VatCategory;

class TaxTotalTest extends TestCase
{

    public const string UBL = 'urn:oasis:names:specification:ubl:schema:xsd:Invoice-2';
    public const string CAC = 'urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2';
    public const string CBC = 'urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2';

    /**
     * @param   list<TaxTotal>  $totals
     */
    private function build(array $totals) : DOMXPath
    {
        $root = new #[XInvoiceRoot(name: 'Invoice')]
            #[XInvoiceNamespace(uri: TaxTotalTest::UBL)]
            #[XInvoiceNamespace(uri: TaxTotalTest::CAC, prefix: 'cac')]
            #[XInvoiceNamespace(uri: TaxTotalTest::CBC, prefix: 'cbc')]
            class {
                public array $totals = [];
            };
        $root->totals = $totals;

        $document = new DOMDocument();
        $this->assertTrue($document->loadXML(new DocumentBuilder()->build($root)));
        $xpath = new DOMXPath($document);
        $xpath->registerNamespace('ubl', self::UBL);
        $xpath->registerNamespace('cac', self::CAC);
        $xpath->registerNamespace('cbc', self::CBC);

        return $xpath;
    }

    /**
     * @return list<string>
     */
    private function childNames(DOMXPath $xpath, string $query) : array
    {
        $names = [];
        foreach ($xpath->query($query . '/*') as $child) {
            $names[] = $child->nodeName;
        }

        return $names;
    }

    #[Test]
    public function writesTaxTotalWithBreakdownLikeTheReferenceInvoice() : void
    {
        $xpath = $this->build([
            new TaxTotal(new Amount('0.00', 'EUR'), [
                new TaxSubtotal(
                    new Amount('450.00', 'EUR'),
                    new Amount('0.00', 'EUR'),
                    new TaxCategory(VatCategory::Exempt, 0, 'VATEX-EU-O'),
                ),
            ]),
        ]);

        $this->assertSame(['cac:TaxTotal'], $this->childNames($xpath, '/ubl:Invoice'));
        $this->assertSame(['cbc:TaxAmount', 'cac:TaxSubtotal'], $this->childNames($xpath, '/ubl:Invoice/cac:TaxTotal'));
        $this->assertSame(
            ['cbc:TaxableAmount', 'cbc:TaxAmount', 'cac:TaxCategory'],
            $this->childNames($xpath, '/ubl:Invoice/cac:TaxTotal/cac:TaxSubtotal')
        );
        $this->assertSame(
            ['cbc:ID', 'cbc:Percent', 'cbc:TaxExemptionReasonCode', 'cac:TaxScheme'],
            $this->childNames($xpath, '/ubl:Invoice/cac:TaxTotal/cac:TaxSubtotal/cac:TaxCategory')
        );
        $this->assertSame('0.00', $xpath->evaluate('string(/ubl:Invoice/cac:TaxTotal/cbc:TaxAmount)'));
        $this->assertSame('EUR', $xpath->evaluate('string(/ubl:Invoice/cac:TaxTotal/cbc:TaxAmount/@currencyID)'));
        $this->assertSame('450.00', $xpath->evaluate('string(/ubl:Invoice/cac:TaxTotal/cac:TaxSubtotal/cbc:TaxableAmount)'));
        $this->assertSame('E', $xpath->evaluate('string(/ubl:Invoice/cac:TaxTotal/cac:TaxSubtotal/cac:TaxCategory/cbc:ID)'));
        $this->assertSame('VAT', $xpath->evaluate('string(/ubl:Invoice/cac:TaxTotal/cac:TaxSubtotal/cac:TaxCategory/cac:TaxScheme/cbc:ID)'));
    }

    #[Test]
    public function writesOneSubtotalPerCategoryAndATaxCurrencyTotal() : void
    {
        $xpath = $this->build([
            new TaxTotal(new Amount('26.60', 'EUR'), [
                new TaxSubtotal(new Amount('100.00', 'EUR'), new Amount('19.00', 'EUR'), new TaxCategory(VatCategory::Standard, 19)),
                new TaxSubtotal(new Amount('100.00', 'EUR'), new Amount('7.00', 'EUR'), new TaxCategory(VatCategory::Standard, 7)),
            ]),
            new TaxTotal(new Amount('113.65', 'PLN')),
        ]);

        $this->assertSame(['cac:TaxTotal', 'cac:TaxTotal'], $this->childNames($xpath, '/ubl:Invoice'));
        $this->assertSame(
            ['cbc:TaxAmount', 'cac:TaxSubtotal', 'cac:TaxSubtotal'],
            $this->childNames($xpath, '/ubl:Invoice/cac:TaxTotal[1]')
        );
        $this->assertSame('7', $xpath->evaluate('string(/ubl:Invoice/cac:TaxTotal[1]/cac:TaxSubtotal[2]/cac:TaxCategory/cbc:Percent)'));
        $this->assertSame(['cbc:TaxAmount'], $this->childNames($xpath, '/ubl:Invoice/cac:TaxTotal[2]'));
        $this->assertSame('PLN', $xpath->evaluate('string(/ubl:Invoice/cac:TaxTotal[2]/cbc:TaxAmount/@currencyID)'));
    }


    #[Test]
    public function rejectsASubtotalOfTheWrongType() : void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('$subtotals');

        new TaxTotal(new Amount('19.00', 'EUR'), [new TaxCategory(VatCategory::Standard, 19)]);
    }

}
