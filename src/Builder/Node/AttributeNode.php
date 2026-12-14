<?php

namespace XInvoice\Builder\Node;

/**
 * An XML attribute with name, value and optional namespace prefix.
 */
final class AttributeNode extends Node
{

    /**
     * @param   string       $name    The local name of the attribute.
     * @param   string       $value   The attribute value.
     * @param   string|null  $prefix  The namespace prefix, or null for an unqualified attribute.
     */
    public function __construct(
        string $name,
        public readonly string $value,
        public readonly string | null $prefix = null
    )
    {
        parent::__construct($name);
    }

    /**
     * @return string The qualified name, e.g. "schemeID".
     */
    public function getQualifiedName() : string
    {
        return $this->prefix ? $this->prefix . ':' . $this->name : $this->name;
    }

}
