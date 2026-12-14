<?php

namespace Test\Builder;

use DOMXPath;
use DOMDocument;
use DateTimeImmutable;
use Test\Builder\Fixture\Line;
use PHPUnit\Framework\TestCase;
use Test\Builder\Fixture\Amount;
use Test\Builder\Fixture\Status;
use Test\Builder\Fixture\Document;
use Test\Builder\Fixture\Embedded;
use XInvoice\Mapping\XInvoiceRoot;
use XInvoice\Builder\DocumentBuilder;
use XInvoice\Mapping\XInvoiceElement;
use XInvoice\Mapping\XInvoiceNamespace;
use XInvoice\Mapping\XInvoiceAttribute;
use PHPUnit\Framework\Attributes\Test;
use XInvoice\Exception\DocumentBuilderException;

class DocumentBuilderTest extends TestCase
{

    private function load(string $xml) : DOMXPath
    {
        $document = new DOMDocument();
        $this->assertTrue($document->loadXML($xml));
        $xpath = new DOMXPath($document);
        $xpath->registerNamespace('d', 'urn:test:doc');
        $xpath->registerNamespace('cbc', 'urn:test:cbc');
        $xpath->registerNamespace('cac', 'urn:test:cac');

        return $xpath;
    }

    /**
     * @return list<string> The qualified names of the children of an element.
     */
    private function childNames(DOMXPath $xpath, string $query) : array
    {
        $names = [];
        foreach ($xpath->query($query . '/*') as $child) {
            $names[] = $child->nodeName;
        }

        return $names;
    }

    #[Test]
    public function writesRootWithAllNamespaces() : void
    {
        $xml = new DocumentBuilder()->build(new Document('1'));
        $xpath = $this->load($xml);

        $root = $xpath->document->documentElement;
        $this->assertSame('Doc', $root->nodeName);
        $this->assertSame('urn:test:doc', $root->namespaceURI);
        $this->assertSame('urn:test:cbc', $root->lookupNamespaceURI('cbc'));
        $this->assertSame('urn:test:cac', $root->lookupNamespaceURI('cac'));
    }

    #[Test]
    public function writesMembersInDocumentOrderAndSkipsEmptyValues() : void
    {
        $document = new Document(
            id: 'A-1',
            flag: false,
            rate: 0.00001,
            date: new DateTimeImmutable('2025-04-10 13:00:00'),
            status: Status::Open,
            notes: ['first', 'second'],
            endpointId: 'mail@example.org',
            endpointScheme: 'EM',
            partyName: 'Seller',
            embedded: new Embedded('x'),
            total: new Amount('10.50'),
            lines: [new Line('1', new Amount('1.00', 'USD')), new Line('2')],
        );

        $xpath = $this->load(new DocumentBuilder()->build($document));

        $this->assertSame(
            ['cbc:Version', 'cbc:ID', 'cbc:Flag', 'cbc:Rate', 'cbc:Date', 'cbc:Status', 'cbc:Note', 'cbc:Note',
             'cac:Party', 'cbc:Extra', 'cbc:Total', 'cac:Line', 'cac:Line'],
            $this->childNames($xpath, '/d:Doc')
        );
        $this->assertSame('1.0', $xpath->evaluate('string(/d:Doc/cbc:Version)'));
        $this->assertSame('false', $xpath->evaluate('string(/d:Doc/cbc:Flag)'));
        $this->assertSame('0.00001', $xpath->evaluate('string(/d:Doc/cbc:Rate)'));
        $this->assertSame('2025-04-10', $xpath->evaluate('string(/d:Doc/cbc:Date)'));
        $this->assertSame('open', $xpath->evaluate('string(/d:Doc/cbc:Status)'));
        $this->assertSame('second', $xpath->evaluate('string(/d:Doc/cbc:Note[2])'));
        $this->assertSame(0.0, $xpath->evaluate('count(/d:Doc/cbc:Empty)'));
    }

    #[Test]
    public function sharesWrapperElementsAndResolvesAttributeTargets() : void
    {
        $document = new Document(id: '1', endpointId: 'mail@example.org', endpointScheme: 'EM', partyName: 'Seller');
        $xpath = $this->load(new DocumentBuilder()->build($document));

        $this->assertSame(1.0, $xpath->evaluate('count(/d:Doc/cac:Party)'));
        $this->assertSame(['cbc:EndpointID', 'cac:PartyName'], $this->childNames($xpath, '/d:Doc/cac:Party'));
        $this->assertSame('EM', $xpath->evaluate('string(/d:Doc/cac:Party/cbc:EndpointID/@schemeID)'));
        $this->assertSame('Seller', $xpath->evaluate('string(/d:Doc/cac:Party/cac:PartyName/cbc:Name)'));
    }

