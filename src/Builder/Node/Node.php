<?php

namespace XInvoice\Builder\Node;

/**
 * Represents an abstract base class defining a generic node structure with a name and optional child nodes.
 *
 * This class can be extended to implement specific node types, allowing for hierarchical data representation.
 */
abstract class Node
{

    /**
     * Constructor method for initializing the object with the provided name.
     *
     * @return void
     *
     * @param   string  $name  The name associated with the object.
     *
     */
    public function __construct(
        public readonly string $name,
    )
    {}

}