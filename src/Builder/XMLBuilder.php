<?php

namespace XInvoice\Builder;

use DOMElement;
use DOMDocument;
use DOMException;
use XInvoice\Builder\Node\RootNode;
use XInvoice\Builder\Node\ElementNode;
use XInvoice\Exception\DocumentBuilderException;

/**
 * Writes a node tree as namespace-aware XML.
 */
final class XMLBuilder
{

    private const string XMLNS = 'http://www.w3.org/2000/xmlns/';

    /**
     * @param   bool  $formatOutput  Indent the output.
     */
    public function __construct(
        private readonly bool $formatOutput = true
    ) {}

    /**
     * @throws DocumentBuilderException If an element uses a prefix that is not declared.
     * @throws DOMException
     * @return string The XML document.
     *
     * @param   RootNode  $rootNode
     */
    public function write(RootNode $rootNode) : string
    {
        return $this->createDocument($rootNode)->saveXML();
    }

    /**
     * @throws DocumentBuilderException If an element uses a prefix that is not declared.
     * @throws DOMException
     * @return DOMDocument
     *
     * @param   RootNode  $rootNode
     */
    public function createDocument(RootNode $rootNode) : DOMDocument
    {
        $document = new DOMDocument('1.0', 'UTF-8');
        $document->formatOutput = $this->formatOutput;

        $namespaces = [];
        foreach ($rootNode->namespaces as $namespace) {
            $namespaces[$namespace->prefix ?? ''] = $namespace->uri;
        }

        $root = $document->createElementNS($namespaces[''] ?? null, $rootNode->name);
        foreach ($namespaces as $prefix => $uri) {
            $root->setAttributeNS(self::XMLNS, $prefix === '' ? 'xmlns' : 'xmlns:' . $prefix, $uri);
        }
        $document->appendChild($root);

        foreach ($rootNode->children as $child) {
            $this->appendElement($document, $root, $child, $namespaces);
        }

        return $document;
    }

    /**
     * @throws DocumentBuilderException
     * @throws DOMException
     * @return void
     *
     * @param   DOMDocument            $document
     * @param   DOMElement             $parent      The element is appended first, so it uses the root's declarations.
     * @param   ElementNode            $node
     * @param   array<string, string>  $namespaces  URIs by prefix; '' is the default namespace.
     */
    private function appendElement(DOMDocument $document, DOMElement $parent, ElementNode $node, array $namespaces) : void
    {
        $element = $document->createElementNS($this->uri($node->prefix, $namespaces, $node->getQualifiedName()), $node->getQualifiedName());
        $parent->appendChild($element);

        foreach ($node->attributes as $attribute) {
            if ($attribute->prefix === null) {
                $element->setAttribute($attribute->name, $attribute->value);
            } else {
                $element->setAttributeNS($this->uri($attribute->prefix, $namespaces, $attribute->getQualifiedName()), $attribute->getQualifiedName(), $attribute->value);
            }
        }

        if ($node->value !== null) {
            $element->appendChild($document->createTextNode($node->value));
        }

        foreach ($node->children as $child) {
            $this->appendElement($document, $element, $child, $namespaces);
        }
    }

    /**
     * @throws DocumentBuilderException If the prefix is not declared.
     * @return string|null
     *
     * @param   string|null            $prefix
     * @param   array<string, string>  $namespaces
     * @param   string                 $name
     */
    private function uri(?string $prefix, array $namespaces, string $name) : ?string
    {
        if ($prefix === null) {
            return $namespaces[''] ?? null;
        }

        return $namespaces[$prefix] ?? throw new DocumentBuilderException(sprintf(
            'Prefix "%s" of "%s" is not declared with XInvoiceNamespace.',
            $prefix,
            $name
        ));
    }

}
