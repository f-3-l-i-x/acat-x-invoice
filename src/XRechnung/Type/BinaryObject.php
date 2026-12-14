<?php

declare(strict_types=1);

namespace XInvoice\XRechnung\Type;

use XInvoice\Mapping\XInvoiceValue;
use XInvoice\Mapping\XInvoiceAttribute;

/**
 * An embedded file (BT-125), e.g. <cbc:EmbeddedDocumentBinaryObject mimeCode="application/pdf" filename="a.pdf">.
 */
final readonly class BinaryObject
{

    /**
     * @param   string  $content   The file content, base64 encoded.
     * @param   string  $mimeCode  The MIME type (BT-125-1), e.g. "application/pdf".
     * @param   string  $filename  The file name (BT-125-2).
     */
    public function __construct(
        #[XInvoiceValue]
        public string $content,

        #[XInvoiceAttribute(name: 'mimeCode')]
        public string $mimeCode,

        #[XInvoiceAttribute(name: 'filename')]
        public string $filename,
    ) {}

    /**
     * @return self
     *
     * @param   string  $content   The raw file content.
     * @param   string  $mimeCode
     * @param   string  $filename
     */
    public static function fromContent(string $content, string $mimeCode, string $filename) : self
    {
        return new self(base64_encode($content), $mimeCode, $filename);
    }

}
