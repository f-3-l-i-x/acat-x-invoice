<?php

declare(strict_types=1);

namespace XInvoice\XRechnung\Payment;

use XInvoice\Mapping\XInvoiceElement;
use XInvoice\XRechnung\Type\Amount;

/**
 * Document totals (BG-22), all in the document currency.
 *
 * UBL 2.1 sequence of cac:LegalMonetaryTotal: LineExtensionAmount, TaxExclusiveAmount, TaxInclusiveAmount,
 * AllowanceTotalAmount, ChargeTotalAmount, PrepaidAmount, PayableRoundingAmount, PayableAmount. Because the
 * constructor order is the element order, the mandatory PayableAmount comes after optional parameters and is
 * therefore declared nullable; pass it, preferably as named argument.
 */
#[XInvoiceElement(name: 'LegalMonetaryTotal', prefix: 'cac')]
final readonly class LegalMonetaryTotal
{

    /**
     * @param   Amount       $lineExtensionAmount    Sum of invoice line net amounts (BT-106). Required.
     * @param   Amount       $taxExclusiveAmount     Invoice total amount without VAT (BT-109). Required.
     * @param   Amount       $taxInclusiveAmount     Invoice total amount with VAT (BT-112). Required.
     * @param   Amount|null  $allowanceTotalAmount   Sum of allowances on document level (BT-107). Optional.
     * @param   Amount|null  $chargeTotalAmount      Sum of charges on document level (BT-108). Optional.
     * @param   Amount|null  $prepaidAmount          Paid amount (BT-113). Optional.
     * @param   Amount|null  $payableRoundingAmount  Rounding amount (BT-114). Optional.
     * @param   Amount|null  $payableAmount          Amount due for payment (BT-115). Mandatory in EN 16931; nullable
     *                                               only because it is the last element of the sequence.
     */
    public function __construct(
        #[XInvoiceElement(name: 'LineExtensionAmount', prefix: 'cbc')]
        public Amount $lineExtensionAmount,

        #[XInvoiceElement(name: 'TaxExclusiveAmount', prefix: 'cbc')]
        public Amount $taxExclusiveAmount,

        #[XInvoiceElement(name: 'TaxInclusiveAmount', prefix: 'cbc')]
        public Amount $taxInclusiveAmount,

        #[XInvoiceElement(name: 'AllowanceTotalAmount', prefix: 'cbc')]
        public ?Amount $allowanceTotalAmount = null,

        #[XInvoiceElement(name: 'ChargeTotalAmount', prefix: 'cbc')]
        public ?Amount $chargeTotalAmount = null,

        #[XInvoiceElement(name: 'PrepaidAmount', prefix: 'cbc')]
        public ?Amount $prepaidAmount = null,

        #[XInvoiceElement(name: 'PayableRoundingAmount', prefix: 'cbc')]
        public ?Amount $payableRoundingAmount = null,

        #[XInvoiceElement(name: 'PayableAmount', prefix: 'cbc')]
        public ?Amount $payableAmount = null,
    ) {}

}
