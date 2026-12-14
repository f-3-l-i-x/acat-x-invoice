<?php

namespace XInvoice\Builder\Node;

/**
 * An XML element: name, optional prefix, optional text value, child elements and attributes.
 */
final class ElementNode extends Node
{

    /**
     * @param   string               $name        The local name of the element.
     * @param   string|null          $prefix      The namespace prefix, or null for the default namespace.
     * @param   string|null          $value       The text content, or null if the element has none.
     * @param   list<ElementNode>    $children    The child elements in document order.
     * @param   list<AttributeNode>  $attributes  The XML attributes of the element.
     */
    public function __construct(
        string $name,
        public readonly string | null $prefix = null,
        public string | null $value = null,
        public array $children = [],
        public array $attributes = []
    )
    {
        parent::__construct($name);
    }

    /**
     * @return string The qualified name, e.g. "cbc:ID".
     */
    public function getQualifiedName() : string
    {
        return $this->prefix ? $this->prefix . ':' . $this->name : $this->name;
    }

    /**
     * @return bool True if the element has neither text, attributes nor children.
     */
    public function isEmpty() : bool
    {
        return $this->value === null && $this->attributes === [] && $this->children === [];
    }

}
