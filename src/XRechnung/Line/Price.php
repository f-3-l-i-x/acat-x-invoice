<?php

declare(strict_types=1);

namespace XInvoice\XRechnung\Line;

use InvalidArgumentException;
use XInvoice\Mapping\XInvoiceElement;
use XInvoice\XRechnung\Type\Amount;
use XInvoice\XRechnung\Type\Quantity;
use XInvoice\XRechnung\AllowanceCharge;

/**
 * Price details (BG-29) of an invoice or credit note line.
 *
 * The class has no element of its own; the holder writes it as <cac:Price>. UBL 2.1 PriceType order: PriceAmount,
 * BaseQuantity, AllowanceCharge.
 */
final readonly class Price
{

    /**
     * @param   Amount                $amount           Item net price (BT-146); mandatory in EN 16931 and XRechnung.
     *                                                  Net of the price discount, must not be negative.
     * @param   Quantity|null         $baseQuantity     Item price base quantity (BT-149) with its unit (BT-150, must
     *                                                  equal the invoiced quantity unit BT-130); optional.
     * @param   AllowanceCharge|null  $allowanceCharge  Price discount; optional. Must be an allowance
     *                                                  (chargeIndicator false) with the item price discount (BT-147)
     *                                                  as Amount and the item gross price (BT-148) as BaseAmount.
     *                                                  Reason, multiplier and tax category are rejected.
     *
     * @throws InvalidArgumentException If the discount is a charge or has members other than amount and base amount.
     */
    public function __construct(
        #[XInvoiceElement(name: 'PriceAmount', prefix: 'cbc')]
        public Amount $amount,

        #[XInvoiceElement(name: 'BaseQuantity', prefix: 'cbc')]
        public ?Quantity $baseQuantity = null,

        public ?AllowanceCharge $allowanceCharge = null,
    ) {
        if ($allowanceCharge === null) {
            return;
        }
        if ($allowanceCharge->chargeIndicator) {
            throw new InvalidArgumentException('The price discount (BT-147) must be an allowance, not a charge.');
        }
        $unused = array_keys(array_filter([
            'reasonCode'  => $allowanceCharge->reasonCode,
            'reason'      => $allowanceCharge->reason,
            'multiplier'  => $allowanceCharge->multiplier,
            'taxCategory' => $allowanceCharge->taxCategory,
        ], static fn (mixed $value) => $value !== null));
        if ($unused !== []) {
            throw new InvalidArgumentException(sprintf(
                'The price discount (BT-147) takes only amount and base amount, not %s (UBL-CR-633 to UBL-CR-641).',
                implode(', ', $unused)
            ));
        }
    }

}
