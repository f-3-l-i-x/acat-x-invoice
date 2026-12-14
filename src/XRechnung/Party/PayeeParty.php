<?php

declare(strict_types=1);

namespace XInvoice\XRechnung\Party;

use XInvoice\Mapping\XInvoiceElement;
use XInvoice\XRechnung\Type\Identifier;

/**
 * The payee (BG-10), if it differs from the seller: <cac:PayeeParty>.
 *
 * The properties are declared explicitly (not promoted) because the identifiers passed to the constructor are wrapped
 * in PartyIdentification, so that each gets its own <cac:PartyIdentification>. Their declaration order is the
 * element order of the UBL 2.1 PartyType sequence: PartyIdentification, PartyName, PartyLegalEntity.
 */
#[XInvoiceElement(name: 'PayeeParty', prefix: 'cac')]
final readonly class PayeeParty
{

    /**
     * Payee identifier (BT-60) and, if the payee and not the seller collects the direct debit, the bank assigned
     * creditor identifier (BT-90, schemeID "SEPA"). Optional.
     *
     * @var list<PartyIdentification>
     */
    public array $identifiers;

    /**
     * Payee name (BT-59). Mandatory when BG-10 is given.
     */
    #[XInvoiceElement(name: 'PartyName', prefix: 'cac')]
    #[XInvoiceElement(name: 'Name', prefix: 'cbc')]
    public string $name;

    /**
     * Payee legal registration identifier (BT-61), schemeID = ISO 6523 ICD (BT-61-1). Optional.
     */
    #[XInvoiceElement(name: 'PartyLegalEntity', prefix: 'cac')]
    #[XInvoiceElement(name: 'CompanyID', prefix: 'cbc')]
    public ?Identifier $legalRegistrationId;

    /**
     * @param   string                                $name                 Payee name (BT-59).
     * @param   list<Identifier|PartyIdentification>  $identifiers          Payee identifier (BT-60), creditor
     *                                                                      identifier (BT-90).
     * @param   Identifier|null                       $legalRegistrationId  Legal registration identifier (BT-61).
     */
    public function __construct(
        string $name,
        array $identifiers = [],
        ?Identifier $legalRegistrationId = null,
    ) {
        $this->identifiers = Party::wrapIdentifiers($identifiers);
        $this->name = $name;
        $this->legalRegistrationId = $legalRegistrationId;
    }

}
