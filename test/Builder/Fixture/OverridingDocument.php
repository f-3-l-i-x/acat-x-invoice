<?php

namespace Test\Builder\Fixture;

use XInvoice\Mapping\XInvoiceElement;

/**
 * Overrides a mapped constant without repeating the attribute, redeclares a property with a new mapping and adds a
 * property of its own.
 */
class OverridingDocument extends BaseDocument
{
    public const string CUSTOMIZATION = 'child';

    #[XInvoiceElement(name: 'Identifier')]
    public string $id = 'child-id';

    #[XInvoiceElement(name: 'Extra')]
    public string $extra = 'extra';

    #[XInvoiceElement(name: 'Private')]
    private string $secret = 'child-private';
}
