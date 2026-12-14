<?php

declare(strict_types=1);

namespace XInvoice\XRechnung\Tax;

use XInvoice\Mapping\XInvoiceElement;
use XInvoice\XRechnung\Code\VatCategory;

/**
 * A VAT category with rate and exemption reason. The element name comes from the holding property:
 * cac:TaxCategory (tax breakdown, document allowances and charges) or cac:ClassifiedTaxCategory (line item).
 */
final readonly class TaxCategory
{

    /**
     * @param   VatCategory            $category             VAT category code (BT-118, BT-95, BT-102, BT-151).
     * @param   string|int|float|null  $percent              VAT rate in percent (BT-119, BT-96, BT-103, BT-152).
     * @param   string|null            $exemptionReasonCode  VAT exemption reason code (BT-121), e.g. "VATEX-EU-O".
     * @param   string|null            $exemptionReason      VAT exemption reason text (BT-120).
     * @param   string                 $taxScheme            Always "VAT" in EN 16931.
     */
    public function __construct(
        #[XInvoiceElement(name: 'ID', prefix: 'cbc')]
        public VatCategory $category,

        #[XInvoiceElement(name: 'Percent', prefix: 'cbc')]
        public string | int | float | null $percent = null,

        #[XInvoiceElement(name: 'TaxExemptionReasonCode', prefix: 'cbc')]
        public ?string $exemptionReasonCode = null,

        #[XInvoiceElement(name: 'TaxExemptionReason', prefix: 'cbc')]
        public ?string $exemptionReason = null,

        #[XInvoiceElement(name: 'TaxScheme', prefix: 'cac')]
        #[XInvoiceElement(name: 'ID', prefix: 'cbc')]
        public string $taxScheme = 'VAT',
    ) {}

}
