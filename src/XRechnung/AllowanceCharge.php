<?php

declare(strict_types=1);

namespace XInvoice\XRechnung;

use XInvoice\Mapping\XInvoiceElement;
use XInvoice\XRechnung\Type\Amount;
use InvalidArgumentException;
use XInvoice\XRechnung\Tax\TaxCategory;
use XInvoice\XRechnung\Tax\TaxCategoryRate;

/**
 * An allowance or charge: document level (BG-20, BG-21), invoice line (BG-27, BG-28) or item price discount
 * (BT-147, inside cac:Price).
 *
 * The properties are declared rather than promoted, because the constructor reduces a TaxCategory to a
 * TaxCategoryRate; their declaration order is the element order. Which members are allowed depends on where the
 * allowance or charge is used: InvoiceLine, CreditNoteLine and Price check that.
 */
#[XInvoiceElement(name: 'AllowanceCharge', prefix: 'cac')]
final readonly class AllowanceCharge
{

    #[XInvoiceElement(name: 'ChargeIndicator', prefix: 'cbc')]
    public bool $chargeIndicator;

    #[XInvoiceElement(name: 'AllowanceChargeReasonCode', prefix: 'cbc')]
    public ?string $reasonCode;

    #[XInvoiceElement(name: 'AllowanceChargeReason', prefix: 'cbc')]
    public ?string $reason;

    #[XInvoiceElement(name: 'MultiplierFactorNumeric', prefix: 'cbc')]
    public string | int | float | null $multiplier;

    #[XInvoiceElement(name: 'Amount', prefix: 'cbc')]
    public Amount $amount;

    #[XInvoiceElement(name: 'BaseAmount', prefix: 'cbc')]
    public ?Amount $baseAmount;

    #[XInvoiceElement(name: 'TaxCategory', prefix: 'cac')]
    public ?TaxCategoryRate $taxCategory;

    /**
     * @throws InvalidArgumentException If the amount is missing.
     *
     * @param   bool                          $chargeIndicator  True for a charge, false for an allowance.
     * @param   string|null                   $reasonCode       Reason code (BT-98, BT-105, BT-140, BT-145); UNTDID 5189
     *                                                          for allowances, UNTDID 7161 for charges.
     * @param   string|null                   $reason           Reason text (BT-97, BT-104, BT-139, BT-144).
     * @param   string|int|float|null         $multiplier       Percentage (BT-94, BT-101, BT-138, BT-143).
     * @param   Amount|null                   $amount           Amount (BT-92, BT-99, BT-136, BT-141, BT-147); mandatory.
     *                                                          Nullable in the signature only to keep the parameter
     *                                                          order; null is rejected.
     * @param   Amount|null                   $baseAmount       Base amount (BT-93, BT-100, BT-137, BT-142, BT-148).
     * @param   TaxCategoryRate|TaxCategory|null  $taxCategory  VAT category and rate; document level only (BT-95/96,
     *                                                          BT-102/103). A TaxCategory is reduced to category and
     *                                                          rate; its exemption reason belongs to the VAT
     *                                                          breakdown (UBL-CR-480, UBL-CR-481).
     */
    public function __construct(
        bool $chargeIndicator,
        ?string $reasonCode = null,
        ?string $reason = null,
        string | int | float | null $multiplier = null,
        ?Amount $amount = null,
        ?Amount $baseAmount = null,
        TaxCategoryRate | TaxCategory | null $taxCategory = null,
    ) {
        if ($amount === null) {
            throw new InvalidArgumentException('$amount is mandatory for an allowance or charge.');
        }

        $this->chargeIndicator = $chargeIndicator;
        $this->reasonCode = $reasonCode;
        $this->reason = $reason;
        $this->multiplier = $multiplier;
        $this->amount = $amount;
        $this->baseAmount = $baseAmount;
        $this->taxCategory = $taxCategory instanceof TaxCategory
            ? TaxCategoryRate::fromTaxCategory($taxCategory)
            : $taxCategory;
    }

}
