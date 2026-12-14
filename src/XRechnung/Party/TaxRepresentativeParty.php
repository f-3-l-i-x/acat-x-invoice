<?php

declare(strict_types=1);

namespace XInvoice\XRechnung\Party;

use XInvoice\Mapping\XInvoiceElement;

/**
 * The seller tax representative (BG-11): <cac:TaxRepresentativeParty>. All three parts are mandatory when BG-11 is
 * given (BR-18, BR-19, BR-20, BR-56).
 */
#[XInvoiceElement(name: 'TaxRepresentativeParty', prefix: 'cac')]
final readonly class TaxRepresentativeParty
{

    /**
     * @param   string          $name           Seller tax representative name (BT-62).
     * @param   PostalAddress   $postalAddress  Seller tax representative postal address (BG-12); the country code
     *                                          (BT-69) is mandatory.
     * @param   PartyTaxScheme  $taxScheme      Seller tax representative VAT identifier (BT-63); tax scheme "VAT",
     *                                          e.g. PartyTaxScheme::vat('DE123456789').
     */
    public function __construct(
        #[XInvoiceElement(name: 'PartyName', prefix: 'cac')]
        #[XInvoiceElement(name: 'Name', prefix: 'cbc')]
        public string $name,

        #[XInvoiceElement(name: 'PostalAddress', prefix: 'cac')]
        public PostalAddress $postalAddress,

        public PartyTaxScheme $taxScheme,
    ) {}

}
