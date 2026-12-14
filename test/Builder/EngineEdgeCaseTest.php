<?php

namespace Test\Builder;

use DOMXPath;
use DOMDocument;
use PHPUnit\Framework\TestCase;
use XInvoice\Mapping\XInvoiceRoot;
use XInvoice\Builder\DocumentBuilder;
use XInvoice\Mapping\XInvoiceElement;
use PHPUnit\Framework\Attributes\Test;
use XInvoice\Mapping\XInvoiceNamespace;
use XInvoice\Mapping\XInvoiceAttribute;
use Test\Builder\Fixture\OverridingDocument;
use PHPUnit\Framework\Attributes\DataProvider;
use Test\Builder\Fixture\LineWithBackReference;
use XInvoice\Exception\DocumentBuilderException;

/**
 * Inheritance, unmapped helper state, invalid text and float formatting.
 */
class EngineEdgeCaseTest extends TestCase
{

    private function load(string $xml) : DOMXPath
    {
        $document = new DOMDocument();
        $this->assertTrue($document->loadXML($xml));
        $xpath = new DOMXPath($document);
        $xpath->registerNamespace('d', 'urn:test:doc');

        return $xpath;
    }

    /**
     * @return list<string>
     */
    private function children(DOMXPath $xpath) : array
    {
        $result = [];
        foreach ($xpath->query('/d:Doc/*') as $child) {
            $result[] = $child->nodeName . '=' . trim($child->textContent);
        }

        return $result;
    }

    #[Test]
    public function overridesKeepTheirPositionAndAreWrittenOnce() : void
    {
        $document = new OverridingDocument();
        $xpath = $this->load(new DocumentBuilder()->build($document));

        $this->assertSame(
            [
                'Customization=child',     // value of the override, mapping and position of the parent
                'Private=parent-private',  // the parent's private property is a property of its own
                'Identifier=' . $document->id, // redeclared: position of the parent, mapping of the child
                'Date=2025-01-01',
                'Extra=extra',
                'Private=child-private',
            ],
            $this->children($xpath)
        );
    }

    #[Test]
    public function ignoresUnmappedHelperState() : void
    {
        $document = new #[XInvoiceRoot(name: 'Doc')] #[XInvoiceNamespace(uri: 'urn:test:doc')] class {
            public array $lines = [];
            public array $cache = [['nested']];
            public float $ratio = INF;
            public object $service;

            public function __construct()
            {
                $this->service = new \ArrayObject();
            }
        };
        // The back-reference points to the document root and must not be followed.
        $document->lines[] = new LineWithBackReference($document);

        $xpath = $this->load(new DocumentBuilder()->build($document));

        $this->assertSame(['Line=1'], $this->children($xpath));
    }

    #[Test]
    public function rejectsMappedObjectWithoutMappingOrTextForm() : void
    {
        $document = new #[XInvoiceRoot(name: 'Doc')] #[XInvoiceNamespace(uri: 'urn:test:doc')] class {
            #[XInvoiceElement(name: 'Amount')]
            public object $amount;

            public function __construct()
            {
                $this->amount = new \ArrayObject();
            }
        };

        $this->expectException(DocumentBuilderException::class);
        $this->expectExceptionMessage('"amount" holds a ArrayObject, which has no mapping attributes and is not Stringable');

        new DocumentBuilder()->build($document);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function invalidText() : array
    {
        return [
            'control character' => ["Foo\x01bar", 'not allowed in XML'],
            'invalid UTF-8'     => ["M\xFCller", 'not valid UTF-8'],
        ];
    }

    #[Test]
    #[DataProvider('invalidText')]
    public function rejectsTextThatIsNotXml(string $text, string $message) : void
    {
        $document = new #[XInvoiceRoot(name: 'Doc')] #[XInvoiceNamespace(uri: 'urn:test:doc')] class ($text) {
            public function __construct(
                #[XInvoiceElement(name: 'Name')]
                public string $name,
            ) {}
        };

        $this->expectException(DocumentBuilderException::class);
        $this->expectExceptionMessage($message);

        new DocumentBuilder()->build($document);
    }

    #[Test]
    public function rejectsInvalidAttributeTextToo() : void
    {
        $document = new #[XInvoiceRoot(name: 'Doc')] #[XInvoiceNamespace(uri: 'urn:test:doc')] class {
            #[XInvoiceElement(name: 'ID')]
            public string $id = '1';

            #[XInvoiceAttribute(name: 'schemeID', target: 'ID')]
            public string $scheme = "\x0B";
        };

        $this->expectException(DocumentBuilderException::class);
        $this->expectExceptionMessage('"scheme" holds characters that are not allowed in XML');

        new DocumentBuilder()->build($document);
    }

    /**
     * @return array<string, array{float, string}>
     */
    public static function floats() : array
    {
        return [
            'integral'        => [42.0, '42'],
            'simple'          => [10.5, '10.5'],
            'binary noise'    => [0.1 + 0.2, '0.30000000000000004'],
            'small'           => [0.00001, '0.00001'],
            'tiny'            => [1.5E-7, '0.00000015'],
            'large'           => [1.5E+17, '150000000000000000'],
            'many digits'     => [123456789.123456789, '123456789.12345679'],
            'negative'        => [-2.5, '-2.5'],
            'negative zero'   => [-0.0, '0'],
        ];
    }

    #[Test]
    #[DataProvider('floats')]
    public function writesFloatsAsShortestPlainDecimal(float $value, string $expected) : void
    {
        $document = new #[XInvoiceRoot(name: 'Doc')] #[XInvoiceNamespace(uri: 'urn:test:doc')] class ($value) {
            public function __construct(
                #[XInvoiceElement(name: 'Value')]
                public float $value,
            ) {}
        };

        $previous = ini_set('precision', '3');
        try {
            $xpath = $this->load(new DocumentBuilder()->build($document));
        } finally {
            ini_set('precision', $previous);
        }

        $this->assertSame(['Value=' . $expected], $this->children($xpath));
    }

    #[Test]
    public function rejectsMisusedMappingAttribute() : void
    {
        $document = new #[XInvoiceRoot(name: 'Doc')] #[XInvoiceNamespace(uri: 'urn:test:doc')] class {
            #[XInvoiceAttribute(name: 'version')]
            public const string VERSION = '1';
        };

        $this->expectException(DocumentBuilderException::class);
        $this->expectExceptionMessage('Invalid mapping on');

        new DocumentBuilder()->build($document);
    }

}
