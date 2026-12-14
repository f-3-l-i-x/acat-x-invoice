<?php

declare(strict_types=1);

namespace XInvoice\Mapping;

use Attribute;

/**
 * Marks the property whose value becomes the text content of the element of the declaring object.
 *
 * Used for value types that are an element with text and attributes, such as an amount with its currency or an
 * identifier with its scheme. The element name comes from the property that holds the value object.
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
final readonly class XInvoiceValue implements XInvoice
{

    /**
     * @return string A fixed key; there is at most one value per object.
     */
    public function getKey() : string
    {
        return '#value';
    }

}
