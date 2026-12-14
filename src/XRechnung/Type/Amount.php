<?php

declare(strict_types=1);

namespace XInvoice\XRechnung\Type;

use XInvoice\Mapping\XInvoiceValue;
use XInvoice\Mapping\XInvoiceAttribute;

/**
 * A monetary amount with its currency, e.g. <cbc:PayableAmount currencyID="EUR">100.00</cbc:PayableAmount>.
 *
 * Pass decimals as strings ("100.00") to keep the exact notation; floats are written without exponent.
 */
final readonly class Amount
{

    /**
     * @param   string|int|float  $value       The amount.
     * @param   string            $currencyId  ISO 4217 currency code, the same as the document currency.
     */
    public function __construct(
        #[XInvoiceValue]
        public string | int | float $value,

        #[XInvoiceAttribute(name: 'currencyID')]
        public string $currencyId,
    ) {}

}
