<?php

declare(strict_types=1);

namespace XInvoice\XRechnung\Payment;

use XInvoice\Mapping\XInvoiceElement;

/**
 * Payment card information (BG-18).
 *
 * UBL 2.1 sequence of cac:CardAccount (elements not used by EN 16931 are left out): PrimaryAccountNumberID, NetworkID,
 * HolderName.
 */
#[XInvoiceElement(name: 'CardAccount', prefix: 'cac')]
final readonly class CardAccount
{

    /**
     * @param   string       $primaryAccountNumberId  Payment card primary account number (BT-87). Required in BG-18;
     *                                                give only the last 4 to 6 digits, never the full card number.
     * @param   string       $networkId               The card network, e.g. "VISA" or "mastercard". Not part of
     *                                                EN 16931, but mandatory in UBL 2.1 cac:CardAccount.
     * @param   string|null  $holderName              Payment card holder name (BT-88). Optional.
     */
    public function __construct(
        #[XInvoiceElement(name: 'PrimaryAccountNumberID', prefix: 'cbc')]
        public string $primaryAccountNumberId,

        #[XInvoiceElement(name: 'NetworkID', prefix: 'cbc')]
        public string $networkId,

        #[XInvoiceElement(name: 'HolderName', prefix: 'cbc')]
        public ?string $holderName = null,
    ) {}

}
