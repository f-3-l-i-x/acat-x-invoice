<?php

declare(strict_types=1);

namespace XInvoice\XRechnung\Type;

use XInvoice\Mapping\XInvoiceValue;
use XInvoice\Mapping\XInvoiceAttribute;

/**
 * A quantity with its unit, e.g. <cbc:InvoicedQuantity unitCode="HUR">1</cbc:InvoicedQuantity>.
 */
final readonly class Quantity
{

    /**
     * @param   string|int|float  $value     The quantity.
     * @param   string            $unitCode  UN/ECE Recommendation 20 or 21 unit code, e.g. "C62", "HUR", "XPP".
     */
    public function __construct(
        #[XInvoiceValue]
        public string | int | float $value,

        #[XInvoiceAttribute(name: 'unitCode')]
        public string $unitCode,
    ) {}

}
