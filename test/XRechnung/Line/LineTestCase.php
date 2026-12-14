<?php

declare(strict_types=1);

namespace Test\XRechnung\Line;

use DOMXPath;
use DOMDocument;
use PHPUnit\Framework\TestCase;
use XInvoice\Mapping\XInvoiceRoot;
use XInvoice\Builder\DocumentBuilder;
use XInvoice\Mapping\XInvoiceNamespace;

/**
 * Builds a single line inside a minimal UBL root and offers XPath helpers.
 */
abstract class LineTestCase extends TestCase
{

    protected const string CAC = 'urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2';
    protected const string CBC = 'urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2';

    /**
     * @return DOMXPath Over a document <Invoice> that holds only the given line.
     */
    protected function build(object $line) : DOMXPath
    {
        $root = new #[XInvoiceRoot(name: 'Invoice')]
            #[XInvoiceNamespace(uri: 'urn:oasis:names:specification:ubl:schema:xsd:Invoice-2')]
            #[XInvoiceNamespace(uri: 'urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2', prefix: 'cac')]
            #[XInvoiceNamespace(uri: 'urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2', prefix: 'cbc')]
            class($line) {
                public function __construct(public object $line) {}
            };

        $document = new DOMDocument();
        $document->preserveWhiteSpace = false;
        $this->assertTrue($document->loadXML(new DocumentBuilder()->build($root)));

        return $this->xpath($document);
    }

    protected function xpath(DOMDocument $document) : DOMXPath
    {
        $xpath = new DOMXPath($document);
        $xpath->registerNamespace('cac', self::CAC);
        $xpath->registerNamespace('cbc', self::CBC);

        return $xpath;
    }

    /**
     * @return list<string> The qualified names of the child elements of the first match.
     */
    protected function childNames(DOMXPath $xpath, string $query) : array
    {
        $names = [];
        foreach ($xpath->query($query . '/*') as $child) {
            $names[] = $child->nodeName;
        }

        return $names;
    }

    protected function value(DOMXPath $xpath, string $query) : string
    {
        return $xpath->evaluate('string(' . $query . ')');
    }

}
