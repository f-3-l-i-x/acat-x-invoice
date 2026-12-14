<?php

namespace Test\Builder\Fixture;

use XInvoice\Mapping\XInvoiceElement;

final readonly class Embedded
{
    public function __construct(
        #[XInvoiceElement(name: 'Extra', prefix: 'cbc')]
        public string $extra,
    ) {}
}
