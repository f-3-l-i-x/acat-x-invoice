<?php

declare(strict_types=1);

namespace XInvoice\XRechnung\Type;

use XInvoice\Mapping\XInvoiceValue;
use XInvoice\Mapping\XInvoiceAttribute;

/**
 * An identifier with an optional scheme, e.g. <cbc:EndpointID schemeID="EM">mail@example.org</cbc:EndpointID>.
 */
final readonly class Identifier
{

    /**
     * @param   string       $value     The identifier.
     * @param   string|null  $schemeId  The identification scheme, e.g. an ISO 6523 ICD code ("0088", "0204") or "EM".
     */
    public function __construct(
        #[XInvoiceValue]
        public string $value,

        #[XInvoiceAttribute(name: 'schemeID')]
        public ?string $schemeId = null,
    ) {}

}
