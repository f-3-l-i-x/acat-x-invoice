<?php

declare(strict_types=1);

namespace XInvoice\XRechnung\Party;

use XInvoice\Mapping\XInvoiceElement;

/**
 * A tax registration of a party: <cac:PartyTaxScheme> with CompanyID and TaxScheme/ID.
 *
 * TaxScheme "VAT" carries a VAT identifier (BT-31 seller, BT-48 buyer, BT-63 tax representative); TaxScheme "FC"
 * (any value other than VAT in EN 16931) carries the seller tax registration identifier, the German Steuernummer
 * (BT-32). A seller may have both, so parties hold a list.
 */
#[XInvoiceElement(name: 'PartyTaxScheme', prefix: 'cac')]
final readonly class PartyTaxScheme
{

    public const string VAT = 'VAT';

    public const string FISCAL = 'FC';

    /**
     * @param   string  $companyId  The VAT identifier with country prefix (BT-31, BT-48, BT-63) or the tax
     *                              registration identifier (BT-32). Mandatory.
     * @param   string  $taxScheme  "VAT" for a VAT identifier, "FC" for the tax registration identifier.
     */
    public function __construct(
        #[XInvoiceElement(name: 'CompanyID', prefix: 'cbc')]
        public string $companyId,

        #[XInvoiceElement(name: 'TaxScheme', prefix: 'cac')]
        #[XInvoiceElement(name: 'ID', prefix: 'cbc')]
        public string $taxScheme = self::VAT,
    ) {}

    /**
     * @return self A VAT identifier (BT-31, BT-48, BT-63).
     *
     * @param   string  $vatId  e.g. "DE123456789".
     */
    public static function vat(string $vatId) : self
    {
        return new self($vatId, self::VAT);
    }

    /**
     * @return self The seller tax registration identifier (BT-32).
     *
     * @param   string  $taxNumber  e.g. "123/456/78901".
     */
    public static function taxNumber(string $taxNumber) : self
    {
        return new self($taxNumber, self::FISCAL);
    }

}
