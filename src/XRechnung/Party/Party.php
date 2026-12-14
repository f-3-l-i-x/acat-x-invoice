<?php

declare(strict_types=1);

namespace XInvoice\XRechnung\Party;

use InvalidArgumentException;
use XInvoice\Mapping\XInvoiceElement;
use XInvoice\XRechnung\Type\Identifier;
use XInvoice\XRechnung\Internal\ListOf;

/**
 * The seller (BG-4) or the buyer (BG-7).
 *
 * The class has no element of its own; the document names it: cac:AccountingSupplierParty/cac:Party or
 * cac:AccountingCustomerParty/cac:Party.
 *
 * The properties are declared explicitly (not promoted) because the identifiers passed to the constructor are wrapped
 * in PartyIdentification, so that each gets its own <cac:PartyIdentification>. Their declaration order is the
 * element order of the UBL 2.1 PartyType sequence: EndpointID, PartyIdentification, PartyName, PostalAddress,
 * PartyTaxScheme, PartyLegalEntity, Contact. The constructor takes the mandatory values first; use named arguments.
 */
final readonly class Party
{

    /**
     * Seller electronic address (BT-34) or buyer electronic address (BT-49), schemeID = EAS code (BT-34-1, BT-49-1),
     * e.g. "EM" for an email address or "0204" for a Leitweg-ID. Mandatory in XRechnung.
     */
    #[XInvoiceElement(name: 'EndpointID', prefix: 'cbc')]
    public Identifier $endpointId;

    /**
     * Seller identifiers (BT-29, repeatable), buyer identifier (BT-46), and the bank assigned creditor identifier
     * of the seller (BT-90, schemeID "SEPA"). Optional.
     *
     * @var list<PartyIdentification>
     */
    public array $identifiers;

    /**
     * Seller trading name (BT-28) or buyer trading name (BT-45). Optional.
     */
    #[XInvoiceElement(name: 'PartyName', prefix: 'cac')]
    #[XInvoiceElement(name: 'Name', prefix: 'cbc')]
    public ?string $name;

    /**
     * Seller postal address (BG-5) or buyer postal address (BG-8). Mandatory in EN 16931.
     */
    #[XInvoiceElement(name: 'PostalAddress', prefix: 'cac')]
    public PostalAddress $postalAddress;

    /**
     * Seller VAT identifier (BT-31) and/or tax registration identifier (BT-32), or buyer VAT identifier (BT-48).
     * Optional; at most one per tax scheme.
     *
     * @var list<PartyTaxScheme>
     */
    public array $taxSchemes;

    /**
     * Registration name (BT-27, BT-44), legal registration identifier (BT-30, BT-47) and additional legal
     * information (BT-33). Mandatory in EN 16931 because of the registration name.
     */
    public PartyLegalEntity $legalEntity;

    /**
     * Seller contact (BG-6, mandatory in XRechnung) or buyer contact (BG-9, optional).
     */
    public ?Contact $contact;

    /**
     * @throws InvalidArgumentException If an identifier or tax scheme has the wrong type.
     *
     * @param   Identifier                             $endpointId     Electronic address (BT-34, BT-49).
     * @param   PostalAddress                          $postalAddress  Postal address (BG-5, BG-8).
     * @param   PartyLegalEntity                       $legalEntity    Legal entity (BT-27, BT-30, BT-33 / BT-44, BT-47).
     * @param   list<Identifier|PartyIdentification>   $identifiers    Party identifiers (BT-29, BT-46, BT-90).
     * @param   string|null                            $name           Trading name (BT-28, BT-45).
     * @param   list<PartyTaxScheme>                   $taxSchemes     Tax registrations (BT-31, BT-32, BT-48).
     * @param   Contact|null                           $contact        Contact (BG-6, BG-9).
     */
    public function __construct(
        Identifier $endpointId,
        PostalAddress $postalAddress,
        PartyLegalEntity $legalEntity,
        array $identifiers = [],
        ?string $name = null,
        array $taxSchemes = [],
        ?Contact $contact = null,
    ) {
        $this->endpointId = $endpointId;
        $this->identifiers = self::wrapIdentifiers($identifiers);
        $this->name = $name;
        $this->postalAddress = $postalAddress;
        $this->taxSchemes = ListOf::check($taxSchemes, PartyTaxScheme::class, 'taxSchemes');
        $this->legalEntity = $legalEntity;
        $this->contact = $contact;
    }

    /**
     * Wraps each Identifier in a PartyIdentification, so that each gets its own <cac:PartyIdentification>.
     *
     * @throws InvalidArgumentException If an item is neither an Identifier nor a PartyIdentification.
     * @return list<PartyIdentification>
     *
     * @param   array  $identifiers
     */
    public static function wrapIdentifiers(array $identifiers) : array
    {
        return array_map(
            static fn (Identifier | PartyIdentification $identifier) : PartyIdentification =>
                $identifier instanceof Identifier ? new PartyIdentification($identifier) : $identifier,
            ListOf::check($identifiers, [Identifier::class, PartyIdentification::class], 'identifiers')
        );
    }

}
