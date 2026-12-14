<?php

declare(strict_types=1);

namespace XInvoice\XRechnung\Line;

use InvalidArgumentException;
use XInvoice\Mapping\XInvoiceElement;
use XInvoice\XRechnung\Type\Amount;
use XInvoice\XRechnung\Type\Period;
use XInvoice\XRechnung\Type\Quantity;
use XInvoice\XRechnung\AllowanceCharge;
use XInvoice\XRechnung\Internal\ListOf;

/**
 * Credit note line (BG-25) of a UBL CreditNote. At least one line is mandatory in EN 16931 and XRechnung.
 *
 * Members follow the UBL 2.1 CreditNoteLineType sequence: ID, Note, CreditedQuantity, LineExtensionAmount,
 * AccountingCost, InvoicePeriod, OrderLineReference, DocumentReference, AllowanceCharge, Item, Price. Because the
 * declaration order is the document order, mandatory members after the first optional one are nullable.
 *
 * Same content as InvoiceLine; only the element names differ (cac:CreditNoteLine, cbc:CreditedQuantity). Use
 * InvoiceLine in a UBL Invoice.
 */
#[XInvoiceElement(name: 'CreditNoteLine', prefix: 'cac')]
final readonly class CreditNoteLine
{

    /**
     * @throws InvalidArgumentException If an allowance or charge is not an AllowanceCharge.
     *
     * @param   string                 $id                   Invoice line identifier (BT-126); mandatory in EN 16931
     *                                                       and XRechnung.
     * @param   string|null            $note                 Invoice line note (BT-127); optional.
     * @param   Quantity|null          $quantity             Credited quantity (BT-129) with its unit of measure code
     *                                                       (BT-130); mandatory in EN 16931 and XRechnung.
     * @param   Amount|null            $lineExtensionAmount  Invoice line net amount (BT-131); mandatory in EN 16931
     *                                                       and XRechnung.
     * @param   string|null            $accountingCost       Invoice line Buyer accounting reference (BT-133);
     *                                                       optional.
     * @param   Period|null            $invoicePeriod        Invoice line period (BG-26): start date (BT-134) and end
     *                                                       date (BT-135); optional. The description code is not
     *                                                       used at line level.
     * @param   string|null            $orderLineReference   Referenced purchase order line reference (BT-132);
     *                                                       optional.
     * @param   ObjectIdentifier|null  $objectIdentifier     Invoice line object identifier (BT-128) with its scheme
     *                                                       (BT-128-1); optional.
     * @param   list<AllowanceCharge>  $allowanceCharges     Invoice line allowances (BG-27, chargeIndicator false)
     *                                                       and charges (BG-28, chargeIndicator true); optional.
     *                                                       Without tax category at line level.
     * @param   Item|null              $item                 Item information (BG-31) and line VAT information
     *                                                       (BG-30); mandatory in EN 16931 and XRechnung.
     * @param   Price|null             $price                Price details (BG-29); mandatory in EN 16931 and
     *                                                       XRechnung.
     */
    public function __construct(
        #[XInvoiceElement(name: 'ID', prefix: 'cbc')]
        public string $id,

        #[XInvoiceElement(name: 'Note', prefix: 'cbc')]
        public ?string $note = null,

        #[XInvoiceElement(name: 'CreditedQuantity', prefix: 'cbc')]
        public ?Quantity $quantity = null,

        #[XInvoiceElement(name: 'LineExtensionAmount', prefix: 'cbc')]
        public ?Amount $lineExtensionAmount = null,

        #[XInvoiceElement(name: 'AccountingCost', prefix: 'cbc')]
        public ?string $accountingCost = null,

        #[XInvoiceElement(name: 'InvoicePeriod', prefix: 'cac')]
        public ?Period $invoicePeriod = null,

        #[XInvoiceElement(name: 'OrderLineReference', prefix: 'cac')]
        #[XInvoiceElement(name: 'LineID', prefix: 'cbc')]
        public ?string $orderLineReference = null,

        public ?ObjectIdentifier $objectIdentifier = null,

        public array $allowanceCharges = [],

        #[XInvoiceElement(name: 'Item', prefix: 'cac')]
        public ?Item $item = null,

        #[XInvoiceElement(name: 'Price', prefix: 'cac')]
        public ?Price $price = null,
    ) {
        ListOf::check($allowanceCharges, AllowanceCharge::class, 'allowanceCharges');
        foreach ($allowanceCharges as $allowanceCharge) {
            if ($allowanceCharge->taxCategory !== null) {
                throw new InvalidArgumentException(
                    'Line allowances and charges carry no VAT category; the line VAT is in the item (UBL-CR-558).'
                );
            }
        }
    }

}
