<?php

namespace Test\Builder\Fixture;

use XInvoice\Mapping\XInvoiceValue;
use XInvoice\Mapping\XInvoiceAttribute;

final readonly class Amount
{
    public function __construct(
        #[XInvoiceValue]
        public string $value,
        #[XInvoiceAttribute(name: 'currencyID')]
        public string $currency = 'EUR',
    ) {}
}
