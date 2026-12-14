<?php

declare(strict_types=1);

namespace XInvoice\XRechnung\Reference;

use XInvoice\Mapping\XInvoiceElement;
use XInvoice\XRechnung\Type\BinaryObject;

/**
 * The attachment of a supporting document (part of BG-24): an embedded file or the location of an external
 * document. EN 16931 allows either, XRechnung recommends embedding.
 *
 * UBL 2.1 sequence of cac:Attachment: EmbeddedDocumentBinaryObject, ExternalReference.
 */
#[XInvoiceElement(name: 'Attachment', prefix: 'cac')]
final readonly class Attachment
{

    /**
     * @param   BinaryObject|null  $embeddedDocument  Attached document (BT-125) with MIME code (BT-125-1) and file
     *                                                name (BT-125-2). Optional.
     * @param   string|null        $externalUri       External document location (BT-124), a URL. Optional.
     */
    public function __construct(
        #[XInvoiceElement(name: 'EmbeddedDocumentBinaryObject', prefix: 'cbc')]
        public ?BinaryObject $embeddedDocument = null,

        #[XInvoiceElement(name: 'ExternalReference', prefix: 'cac')]
        #[XInvoiceElement(name: 'URI', prefix: 'cbc')]
        public ?string $externalUri = null,
    ) {}

}
