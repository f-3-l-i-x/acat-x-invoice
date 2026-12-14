<?php

declare(strict_types=1);

namespace XInvoice\XRechnung\Payment;

use XInvoice\Mapping\XInvoiceElement;

/**
 * Direct debit (BG-19). The bank assigned creditor identifier (BT-90) is not part of this element: in UBL it is a
 * cac:PartyIdentification/cbc:ID with schemeID "SEPA" of the seller or the payee party.
 *
 * UBL 2.1 sequence of cac:PaymentMandate (elements not used by EN 16931 are left out): ID, PayerFinancialAccount.
 */
#[XInvoiceElement(name: 'PaymentMandate', prefix: 'cac')]
final readonly class PaymentMandate
{

    /**
     * @param   string|null  $id              Mandate reference identifier (BT-89). XRechnung requires it for direct
     *                                        debit (code 59).
     * @param   string|null  $payerAccountId  Debited account identifier (BT-91), the buyer's IBAN. XRechnung requires
     *                                        it for direct debit (code 59).
     */
    public function __construct(
        #[XInvoiceElement(name: 'ID', prefix: 'cbc')]
        public ?string $id = null,

        #[XInvoiceElement(name: 'PayerFinancialAccount', prefix: 'cac')]
        #[XInvoiceElement(name: 'ID', prefix: 'cbc')]
        public ?string $payerAccountId = null,
    ) {}

}
