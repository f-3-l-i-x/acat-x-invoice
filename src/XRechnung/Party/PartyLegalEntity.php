<?php

declare(strict_types=1);

namespace XInvoice\XRechnung\Party;

use XInvoice\Mapping\XInvoiceElement;
use XInvoice\XRechnung\Type\Identifier;

/**
 * The legal registration of the seller or buyer: <cac:PartyLegalEntity>.
 */
#[XInvoiceElement(name: 'PartyLegalEntity', prefix: 'cac')]
final readonly class PartyLegalEntity
{

    /**
     * @param   string           $registrationName  Seller name (BT-27) or buyer name (BT-44), the full formal name
     *                                              under which the party is registered. Mandatory in EN 16931.
     * @param   Identifier|null  $companyId         Seller legal registration identifier (BT-30) or buyer legal
     *                                              registration identifier (BT-47), schemeID = ISO 6523 ICD
     *                                              (BT-30-1, BT-47-1). Optional.
     * @param   string|null      $companyLegalForm  Seller additional legal information (BT-33), e.g. register court,
     *                                              managing directors, share capital. Seller only, optional.
     */
    public function __construct(
        #[XInvoiceElement(name: 'RegistrationName', prefix: 'cbc')]
        public string $registrationName,

        #[XInvoiceElement(name: 'CompanyID', prefix: 'cbc')]
        public ?Identifier $companyId = null,

        #[XInvoiceElement(name: 'CompanyLegalForm', prefix: 'cbc')]
        public ?string $companyLegalForm = null,
    ) {}

}
