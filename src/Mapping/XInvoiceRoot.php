<?php

namespace XInvoice\Mapping;

use Attribute;

/**
 * Represents an attribute that defines the root configuration for an invoice-related entity.
 * This class is immutable and primarily used to annotate other classes.
 *
 * The `$name` property is designated to store a name identifier, with a default value set to 'Invoice'.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class XInvoiceRoot implements XInvoice
{

    /**
     * @param   string  $name
     */
    public function __construct(
        public string $name = 'Invoice',
    ) {}

    /**
     * Retrieves the key associated with the object.
     *
     * @return string The key value.
     */
    public function getKey() : string
    {
        return $this->name;
    }

}