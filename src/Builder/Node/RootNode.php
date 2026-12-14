<?php

namespace XInvoice\Builder\Node;

use XInvoice\Mapping\XInvoiceNamespace;

/**
 * The document element. It carries the namespace declarations of the document.
 */
final class RootNode extends Node
{

    /**
     * @param   string                   $name        The local name of the root element, e.g. "Invoice".
     * @param   list<XInvoiceNamespace>  $namespaces  The namespaces; the one without prefix is the default namespace.
     * @param   list<ElementNode>        $children    The child elements in document order.
     */
    public function __construct(
        string $name,
        public array $namespaces,
        public array $children = []
    ) {
        parent::__construct($name);
    }

}
