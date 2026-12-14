<?php

declare(strict_types=1);

namespace XInvoice\XRechnung\Payment;

use XInvoice\Mapping\XInvoiceElement;

/**
 * A credit transfer account (BG-17). The element name comes from the holding property, cac:PayeeFinancialAccount.
 *
 * UBL 2.1 sequence of cac:FinancialAccount (elements not used by EN 16931 are left out): ID, Name,
 * FinancialInstitutionBranch.
 */
final readonly class FinancialAccount
{

    /**
     * @param   string       $id                  Payment account identifier (BT-84), the IBAN for SEPA payments.
     *                                            Required in BG-17.
     * @param   string|null  $name                Payment account name (BT-85). Optional.
     * @param   string|null  $serviceProviderId   Payment service provider identifier (BT-86), the BIC. Optional.
     */
    public function __construct(
        #[XInvoiceElement(name: 'ID', prefix: 'cbc')]
        public string $id,

        #[XInvoiceElement(name: 'Name', prefix: 'cbc')]
        public ?string $name = null,

        #[XInvoiceElement(name: 'FinancialInstitutionBranch', prefix: 'cac')]
        #[XInvoiceElement(name: 'ID', prefix: 'cbc')]
        public ?string $serviceProviderId = null,
    ) {}

}
