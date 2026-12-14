<?php

declare(strict_types=1);

namespace XInvoice\XRechnung\Reference;

use XInvoice\Mapping\XInvoiceElement;

/**
 * The purchase order reference (BT-13) and the sales order reference (BT-14).
 *
 * UBL 2.1 sequence of cac:OrderReference (elements not used by EN 16931 are left out): ID, SalesOrderID.
 * cbc:ID is mandatory in UBL; if only the sales order reference is known, EN 16931 asks for the value "NA" in the
 * ID, see {@see OrderReference::salesOrder()}.
 */
#[XInvoiceElement(name: 'OrderReference', prefix: 'cac')]
final readonly class OrderReference
{

    /**
     * The value for cbc:ID if no purchase order reference is known.
     */
    public const string NOT_APPLICABLE = 'NA';

    /**
     * @param   string       $id            Purchase order reference (BT-13), issued by the buyer. Optional in
     *                                      EN 16931, but mandatory in the element; use "NA" if only BT-14 is given.
     * @param   string|null  $salesOrderId  Sales order reference (BT-14), issued by the seller. Optional.
     */
    public function __construct(
        #[XInvoiceElement(name: 'ID', prefix: 'cbc')]
        public string $id,

        #[XInvoiceElement(name: 'SalesOrderID', prefix: 'cbc')]
        public ?string $salesOrderId = null,
    ) {}

    /**
     * @return self An order reference with only the sales order reference (BT-14) and "NA" as purchase order.
     *
     * @param   string  $salesOrderId  Sales order reference (BT-14).
     */
    public static function salesOrder(string $salesOrderId) : self
    {
        return new self(self::NOT_APPLICABLE, $salesOrderId);
    }

}
