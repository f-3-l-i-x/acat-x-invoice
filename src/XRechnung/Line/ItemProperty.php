<?php

declare(strict_types=1);

namespace XInvoice\XRechnung\Line;

use XInvoice\Mapping\XInvoiceElement;

/**
 * Item attribute (BG-32), optional and repeatable in EN 16931 and XRechnung. Written as
 * <cac:AdditionalItemProperty>.
 */
#[XInvoiceElement(name: 'AdditionalItemProperty', prefix: 'cac')]
final readonly class ItemProperty
{

    /**
     * @param   string  $name   Item attribute name (BT-160), mandatory within BG-32, e.g. "Colour".
     * @param   string  $value  Item attribute value (BT-161), mandatory within BG-32, e.g. "Red".
     */
    public function __construct(
        #[XInvoiceElement(name: 'Name', prefix: 'cbc')]
        public string $name,

        #[XInvoiceElement(name: 'Value', prefix: 'cbc')]
        public string $value,
    ) {}

}
