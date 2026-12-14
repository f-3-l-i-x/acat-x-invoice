<?php

declare(strict_types=1);

namespace XInvoice\XRechnung\Payment;

use DateTimeInterface;
use XInvoice\Mapping\XInvoiceElement;
use XInvoice\Mapping\XInvoiceAttribute;

/**
 * Payment instructions (BG-16). XRechnung requires at least one; each one carries the payment means code and, depending
 * on it, a credit transfer account (BG-17), a payment card (BG-18) or a direct debit mandate (BG-19).
 *
 * UBL 2.1 sequence of cac:PaymentMeans (elements not used by EN 16931 are left out): PaymentMeansCode, PaymentDueDate,
 * PaymentID, CardAccount, PayeeFinancialAccount, PaymentMandate.
 */
#[XInvoiceElement(name: 'PaymentMeans', prefix: 'cac')]
final readonly class PaymentMeans
{

    /**
     * @param   string                         $code                   Payment means type code (BT-81), UNTDID 4461,
     *                                                                 e.g. "58" SEPA credit transfer, "59" SEPA direct
     *                                                                 debit, "30" credit transfer, "48" bank card.
     *                                                                 Required by XRechnung.
     * @param   string|null                    $text                   Payment means text (BT-82), written as attribute
     *                                                                 "name" of cbc:PaymentMeansCode. Optional.
     * @param   DateTimeInterface|string|null  $dueDate                Payment due date (BT-9). Only for credit notes;
     *                                                                 an invoice carries BT-9 in cbc:DueDate instead.
     * @param   string|null                    $paymentId              Remittance information (BT-83), the reference
     *                                                                 the buyer quotes with the payment. Optional.
     * @param   CardAccount|null               $cardAccount            Payment card information (BG-18). Optional;
     *                                                                 used with card payments.
     * @param   FinancialAccount|null          $payeeFinancialAccount  Credit transfer (BG-17), the seller's account.
     *                                                                 XRechnung requires it for credit transfer codes
     *                                                                 30 and 58.
     * @param   PaymentMandate|null            $paymentMandate         Direct debit (BG-19). XRechnung requires it for
     *                                                                 code 59.
     */
    public function __construct(
        #[XInvoiceElement(name: 'PaymentMeansCode', prefix: 'cbc')]
        public string $code,

        #[XInvoiceAttribute(name: 'name', target: 'PaymentMeansCode')]
        public ?string $text = null,

        #[XInvoiceElement(name: 'PaymentDueDate', prefix: 'cbc')]
        public DateTimeInterface | string | null $dueDate = null,

        #[XInvoiceElement(name: 'PaymentID', prefix: 'cbc')]
        public ?string $paymentId = null,

        public ?CardAccount $cardAccount = null,

        #[XInvoiceElement(name: 'PayeeFinancialAccount', prefix: 'cac')]
        public ?FinancialAccount $payeeFinancialAccount = null,

        public ?PaymentMandate $paymentMandate = null,
    ) {}

}
