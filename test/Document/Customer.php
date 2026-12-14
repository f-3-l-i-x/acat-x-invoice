<?php

namespace Test\Document;

use XInvoice\Mapping\XInvoiceElement;
use XInvoice\Mapping\XInvoiceAttribute;

/**
 *
 */
#[XInvoiceElement(prefix: 'cac', name: 'AccountingCustomerParty')]
readonly class Customer
{

    /**
     * @param   string  $endpointId
     * @param   string  $schemeId
     * @param   string  $name
     */
    public function __construct(

        #[XInvoiceElement(prefix: 'cac', name: 'Party')]
        #[XInvoiceElement(prefix: 'cbc', name: 'EndpointID')]
        public string $endpointId,

        #[XInvoiceAttribute(name: 'schemeID', target: 'EndpointID')]
        public string $schemeId,

        #[XInvoiceAttribute(name: 'hure', target: 'EndpointID')]
        public string $hure,

        #[XInvoiceElement(prefix: 'cac', name: 'Party')]
        #[XInvoiceElement(prefix: 'cac', name: 'PartyName')]
        #[XInvoiceElement(prefix: 'cbc', name: 'Name')]
        public string $name,

        #[XInvoiceAttribute(name: 'schemeID', target: 'Party')]
        public string $party
    )
    {}

}