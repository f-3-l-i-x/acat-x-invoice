<?php

declare(strict_types=1);

namespace XInvoice\XRechnung\Line;

use XInvoice\Mapping\XInvoiceElement;
use XInvoice\Mapping\XInvoiceAttribute;

/**
 * Item classification identifier (BT-158), optional and repeatable in EN 16931 and XRechnung.
 *
 * Each classification is written as its own <cac:CommodityClassification> holding one
 * <cbc:ItemClassificationCode listID="..." listVersionID="...">, because UBL allows only one code per
 * CommodityClassification.
 */
#[XInvoiceElement(name: 'CommodityClassification', prefix: 'cac')]
final readonly class ItemClassificationCode
{

    /**
     * @param   string       $value          The classification code (BT-158).
     * @param   string       $listId         Scheme identifier (BT-158-1), UNTDID 7143 code, e.g. "STI", "CV", "IB";
     *                                       mandatory in EN 16931.
     * @param   string|null  $listVersionId  Scheme version identifier (BT-158-2); optional.
     */
    public function __construct(
        #[XInvoiceElement(name: 'ItemClassificationCode', prefix: 'cbc')]
        public string $value,

        #[XInvoiceAttribute(name: 'listID', target: 'ItemClassificationCode')]
        public string $listId,

        #[XInvoiceAttribute(name: 'listVersionID', target: 'ItemClassificationCode')]
        public ?string $listVersionId = null,
    ) {}

}
