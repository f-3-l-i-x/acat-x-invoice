<?php

namespace Test\Builder\Fixture;

use XInvoice\Mapping\XInvoiceElement;

#[XInvoiceElement(name: 'Line', prefix: 'cac')]
final readonly class Line
{
    public function __construct(
        #[XInvoiceElement(name: 'ID', prefix: 'cbc')]
        public string $id,
        #[XInvoiceElement(name: 'Amount', prefix: 'cbc')]
        public ?Amount $amount = null,
    ) {}
}
