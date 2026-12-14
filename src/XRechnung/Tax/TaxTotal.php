<?php

declare(strict_types=1);

namespace XInvoice\XRechnung\Tax;

use InvalidArgumentException;
use XInvoice\Mapping\XInvoiceElement;
use XInvoice\XRechnung\Type\Amount;
use XInvoice\XRechnung\Internal\ListOf;

/**
 * A VAT total. A document has one cac:TaxTotal in the document currency with the VAT breakdown (BT-110, BG-23) and,
 * if the tax currency (BT-6) differs, a second one in the tax currency with the amount only (BT-111).
 *
 * UBL 2.1 sequence of cac:TaxTotal (elements not used by EN 16931 are left out): TaxAmount, TaxSubtotal.
 */
#[XInvoiceElement(name: 'TaxTotal', prefix: 'cac')]
final readonly class TaxTotal
{

    /**
     * @throws InvalidArgumentException If a subtotal is not a TaxSubtotal.
     *
     * @param   Amount             $taxAmount  Invoice total VAT amount (BT-110) in the document currency, or in the
     *                                         tax currency (BT-111). Required.
     * @param   list<TaxSubtotal>  $subtotals  VAT breakdown (BG-23), one per VAT category and rate. Required (at least
     *                                         one) in the document currency total; empty in the tax currency total.
     */
    public function __construct(
        #[XInvoiceElement(name: 'TaxAmount', prefix: 'cbc')]
        public Amount $taxAmount,

        public array $subtotals = [],
    ) {
        ListOf::check($subtotals, TaxSubtotal::class, 'subtotals');
    }

}
