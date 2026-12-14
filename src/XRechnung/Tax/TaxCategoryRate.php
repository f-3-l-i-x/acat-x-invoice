<?php

declare(strict_types=1);

namespace XInvoice\XRechnung\Tax;

use XInvoice\Mapping\XInvoiceElement;
use XInvoice\XRechnung\Code\VatCategory;

/**
 * A VAT category with rate only, without exemption reason: line VAT information (BG-30, written by Item as
 * <cac:ClassifiedTaxCategory>) and the VAT of document level allowances and charges (BT-95/96, BT-102/103, written by
 * AllowanceCharge as <cac:TaxCategory>).
 *
 * The exemption reason (BT-120, BT-121) belongs to the VAT breakdown only (TaxCategory in TaxSubtotal); the rules
 * UBL-CR-480/481 and UBL-CR-600/601 warn if an allowance, charge or line carries it.
 */
final readonly class TaxCategoryRate
{

    /**
     * @param   VatCategory            $category   VAT category code (BT-151, BT-95, BT-102).
     * @param   string|int|float|null  $percent    VAT rate (BT-152, BT-96, BT-103); omitted for category O.
     * @param   string                 $taxScheme  Always "VAT" in EN 16931.
     */
    public function __construct(
        #[XInvoiceElement(name: 'ID', prefix: 'cbc')]
        public VatCategory $category,

        #[XInvoiceElement(name: 'Percent', prefix: 'cbc')]
        public string | int | float | null $percent = null,

        #[XInvoiceElement(name: 'TaxScheme', prefix: 'cac')]
        #[XInvoiceElement(name: 'ID', prefix: 'cbc')]
        public string $taxScheme = 'VAT',
    ) {}

    /**
     * Takes category, rate and scheme of a breakdown category, so one TaxCategory can serve everywhere.
     *
     * @return self
     *
     * @param   TaxCategory  $taxCategory
     */
    public static function fromTaxCategory(TaxCategory $taxCategory) : self
    {
        return new self($taxCategory->category, $taxCategory->percent, $taxCategory->taxScheme);
    }

}
