<?php

namespace Test\Document;

use XInvoice\Mapping\XInvoiceElement;
use XInvoice\Mapping\XInvoiceAttribute;

#[XInvoiceElement(prefix: 'cac', name: 'InvoiceLine')]
readonly class InvoiceLine
{
    public function __construct(

        #[XInvoiceElement(prefix: 'cbc', name: 'ID')]
        public string $id,

        #[XInvoiceElement(prefix: 'cbc', name: 'InvoicedQuantity')]
        public string $quantity,

        #[XInvoiceAttribute(name: 'unitCode', target: 'InvoicedQuantity')]
        public string $unitCode,

    ) {}

}