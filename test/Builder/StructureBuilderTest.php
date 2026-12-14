<?php

namespace Test\Builder;

use DOMXPath;
use DOMDocument;
use Test\Document\Invoice;
use Test\Document\Customer;
use Test\Document\InvoiceLine;
use PHPUnit\Framework\TestCase;
use XInvoice\Builder\XMLBuilder;
use Test\Document\InvoicePeriod;
use PHPUnit\Framework\Attributes\Test;
use XInvoice\Builder\Tree\TreeBuilder;
use XInvoice\Builder\Tree\NodeBuilder;

class StructureBuilderTest extends TestCase
{
    #[Test]
    public function testBuild() : void {

        $invoiceLine = new InvoiceLine('1234', '1', 'EUR');

        $invoicePeriod = new InvoicePeriod('2022-01-01', '2022-01-31');
        $invoice = new Invoice('12234', '2022-01-01', new Customer('12355', '455', 'Test GmbH', 'hure', 'party'));
        $invoice->invoicePeriod = $invoicePeriod;
        $invoice->invoiceLines[] = $invoiceLine;
        $invoice->invoiceLines[] = $invoiceLine;
        $invoice->invoiceLines[] = 'foo';

        $tree = new TreeBuilder()->build($invoice);
        $node = new NodeBuilder()->build($tree);
        $xml = new XMLBuilder()->write($node);

        $document = new DOMDocument();
        $this->assertTrue($document->loadXML($xml));
        $xpath = new DOMXPath($document);
        $xpath->registerNamespace('inv', 'urn:oasis:names:specification:ubl:schema:xsd:Invoice-2');
        $xpath->registerNamespace('cbc', 'urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2');
        $xpath->registerNamespace('cac', 'urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2');

        $this->assertSame(
            'urn:cen.eu:en16931:2017#compliant#urn:xeinkauf.de:kosit:xrechnung_3.0',
            $xpath->evaluate('string(/inv:Invoice/cbc:CustomizationID)')
        );
        $this->assertSame('380', $xpath->evaluate('string(/inv:Invoice/cbc:InvoiceTypeCode)'));
        $this->assertSame('455', $xpath->evaluate('string(//cac:AccountingCustomerParty/cac:Party/cbc:EndpointID/@schemeID)'));
        $this->assertSame('party', $xpath->evaluate('string(//cac:AccountingCustomerParty/cac:Party/@schemeID)'));
        $this->assertSame('Test GmbH', $xpath->evaluate('string(//cac:Party/cbc:EndpointID/@hure)'));
        $this->assertSame('hure', $xpath->evaluate('string(//cac:Party/cac:PartyName/cbc:Name)'));
        $this->assertSame(1.0, $xpath->evaluate('count(//cac:AccountingCustomerParty/cac:Party)'));
        $this->assertSame('2022-01-31', $xpath->evaluate('string(/inv:Invoice/cac:InvoicePeriod/cbc:EndDate)'));
        $this->assertSame(2.0, $xpath->evaluate('count(/inv:Invoice/cac:InvoiceLine)'));
        $this->assertSame('EUR', $xpath->evaluate('string(/inv:Invoice/cac:InvoiceLine[1]/cbc:InvoicedQuantity/@unitCode)'));
    }

}