    #[Test]
    public function writesValueObjectsAndRepeatedObjects() : void
    {
        $document = new Document(
            id: '1',
            total: new Amount('10.50'),
            lines: [new Line('1', new Amount('1.00', 'USD')), new Line('2')],
        );
        $xpath = $this->load(new DocumentBuilder()->build($document));

        $this->assertSame('10.50', $xpath->evaluate('string(/d:Doc/cbc:Total)'));
        $this->assertSame('EUR', $xpath->evaluate('string(/d:Doc/cbc:Total/@currencyID)'));
        $this->assertSame(2.0, $xpath->evaluate('count(/d:Doc/cac:Line)'));
        $this->assertSame('USD', $xpath->evaluate('string(/d:Doc/cac:Line[1]/cbc:Amount/@currencyID)'));
        $this->assertSame(['cbc:ID'], $this->childNames($xpath, '/d:Doc/cac:Line[2]'));
    }

    #[Test]
    public function escapesText() : void
    {
        $xpath = $this->load(new DocumentBuilder()->build(new Document(id: 'A & <B>')));

        $this->assertSame('A & <B>', $xpath->evaluate('string(/d:Doc/cbc:ID)'));
    }

    #[Test]
    public function removesElementsWithoutContent() : void
    {
        // The second line has neither ID nor amount, so its cac:Line is empty and removed.
        $document = new Document(id: '1', lines: [new Line('1'), new Line('')]);
        $xpath = $this->load(new DocumentBuilder()->build($document));

        $this->assertSame(1.0, $xpath->evaluate('count(/d:Doc/cac:Line)'));
        $this->assertSame('1', $xpath->evaluate('string(/d:Doc/cac:Line/cbc:ID)'));
    }

    #[Test]
    public function dropsValueObjectWithoutValueIncludingItsAttributes() : void
    {
        $document = new Document(id: '1', total: new Amount(''), lines: [new Line('1', new Amount('', 'USD'))]);
        $xpath = $this->load(new DocumentBuilder()->build($document));

        $this->assertSame(0.0, $xpath->evaluate('count(//cbc:Total)'));
        $this->assertSame(0.0, $xpath->evaluate('count(//cbc:Amount)'));
    }

    #[Test]
    public function skipsTargetedAttributeOfAbsentElement() : void
    {
        $document = new Document(id: '1', endpointScheme: 'EM', partyName: 'Seller');
        $xpath = $this->load(new DocumentBuilder()->build($document));

        $this->assertSame(0.0, $xpath->evaluate('count(//cbc:EndpointID)'));
        $this->assertSame(0.0, $xpath->evaluate('count(//@schemeID)'));
        $this->assertSame('Seller', $xpath->evaluate('string(/d:Doc/cac:Party/cac:PartyName/cbc:Name)'));
    }

    #[Test]
    public function rejectsDocumentWithoutRoot() : void
    {
        $this->expectException(DocumentBuilderException::class);
        $this->expectExceptionMessage('XInvoiceRoot');

        new DocumentBuilder()->build(new Line('1'));
    }

    #[Test]
    public function rejectsUndeclaredPrefix() : void
    {
        $document = new #[XInvoiceRoot(name: 'Doc')] #[XInvoiceNamespace(uri: 'urn:test:doc')] class {
            #[XInvoiceElement(name: 'ID', prefix: 'cbc')]
            public string $id = '1';
        };

        $this->expectException(DocumentBuilderException::class);
        $this->expectExceptionMessage('Prefix "cbc"');

        new DocumentBuilder()->build($document);
    }

    #[Test]
    public function rejectsUnknownAttributeTarget() : void
    {
        $document = new #[XInvoiceRoot(name: 'Doc')] #[XInvoiceNamespace(uri: 'urn:test:doc')] class {
            #[XInvoiceAttribute(name: 'schemeID', target: 'Missing')]
            public string $scheme = 'EM';
        };

        $this->expectException(DocumentBuilderException::class);
        $this->expectExceptionMessage('matches no element');

        new DocumentBuilder()->build($document);
    }

    #[Test]
    public function rejectsAmbiguousAttributeTarget() : void
    {
        $document = new #[XInvoiceRoot(name: 'Doc')] #[XInvoiceNamespace(uri: 'urn:test:doc')] class {
            #[XInvoiceElement(name: 'ID')]
            public array $ids = ['1', '2'];

            #[XInvoiceAttribute(name: 'schemeID', target: 'ID')]
            public string $scheme = 'EM';
        };

        $this->expectException(DocumentBuilderException::class);
        $this->expectExceptionMessage('matches 2 elements');

        new DocumentBuilder()->build($document);
    }

    #[Test]
    public function rejectsMixedMappingOnOneMember() : void
    {
        $document = new #[XInvoiceRoot(name: 'Doc')] #[XInvoiceNamespace(uri: 'urn:test:doc')] class {
            #[XInvoiceElement(name: 'ID')]
            #[XInvoiceAttribute(name: 'schemeID')]
            public string $id = '1';
        };

        $this->expectException(DocumentBuilderException::class);
        $this->expectExceptionMessage('mixes');

        new DocumentBuilder()->build($document);
    }

    #[Test]
    public function rejectsCycles() : void
    {
        $document = new #[XInvoiceRoot(name: 'Doc')] #[XInvoiceNamespace(uri: 'urn:test:doc')] class {
            #[XInvoiceElement(name: 'Self')]
            public ?object $self = null;
        };
        $document->self = $document;

        $this->expectException(DocumentBuilderException::class);
        $this->expectExceptionMessage('Cycle');

        new DocumentBuilder()->build($document);
    }

}
