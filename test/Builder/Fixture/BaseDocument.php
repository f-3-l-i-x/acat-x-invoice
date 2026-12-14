<?php

namespace Test\Builder\Fixture;

use XInvoice\Mapping\XInvoiceRoot;
use XInvoice\Mapping\XInvoiceElement;
use XInvoice\Mapping\XInvoiceNamespace;

#[XInvoiceRoot(name: 'Doc')]
#[XInvoiceNamespace(uri: 'urn:test:doc')]
class BaseDocument
{
    #[XInvoiceElement(name: 'Customization')]
    public const string CUSTOMIZATION = 'base';

    #[XInvoiceElement(name: 'Private')]
    private string $secret = 'parent-private';

    public function __construct(
        #[XInvoiceElement(name: 'ID')]
        public string $id = 'base-id',

        #[XInvoiceElement(name: 'Date')]
        public string $date = '2025-01-01',
    ) {}
}
