<?php

declare(strict_types=1);

namespace Test\XRechnung\Party;

use DOMXPath;
use DOMElement;
use DOMDocument;
use XInvoice\Mapping\XInvoiceRoot;
use XInvoice\Builder\DocumentBuilder;
use XInvoice\Mapping\XInvoiceElement;
use XInvoice\Mapping\XInvoiceNamespace;

/**
 * Builds a small UBL Invoice root around one party object and reads the result with XPath.
 */
trait BuildsUblFragment
{

    private const string NS_INVOICE = 'urn:oasis:names:specification:ubl:schema:xsd:Invoice-2';
    private const string NS_CAC = 'urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2';
    private const string NS_CBC = 'urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2';

    /**
     * Writes the object as the only child of an Invoice root. Objects without an own element (Party, PostalAddress)
     * are put under the given wrapper path.
     *
     * @param   object        $content
     * @param   list<string>  $path     Qualified wrapper names, e.g. ['cac:AccountingSupplierParty', 'cac:Party'].
     */
    private function buildXml(object $content, array $path = []) : string
    {
        $root = match ($path) {
            [] => new #[XInvoiceRoot(name: 'Invoice')]
                #[XInvoiceNamespace(uri: 'urn:oasis:names:specification:ubl:schema:xsd:Invoice-2')]
                #[XInvoiceNamespace(uri: 'urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2', prefix: 'cac')]
                #[XInvoiceNamespace(uri: 'urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2', prefix: 'cbc')]
                class($content) {
                    public function __construct(public object $content) {}
                },
            ['cac:AccountingSupplierParty', 'cac:Party'] => new #[XInvoiceRoot(name: 'Invoice')]
                #[XInvoiceNamespace(uri: 'urn:oasis:names:specification:ubl:schema:xsd:Invoice-2')]
                #[XInvoiceNamespace(uri: 'urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2', prefix: 'cac')]
                #[XInvoiceNamespace(uri: 'urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2', prefix: 'cbc')]
                class($content) {
                    public function __construct(
                        #[XInvoiceElement(name: 'AccountingSupplierParty', prefix: 'cac')]
                        #[XInvoiceElement(name: 'Party', prefix: 'cac')]
                        public object $content,
                    ) {}
                },
            ['cac:AccountingCustomerParty', 'cac:Party'] => new #[XInvoiceRoot(name: 'Invoice')]
                #[XInvoiceNamespace(uri: 'urn:oasis:names:specification:ubl:schema:xsd:Invoice-2')]
                #[XInvoiceNamespace(uri: 'urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2', prefix: 'cac')]
                #[XInvoiceNamespace(uri: 'urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2', prefix: 'cbc')]
                class($content) {
                    public function __construct(
                        #[XInvoiceElement(name: 'AccountingCustomerParty', prefix: 'cac')]
                        #[XInvoiceElement(name: 'Party', prefix: 'cac')]
                        public object $content,
                    ) {}
                },
            ['cac:PostalAddress'] => new #[XInvoiceRoot(name: 'Invoice')]
                #[XInvoiceNamespace(uri: 'urn:oasis:names:specification:ubl:schema:xsd:Invoice-2')]
                #[XInvoiceNamespace(uri: 'urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2', prefix: 'cac')]
                #[XInvoiceNamespace(uri: 'urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2', prefix: 'cbc')]
                class($content) {
                    public function __construct(
                        #[XInvoiceElement(name: 'PostalAddress', prefix: 'cac')]
                        public object $content,
                    ) {}
                },
        };

        return new DocumentBuilder()->build($root);
    }

    private function xpath(string $xml) : DOMXPath
    {
        $document = new DOMDocument();
        $document->preserveWhiteSpace = false;
        $this->assertTrue($document->loadXML($xml));
        $xpath = new DOMXPath($document);
        $xpath->registerNamespace('inv', self::NS_INVOICE);
        $xpath->registerNamespace('cac', self::NS_CAC);
        $xpath->registerNamespace('cbc', self::NS_CBC);

        return $xpath;
    }

    /**
     * @return list<string> The qualified names of the child elements of the first match.
     */
    private function childNames(DOMXPath $xpath, string $query) : array
    {
        $names = [];
        foreach ($xpath->query($query . '/*') as $child) {
            $names[] = $child->nodeName;
        }

        return $names;
    }

    /**
     * @return string The exclusive canonical form of the first element matching the query.
     */
    private function canonical(DOMXPath $xpath, string $query) : string
    {
        $element = $xpath->query($query)->item(0);
        $this->assertInstanceOf(DOMElement::class, $element, $query);

        return $element->C14N(true, false);
    }

    /**
     * @return DOMXPath The XPath of a file in test/resources, without ignorable whitespace.
     */
    private function resource(string $file) : DOMXPath
    {
        return $this->xpath((string)file_get_contents(__DIR__ . '/../../resources/' . $file));
    }

}
