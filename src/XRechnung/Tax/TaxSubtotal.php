<?php

declare(strict_types=1);

namespace XInvoice\XRechnung\Tax;

use XInvoice\Mapping\XInvoiceElement;
use XInvoice\XRechnung\Type\Amount;

/**
 * One VAT breakdown entry (BG-23), per VAT category and rate.
 *
 * UBL 2.1 sequence of cac:TaxSubtotal (elements not used by EN 16931 are left out): TaxableAmount, TaxAmount,
 * TaxCategory.
 */
#[XInvoiceElement(name: 'TaxSubtotal', prefix: 'cac')]
final readonly class TaxSubtotal
{

    /**
     * @param   Amount       $taxableAmount  VAT category taxable amount (BT-116). Required.
     * @param   Amount       $taxAmount      VAT category tax amount (BT-117). Required.
     * @param   TaxCategory  $taxCategory    VAT category code (BT-118), rate (BT-119) and exemption reason
     *                                       (BT-120, BT-121). Required.
     */
    public function __construct(
        #[XInvoiceElement(name: 'TaxableAmount', prefix: 'cbc')]
        public Amount $taxableAmount,

        #[XInvoiceElement(name: 'TaxAmount', prefix: 'cbc')]
        public Amount $taxAmount,

        #[XInvoiceElement(name: 'TaxCategory', prefix: 'cac')]
        public TaxCategory $taxCategory,
    ) {}

}
