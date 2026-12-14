<?php

namespace Test\Builder\Fixture;

use XInvoice\Mapping\XInvoiceElement;

/**
 * A line that keeps unmapped helper state: a back-reference to its document, a nested array and a resource.
 */
#[XInvoiceElement(name: 'Line')]
final class LineWithBackReference
{
    /** @var resource|null */
    public $handle = null;

    public array $cache = [['nested']];

    public function __construct(
        public ?object $document = null,

        #[XInvoiceElement(name: 'ID')]
        public string $id = '1',
    ) {
        $this->handle = fopen('php://memory', 'r');
    }
}
