<?php

namespace Test\Builder\Tree;

use Test\Document\Invoice;
use Test\Document\Customer;
use Test\Document\InvoicePeriod;
use XInvoice\Mapping\XInvoiceRoot;
use XInvoice\Builder\Tree\TreeBuilder;
use XInvoice\Mapping\XInvoiceElement;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\Test;

class ScannerTest extends TestCase
{

    #[Test]
    public function testScan() : void {

        $invoicePeriod = new InvoicePeriod('2022-01-01', '2022-01-31');
        $invoice = new Invoice('12234', '2022-01-01', new Customer('12355', '455', 'Test GmbH', 'hure', 'party'));
        $invoice->invoicePeriod = $invoicePeriod;

        $tree = new TreeBuilder()->build($invoice);

        $this->assertInstanceOf(XInvoiceRoot::class, $tree['class'][0]);

        $names = array_column($tree['properties'], 'name');
        // Parent members first, constants before properties; the empty invoiceLines array is left out.
        $this->assertSame(
            ['CUSTOMIZATION_ID', 'PROFILE_ID', 'id', 'date', 'customer', 'invoiceTypeCode', 'currency', 'invoicePeriod'],
            $names
        );

        $period = $tree['properties'][7];
        $this->assertSame('object', $period['type']);
        $this->assertInstanceOf(XInvoiceElement::class, $period['value']['class'][0]);
        $this->assertSame('2022-01-31', $period['value']['properties'][1]['value']);
    }

}
