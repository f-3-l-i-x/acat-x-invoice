<?php

declare(strict_types=1);

namespace XInvoice\XRechnung\Line;

use XInvoice\Mapping\XInvoiceElement;
use XInvoice\Mapping\XInvoiceAttribute;

/**
 * Invoice line object identifier (BT-128), optional in EN 16931 and XRechnung.
 *
 * Written as <cac:DocumentReference> of the line with cbc:ID and the document type code "130"
 * (UNTDID 1001 "Invoicing data sheet"), as required by the UBL syntax binding (EN 16931-3-2).
 */
#[XInvoiceElement(name: 'DocumentReference', prefix: 'cac')]
final readonly class ObjectIdentifier
{

    /**
     * @param   string       $value             The object identifier (BT-128).
     * @param   string|null  $schemeId          Scheme identifier (BT-128-1), UNTDID 1153 code, e.g. "ABZ"; optional.
     * @param   string       $documentTypeCode  Always "130" for the line object identifier; do not change. A
     *                                          parameter (not a constant) only because constants would be written
     *                                          before cbc:ID.
     */
    public function __construct(
        #[XInvoiceElement(name: 'ID', prefix: 'cbc')]
        public string $value,

        #[XInvoiceAttribute(name: 'schemeID', target: 'ID')]
        public ?string $schemeId = null,

        #[XInvoiceElement(name: 'DocumentTypeCode', prefix: 'cbc')]
        public string $documentTypeCode = '130',
    ) {}

}
