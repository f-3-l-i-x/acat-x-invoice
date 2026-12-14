<?php

declare(strict_types=1);

namespace XInvoice\Mapping;

use Attribute;

/**
 * Maps a class, property or class constant to an XML element.
 *
 * On a class it names the element the object becomes. On a property or constant it names the element the value
 * goes into. Repeating the attribute on one property describes a path: every attribute but the last is a wrapper
 * element, the last one carries the value. Wrapper elements with the same path inside one object are shared, so
 *
 *     #[XInvoiceElement(name: 'Party', prefix: 'cac')]
 *     #[XInvoiceElement(name: 'EndpointID', prefix: 'cbc')]
 *     public string $endpointId,
 *
 *     #[XInvoiceElement(name: 'Party', prefix: 'cac')]
 *     #[XInvoiceElement(name: 'PartyName', prefix: 'cac')]
 *     #[XInvoiceElement(name: 'Name', prefix: 'cbc')]
 *     public string $name,
 *
 * produces a single <cac:Party> with both children.
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_CLASS_CONSTANT | Attribute::TARGET_CLASS | Attribute::IS_REPEATABLE)]
final readonly class XInvoiceElement implements XInvoice
{

    /**
     * @param   string       $name    The local name of the element.
     * @param   string|null  $prefix  The namespace prefix, declared with XInvoiceNamespace on the root class.
     */
    public function __construct(
        public string $name,
        public string | null $prefix = null,
    ) {}

    /**
     * @return string The qualified name, e.g. "cbc:ID", or the local name if there is no prefix.
     */
    public function getKey() : string
    {
        return $this->prefix ? $this->prefix . ':' . $this->name : $this->name;
    }

}
