<?php

namespace XInvoice\Mapping;

use Attribute;

/**
 * Represents a namespace definition with an optional prefix and a URI, primarily used for handling
 * XML or similar namespaced structures. This class is defined as an Attribute and can be applied
 * to classes, supporting multiple instances on a single class due to the repeatable flag.
 *
 * The `prefix` parameter is optional and allows for the definition of a namespace prefix, while
 * the `uri` parameter specifies the associated namespace URI.
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::IS_REPEATABLE)]
final readonly class XInvoiceNamespace implements XInvoice
{

    /**
     * @param   string|null  $prefix
     * @param   string       $uri
     */
    public function __construct(
        public string $uri,
        public string | null $prefix = null,
    ) {}

    /**
     * Retrieves the combined key based on the prefix and URI.
     *
     * @return string The generated key which is a combination of prefix and URI if prefix exists, otherwise just the URI.
     */
    public function getKey() : string
    {
        return $this->prefix ? $this->prefix . ':' . $this->uri : $this->uri;
    }

}