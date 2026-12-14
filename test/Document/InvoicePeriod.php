<?php

namespace Test\Document;

use XInvoice\Mapping\XInvoiceElement;

/**
 * Represents a period of time associated with an invoice, defined by a start and end date.
 *
 * @see https://docs.peppol.eu/poacc/billing/3.0/syntax/ubl-invoice/cac-InvoicePeriod/
 */

#[XInvoiceElement(prefix: 'cac', name: 'InvoicePeriod')]
final readonly class InvoicePeriod
{

    /**
     * @param   string  $startDate
     * @param   string  $endDate
     */
    public function __construct(

        #[XInvoiceElement(prefix: 'cbc', name: 'StartDate')]
        public string $startDate,

        #[XInvoiceElement(prefix: 'cbc', name: 'EndDate')]
        public string $endDate,

    ) {}

}