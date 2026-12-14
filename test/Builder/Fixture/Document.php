<?php

namespace Test\Builder\Fixture;

use DateTimeInterface;
use XInvoice\Mapping\XInvoiceRoot;
use XInvoice\Mapping\XInvoiceElement;
use XInvoice\Mapping\XInvoiceNamespace;
use XInvoice\Mapping\XInvoiceAttribute;

#[XInvoiceRoot(name: 'Doc')]
#[XInvoiceNamespace(uri: 'urn:test:doc')]
#[XInvoiceNamespace(uri: 'urn:test:cbc', prefix: 'cbc')]
#[XInvoiceNamespace(uri: 'urn:test:cac', prefix: 'cac')]
class Document
{
    #[XInvoiceElement(name: 'Version', prefix: 'cbc')]
    public const string VERSION = '1.0';

    public const string UNMAPPED = 'ignored';

    /**
     * @param list<string> $notes
     * @param list<Line>   $lines
     */
    public function __construct(
        #[XInvoiceElement(name: 'ID', prefix: 'cbc')]
        public string $id,

        #[XInvoiceElement(name: 'Flag', prefix: 'cbc')]
        public ?bool $flag = null,

        #[XInvoiceElement(name: 'Rate', prefix: 'cbc')]
        public ?float $rate = null,

        #[XInvoiceElement(name: 'Date', prefix: 'cbc')]
        public ?DateTimeInterface $date = null,

        #[XInvoiceElement(name: 'Status', prefix: 'cbc')]
        public ?Status $status = null,

        #[XInvoiceElement(name: 'Note', prefix: 'cbc')]
        public array $notes = [],

        #[XInvoiceElement(name: 'Party', prefix: 'cac')]
        #[XInvoiceElement(name: 'EndpointID', prefix: 'cbc')]
        public ?string $endpointId = null,

        #[XInvoiceAttribute(name: 'schemeID', target: 'EndpointID')]
        public ?string $endpointScheme = null,

        #[XInvoiceElement(name: 'Party', prefix: 'cac')]
        #[XInvoiceElement(name: 'PartyName', prefix: 'cac')]
        #[XInvoiceElement(name: 'Name', prefix: 'cbc')]
        public ?string $partyName = null,

        public ?Embedded $embedded = null,

        #[XInvoiceElement(name: 'Total', prefix: 'cbc')]
        public ?Amount $total = null,

        public array $lines = [],

        public ?string $unmapped = 'not written',

        #[XInvoiceElement(name: 'Empty', prefix: 'cbc')]
        public ?string $empty = '',
    ) {}
}
