<?php

declare(strict_types=1);

namespace XInvoice\XRechnung\Party;

use XInvoice\Mapping\XInvoiceElement;

/**
 * Seller contact (BG-6) or buyer contact (BG-9): <cac:Contact>.
 *
 * XRechnung requires the seller contact with all three fields (BR-DE-2, BR-DE-5, BR-DE-6, BR-DE-7); the buyer
 * contact is optional. All fields are nullable because the buyer contact may carry only some of them.
 */
#[XInvoiceElement(name: 'Contact', prefix: 'cac')]
final readonly class Contact
{

    /**
     * @param   string|null  $name            Contact point (BT-41, BT-56). Mandatory for the seller in XRechnung.
     * @param   string|null  $telephone       Contact telephone number (BT-42, BT-57). Mandatory for the seller in
     *                                        XRechnung.
     * @param   string|null  $electronicMail  Contact email address (BT-43, BT-58). Mandatory for the seller in
     *                                        XRechnung.
     */
    public function __construct(
        #[XInvoiceElement(name: 'Name', prefix: 'cbc')]
        public ?string $name = null,

        #[XInvoiceElement(name: 'Telephone', prefix: 'cbc')]
        public ?string $telephone = null,

        #[XInvoiceElement(name: 'ElectronicMail', prefix: 'cbc')]
        public ?string $electronicMail = null,
    ) {}

}
