<?php

declare(strict_types=1);

namespace XInvoice\Mapping;

use Attribute;

/**
 * Maps a property to an XML attribute.
 *
 * Without a target the attribute is set on the element of the object that declares the property. That is the usual
 * case for value types:
 *
 *     final readonly class Amount {
 *         public function __construct(
 *             #[XInvoiceValue] public string $value,
 *             #[XInvoiceAttribute(name: 'currencyID')] public string $currencyId,
 *         ) {}
 *     }
 *
 * With a target the attribute is set on an element created by another property of the same object. The target is
 * the element name, or a path ending in it ("Party/EndpointID"); prefixes may be given or left out. It must match
 * exactly one element.
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::IS_REPEATABLE)]
final readonly class XInvoiceAttribute implements XInvoice
{

    /**
     * @param   string       $name    The attribute name, e.g. "schemeID".
     * @param   string|null  $target  The element the attribute belongs to; null for the object's own element.
     * @param   string|null  $prefix  An optional namespace prefix. UBL attributes have none.
     */
    public function __construct(
        public string $name,
        public string | null $target = null,
        public string | null $prefix = null,
    ) {}

    /**
     * @return string The qualified name, e.g. "schemeID", or "prefix:name" if a prefix is set.
     */
    public function getKey() : string
    {
        return $this->prefix ? $this->prefix . ':' . $this->name : $this->name;
    }

}
