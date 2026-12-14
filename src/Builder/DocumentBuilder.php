<?php

namespace XInvoice\Builder;

use DOMException;
use Psr\Log\LoggerInterface;
use XInvoice\Builder\Node\RootNode;
use XInvoice\Builder\Tree\TreeBuilder;
use XInvoice\Builder\Tree\NodeBuilder;
use XInvoice\Exception\DocumentBuilderException;

/**
 * Writes an object annotated with the XInvoice mapping attributes as XML document.
 *
 *     $xml = new DocumentBuilder()->build($invoice);
 */
final class DocumentBuilder
{

    /**
     * @param   LoggerInterface|null  $logger
     * @param   bool                  $formatOutput  Indent the output.
     */
    public function __construct(
        private readonly ?LoggerInterface $logger = null,
        private readonly bool $formatOutput = true,
    ) {}

    /**
     * @throws DocumentBuilderException If the mapping is incomplete or contradictory.
     * @return string The XML document.
     *
     * @param   object  $document  An object whose class carries XInvoiceRoot and XInvoiceNamespace.
     */
    public function build(object $document) : string
    {
        try {
            return new XMLBuilder($this->formatOutput)->write($this->buildNode($document));
        } catch (DOMException $exception) {
            throw new DocumentBuilderException('The document could not be written: ' . $exception->getMessage(), 0, $exception);
        }
    }

    /**
     * @throws DocumentBuilderException If the mapping is incomplete or contradictory.
     * @return RootNode The node tree of the document.
     *
     * @param   object  $document
     */
    public function buildNode(object $document) : RootNode
    {
        $tree = new TreeBuilder($this->logger)->build($document);

        return new NodeBuilder($this->logger)->build($tree);
    }

}
