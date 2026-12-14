<?php

declare(strict_types=1);

namespace XInvoice\XRechnung\Reference;

use DateTimeInterface;
use XInvoice\Mapping\XInvoiceElement;

/**
 * A reference to a preceding invoice (BG-3), e.g. the corrected invoice of a corrected invoice (384) or the invoice a
 * credit note refers to. XRechnung requires it for corrected invoices and recommends it for credit notes.
 *
 * Written as cac:BillingReference/cac:InvoiceDocumentReference with the UBL 2.1 DocumentReference sequence
 * (elements not used by EN 16931 are left out): ID, IssueDate.
 */
#[XInvoiceElement(name: 'BillingReference', prefix: 'cac')]
final readonly class BillingReference
{

    /**
     * @param   string                         $id         Preceding invoice reference (BT-25). Required.
     * @param   DateTimeInterface|string|null  $issueDate  Preceding invoice issue date (BT-26). Optional; required
     *                                                     if the preceding invoice number is not unique.
     */
    public function __construct(
        #[XInvoiceElement(name: 'InvoiceDocumentReference', prefix: 'cac')]
        #[XInvoiceElement(name: 'ID', prefix: 'cbc')]
        public string $id,

        #[XInvoiceElement(name: 'InvoiceDocumentReference', prefix: 'cac')]
        #[XInvoiceElement(name: 'IssueDate', prefix: 'cbc')]
        public DateTimeInterface | string | null $issueDate = null,
    ) {}

}
