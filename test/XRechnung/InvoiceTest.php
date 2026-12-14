<?php

declare(strict_types=1);

namespace Test\XRechnung;

use DOMXPath;
use DOMDocument;
use stdClass;
use InvalidArgumentException;
use XInvoice\XRechnung\Invoice;
use PHPUnit\Framework\TestCase;
use XInvoice\XRechnung\Line\Item;
use XInvoice\XRechnung\Line\Price;
use XInvoice\XRechnung\Type\Amount;
use XInvoice\XRechnung\Type\Period;
use XInvoice\XRechnung\Party\Party;
use XInvoice\Builder\DocumentBuilder;
use XInvoice\XRechnung\AllowanceCharge;
use XInvoice\XRechnung\Code\VatCategory;
use XInvoice\XRechnung\Party\Contact;
use XInvoice\XRechnung\Party\Delivery;
use XInvoice\XRechnung\Tax\TaxCategory;
use XInvoice\XRechnung\Tax\TaxSubtotal;
use XInvoice\XRechnung\Tax\TaxTotal;
use XInvoice\XRechnung\Type\Quantity;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\DataProvider;
use XInvoice\XRechnung\Line\InvoiceLine;
use XInvoice\XRechnung\Party\PayeeParty;
use XInvoice\XRechnung\Type\Identifier;
use XInvoice\XRechnung\Type\BinaryObject;
use XInvoice\XRechnung\Party\PostalAddress;
use XInvoice\XRechnung\Code\InvoiceTypeCode;
use XInvoice\XRechnung\Party\PartyTaxScheme;
use XInvoice\XRechnung\Payment\PaymentMeans;
use XInvoice\XRechnung\Payment\PaymentTerms;
use XInvoice\XRechnung\Party\PartyLegalEntity;
use XInvoice\XRechnung\Payment\FinancialAccount;
use XInvoice\XRechnung\Reference\OrderReference;
use XInvoice\XRechnung\Payment\LegalMonetaryTotal;
use XInvoice\XRechnung\Reference\BillingReference;
use XInvoice\XRechnung\Party\TaxRepresentativeParty;
use XInvoice\XRechnung\Reference\AdditionalDocumentReference;

class InvoiceTest extends TestCase
{

    private const string RESOURCES = __DIR__ . '/../resources/';
    private const string NS_INVOICE = 'urn:oasis:names:specification:ubl:schema:xsd:Invoice-2';
    private const string NS_CAC = 'urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2';
    private const string NS_CBC = 'urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2';
    private const string NS_CEC = 'urn:oasis:names:specification:ubl:schema:xsd:CommonExtensionComponents-2';

    #[Test]
    public function rebuildsTheXRechnungTestSuiteInvoice() : void
    {
        $expected = $this->load((string)file_get_contents(self::RESOURCES . '02.05a-INVOICE_ubl.xml'));
        // The test file declares the extension namespace (cec) without using it; the model does not write it.
        $expected->document->documentElement->removeAttributeNS(self::NS_CEC, 'cec');

        $attachment = $expected->evaluate(
            'string(/inv:Invoice/cac:AdditionalDocumentReference/cac:Attachment/cbc:EmbeddedDocumentBinaryObject)'
        );
        $this->assertNotSame('', $attachment);

        $xml = new DocumentBuilder()->build(Fixture\SampleInvoices::testSuite0205a($attachment));

        $this->assertSame($expected->document->C14N(), $this->load($xml)->document->C14N());
    }

    #[Test]
    public function rebuildsTheInstallmentPlanInvoice() : void
    {
        $expected = $this->load((string)file_get_contents(self::RESOURCES . 'Invoice_with_installment_plan.xml'));
        // The file starts with two CustomizationIDs; UBL allows one. The first one is not part of the expectation.
        $first = $expected->query('/inv:Invoice/cbc:CustomizationID')->item(0);
        $first->parentNode->removeChild($first);

        $exempt = new TaxCategory(VatCategory::Exempt, '0');
        $invoice = new Invoice(
            id: 'R-2025-0001',
            issueDate: '2025-04-10',
            documentCurrencyCode: 'EUR',
            buyerReference: 'XRE-001',
            seller: new Party(
                endpointId: new Identifier('991-999999998', '0088'),
                postalAddress: new PostalAddress(
                    streetName: 'Straße des Absenders',
                    cityName: 'Musterhausen',
                    postalZone: '12345',
                    countryCode: 'DE',
                ),
                legalEntity: new PartyLegalEntity('Muster-Akademie gGmbH'),
                identifiers: [new Identifier('DE12345678', '0204')],
                name: 'Name des Absenders',
                taxSchemes: [PartyTaxScheme::vat('DE123456789')],
                contact: new Contact('Max Mustermann', '+49 421 000000', 'rechnung@example.org'),
            ),
            buyer: new Party(
                endpointId: new Identifier('991-999999999', '0088'),
                postalAddress: new PostalAddress(
                    streetName: 'Beispielweg 2',
                    cityName: 'Hannover',
                    postalZone: '30175',
                    countryCode: 'DE',
                ),
                // The file has no buyer PartyLegalEntity, although EN 16931 requires the buyer name (BT-44). An
                // empty registration name writes nothing, so the element is left out.
                legalEntity: new PartyLegalEntity(''),
                name: 'Beispiel-Kammer',
            ),
            taxTotals: [new TaxTotal(new Amount('0.00', 'EUR'), [
                new TaxSubtotal(
                    new Amount('450.00', 'EUR'),
                    new Amount('0.00', 'EUR'),
                    new TaxCategory(VatCategory::Exempt, '0', 'VATEX-EU-O'),
                ),
            ])],
            legalMonetaryTotal: new LegalMonetaryTotal(
                lineExtensionAmount: new Amount('450.00', 'EUR'),
                taxExclusiveAmount: new Amount('450.00', 'EUR'),
                taxInclusiveAmount: new Amount('450.00', 'EUR'),
                payableAmount: new Amount('450.00', 'EUR'),
            ),
            lines: [new InvoiceLine(
                id: '1',
                quantity: new Quantity('1', 'HUR'),
                lineExtensionAmount: new Amount('450.00', 'EUR'),
                item: new Item(
                    name: 'Teilnahme Modul Informatik, SoSe 2025, Teilnehmer:in Erika Musterfrau',
                    classifiedTaxCategory: $exempt,
                ),
                price: new Price(new Amount('450.00', 'EUR')),
            )],
            invoicePeriod: new Period('2025-04-01', '2025-09-30'),
            paymentMeans: [new PaymentMeans(
                code: '30',
                paymentId: 'R-2025-0001',
                payeeFinancialAccount: new FinancialAccount('DE02120300000000202051', 'Muster-Akademie gGmbH', 'BYLADEM1001'),
            )],
            paymentTerms: new PaymentTerms('Zahlung sofort fällig'),
            customizationId: 'urn:cen.eu:en16931:2017#compliant#urn:xeinkauf.de:kosit:xrechnung_2.3',
        );

        $xml = new DocumentBuilder()->build($invoice);

        $this->assertSame($expected->document->C14N(), $this->load($xml)->document->C14N());
    }

    #[Test]
    public function writesAllOptionalElementsInUblOrder() : void
    {
        $xpath = $this->load(new DocumentBuilder()->build($this->fullInvoice()));

        $this->assertSame(
            ['cbc:CustomizationID', 'cbc:ProfileID', 'cbc:ID', 'cbc:IssueDate', 'cbc:DueDate', 'cbc:InvoiceTypeCode',
             'cbc:Note', 'cbc:Note', 'cbc:TaxPointDate', 'cbc:DocumentCurrencyCode', 'cbc:TaxCurrencyCode',
             'cbc:AccountingCost', 'cbc:BuyerReference', 'cac:InvoicePeriod', 'cac:OrderReference',
             'cac:BillingReference', 'cac:BillingReference', 'cac:DespatchDocumentReference',
             'cac:ReceiptDocumentReference', 'cac:OriginatorDocumentReference', 'cac:ContractDocumentReference',
             'cac:AdditionalDocumentReference', 'cac:AdditionalDocumentReference', 'cac:ProjectReference',
             'cac:AccountingSupplierParty', 'cac:AccountingCustomerParty', 'cac:PayeeParty',
             'cac:TaxRepresentativeParty', 'cac:Delivery', 'cac:PaymentMeans', 'cac:PaymentTerms',
             'cac:AllowanceCharge', 'cac:TaxTotal', 'cac:TaxTotal', 'cac:LegalMonetaryTotal', 'cac:InvoiceLine',
             'cac:InvoiceLine'],
            $this->childNames($xpath, '/inv:Invoice')
        );

        $this->assertSame('urn:cen.eu:en16931:2017#compliant#urn:xeinkauf.de:kosit:xrechnung_3.0', $this->value($xpath, '/inv:Invoice/cbc:CustomizationID'));
        $this->assertSame('urn:fdc:peppol.eu:2017:poacc:billing:01:1.0', $this->value($xpath, '/inv:Invoice/cbc:ProfileID'));
        $this->assertSame('384', $this->value($xpath, '/inv:Invoice/cbc:InvoiceTypeCode'));
        $this->assertSame('2025-01-15', $this->value($xpath, '/inv:Invoice/cbc:TaxPointDate'));
        $this->assertSame('#ADU#Second note', $this->value($xpath, '/inv:Invoice/cbc:Note[2]'));
        $this->assertSame('D-1', $this->value($xpath, '/inv:Invoice/cac:DespatchDocumentReference/cbc:ID'));
        $this->assertSame('R-1', $this->value($xpath, '/inv:Invoice/cac:ReceiptDocumentReference/cbc:ID'));
        $this->assertSame('LOT-1', $this->value($xpath, '/inv:Invoice/cac:OriginatorDocumentReference/cbc:ID'));
        $this->assertSame('C-1', $this->value($xpath, '/inv:Invoice/cac:ContractDocumentReference/cbc:ID'));
        $this->assertSame('P-1', $this->value($xpath, '/inv:Invoice/cac:ProjectReference/cbc:ID'));
        $this->assertSame('Seller', $this->value($xpath, '/inv:Invoice/cac:AccountingSupplierParty/cac:Party/cac:PartyName/cbc:Name'));
        $this->assertSame('Buyer', $this->value($xpath, '/inv:Invoice/cac:AccountingCustomerParty/cac:Party/cac:PartyName/cbc:Name'));
        $this->assertSame('USD', $this->value($xpath, '/inv:Invoice/cac:TaxTotal[2]/cbc:TaxAmount/@currencyID'));
        $this->assertSame('2', $this->value($xpath, '/inv:Invoice/cac:InvoiceLine[2]/cbc:ID'));
    }

    #[Test]
    public function writesTheDocumentReferences() : void
    {
        $xpath = $this->load(new DocumentBuilder()->build($this->fullInvoice()));

        $this->assertSame(['cbc:ID', 'cbc:SalesOrderID'], $this->childNames($xpath, '/inv:Invoice/cac:OrderReference'));
        $this->assertSame('NA', $this->value($xpath, '/inv:Invoice/cac:OrderReference/cbc:ID'));
        $this->assertSame('SO-1', $this->value($xpath, '/inv:Invoice/cac:OrderReference/cbc:SalesOrderID'));

        $this->assertSame(['cac:InvoiceDocumentReference'], $this->childNames($xpath, '/inv:Invoice/cac:BillingReference[1]'));
        $this->assertSame(
            ['cbc:ID', 'cbc:IssueDate'],
            $this->childNames($xpath, '/inv:Invoice/cac:BillingReference[1]/cac:InvoiceDocumentReference')
        );
        $this->assertSame('2024-12-01', $this->value($xpath, '/inv:Invoice/cac:BillingReference[1]/cac:InvoiceDocumentReference/cbc:IssueDate'));
        $this->assertSame(['cbc:ID'], $this->childNames($xpath, '/inv:Invoice/cac:BillingReference[2]/cac:InvoiceDocumentReference'));

        $object = '/inv:Invoice/cac:AdditionalDocumentReference[1]';
        $this->assertSame(['cbc:ID', 'cbc:DocumentTypeCode'], $this->childNames($xpath, $object));
        $this->assertSame('OBJ-7', $this->value($xpath, $object . '/cbc:ID'));
        $this->assertSame('AAB', $this->value($xpath, $object . '/cbc:ID/@schemeID'));
        $this->assertSame('130', $this->value($xpath, $object . '/cbc:DocumentTypeCode'));

        $document = '/inv:Invoice/cac:AdditionalDocumentReference[2]';
        $this->assertSame(['cbc:ID', 'cbc:DocumentDescription', 'cac:Attachment'], $this->childNames($xpath, $document));
        $this->assertSame(['cac:ExternalReference'], $this->childNames($xpath, $document . '/cac:Attachment'));
        $this->assertSame('https://example.org/timesheet.pdf', $this->value($xpath, $document . '/cac:Attachment/cac:ExternalReference/cbc:URI'));
    }

    #[Test]
    public function writesAnEmbeddedAttachmentWithItsAttributes() : void
    {
        $reference = AdditionalDocumentReference::embedded(
            'A-1',
            BinaryObject::fromContent('hello', 'text/csv', 'a.csv'),
            'Data',
        );
        $xpath = $this->load(new DocumentBuilder()->build($this->minimalInvoice(additionalDocumentReferences: [$reference])));

        $binary = '/inv:Invoice/cac:AdditionalDocumentReference/cac:Attachment/cbc:EmbeddedDocumentBinaryObject';
        $this->assertSame(base64_encode('hello'), $this->value($xpath, $binary));
        $this->assertSame('text/csv', $this->value($xpath, $binary . '/@mimeCode'));
        $this->assertSame('a.csv', $this->value($xpath, $binary . '/@filename'));
    }

    #[Test]
    public function leavesOutEmptyOptionalElements() : void
    {
        $xpath = $this->load(new DocumentBuilder()->build($this->minimalInvoice(profileId: null)));

        $root = $xpath->document->documentElement;
        $this->assertSame('Invoice', $root->localName);
        $this->assertSame(self::NS_INVOICE, $root->namespaceURI);
        $this->assertSame(self::NS_CAC, $root->lookupNamespaceURI('cac'));
        $this->assertSame(self::NS_CBC, $root->lookupNamespaceURI('cbc'));
        $this->assertSame(
            ['cbc:CustomizationID', 'cbc:ID', 'cbc:IssueDate', 'cbc:InvoiceTypeCode', 'cbc:DocumentCurrencyCode',
             'cbc:BuyerReference', 'cac:AccountingSupplierParty', 'cac:AccountingCustomerParty', 'cac:TaxTotal',
             'cac:LegalMonetaryTotal', 'cac:InvoiceLine'],
            $this->childNames($xpath, '/inv:Invoice')
        );
        $this->assertSame('380', $this->value($xpath, '/inv:Invoice/cbc:InvoiceTypeCode'));
    }

    #[Test]
    public function rejectsAnInvoiceWithoutLines() : void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('$lines');

        $this->minimalInvoice(lines: []);
    }

    #[Test]
    public function rejectsMoreThanTwoTaxTotals() : void
    {
        $total = new TaxTotal(new Amount('0.00', 'EUR'));

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('$taxTotals');

        $this->minimalInvoice(taxTotals: [$total, $total, $total]);
    }

    #[Test]
    public function rejectsAWrongItemTypeInAList() : void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('$paymentMeans');

        $this->minimalInvoice(paymentMeans: [new PaymentTerms('x')]);
    }

    #[Test]
    public function writesTheVatPointDateCodeAsThirdChildOfTheInvoicePeriod() : void
    {
        $invoice = $this->minimalInvoice(invoicePeriod: new Period('2025-01-01', '2025-01-31', '432'));
        $xpath = $this->load(new DocumentBuilder()->build($invoice));

        $this->assertSame(
            ['cbc:StartDate', 'cbc:EndDate', 'cbc:DescriptionCode'],
            $this->childNames($xpath, '/inv:Invoice/cac:InvoicePeriod')
        );
        $this->assertSame('432', $this->value($xpath, '/inv:Invoice/cac:InvoicePeriod/cbc:DescriptionCode'));
    }

    #[Test]
    public function writesTheVatPointDateCodeWithoutPeriodDates() : void
    {
        $invoice = $this->minimalInvoice(invoicePeriod: new Period(descriptionCode: '35'));
        $xpath = $this->load(new DocumentBuilder()->build($invoice));

        $this->assertSame(['cbc:DescriptionCode'], $this->childNames($xpath, '/inv:Invoice/cac:InvoicePeriod'));
        $this->assertSame('35', $this->value($xpath, '/inv:Invoice/cac:InvoicePeriod/cbc:DescriptionCode'));
    }

    /**
     * @return iterable<string, array{string}> The list parameters of the constructor.
     */
    public static function listParameters() : iterable
    {
        yield 'notes' => ['notes'];
        yield 'billingReferences' => ['billingReferences'];
        yield 'additionalDocumentReferences' => ['additionalDocumentReferences'];
        yield 'paymentMeans' => ['paymentMeans'];
        yield 'allowanceCharges' => ['allowanceCharges'];
        yield 'taxTotals' => ['taxTotals'];
        yield 'lines' => ['lines'];
    }

    #[Test]
    #[DataProvider('listParameters')]
    public function rejectsAWrongItemInAList(string $parameter) : void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('$' . $parameter);

        $this->minimalInvoice(...[$parameter => [new stdClass()]]);
    }

    #[Test]
    public function rejectsANoteThatIsNotAString() : void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('$notes');

        $this->minimalInvoice(notes: ['First note', 42]);
    }

    #[Test]
    public function rejectsAnEmptyTaxTotalList() : void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('$taxTotals');

        $this->minimalInvoice(taxTotals: []);
    }

    private function line(string $id, string $quantity, string $amount, string $price, string $name, TaxCategory $tax) : InvoiceLine
    {
        return new InvoiceLine(
            id: $id,
            quantity: new Quantity($quantity, 'XPP'),
            lineExtensionAmount: new Amount($amount, 'EUR'),
            item: new Item(name: $name, classifiedTaxCategory: $tax),
            price: new Price(new Amount($price, 'EUR')),
        );
    }

    private function party(string $name) : Party
    {
        return new Party(
            endpointId: new Identifier(strtolower($name) . '@example.org', 'EM'),
            postalAddress: new PostalAddress(cityName: 'Bremen', postalZone: '28359', countryCode: 'DE'),
            legalEntity: new PartyLegalEntity($name),
            name: $name,
        );
    }

    /**
     * An invoice with only the mandatory values; the named arguments override or add values.
     */
    private function minimalInvoice(mixed ...$arguments) : Invoice
    {
        return new Invoice(...[
            'id' => 'INV-1',
            'issueDate' => '2025-01-31',
            'documentCurrencyCode' => 'EUR',
            'buyerReference' => '04011000-12345-34',
            'seller' => $this->party('Seller'),
            'buyer' => $this->party('Buyer'),
            'taxTotals' => [new TaxTotal(new Amount('19.00', 'EUR'), [
                new TaxSubtotal(new Amount('100.00', 'EUR'), new Amount('19.00', 'EUR'), new TaxCategory(VatCategory::Standard, '19')),
            ])],
            'legalMonetaryTotal' => new LegalMonetaryTotal(
                lineExtensionAmount: new Amount('100.00', 'EUR'),
                taxExclusiveAmount: new Amount('100.00', 'EUR'),
                taxInclusiveAmount: new Amount('119.00', 'EUR'),
                payableAmount: new Amount('119.00', 'EUR'),
            ),
            'lines' => [$this->line('1', '1', '100.00', '100.00', 'Service', new TaxCategory(VatCategory::Standard, '19'))],
            ...$arguments,
        ]);
    }

    /**
     * An invoice with every optional document level element set.
     */
    private function fullInvoice() : Invoice
    {
        $address = new PostalAddress(cityName: 'Bremen', postalZone: '28359', countryCode: 'DE');

        return $this->minimalInvoice(
            taxTotals: [
                new TaxTotal(new Amount('19.00', 'EUR'), [
                    new TaxSubtotal(new Amount('100.00', 'EUR'), new Amount('19.00', 'EUR'), new TaxCategory(VatCategory::Standard, '19')),
                ]),
                new TaxTotal(new Amount('20.50', 'USD')),
            ],
            lines: [
                $this->line('1', '1', '50.00', '50.00', 'Service A', new TaxCategory(VatCategory::Standard, '19')),
                $this->line('2', '1', '50.00', '50.00', 'Service B', new TaxCategory(VatCategory::Standard, '19')),
            ],
            typeCode: InvoiceTypeCode::Corrected,
            dueDate: '2025-02-28',
            notes: ['First note', '#ADU#Second note'],
            taxPointDate: '2025-01-15',
            taxCurrencyCode: 'USD',
            accountingCost: '4711',
            invoicePeriod: new Period('2025-01-01', '2025-01-31'),
            orderReference: OrderReference::salesOrder('SO-1'),
            billingReferences: [new BillingReference('INV-0', '2024-12-01'), new BillingReference('INV-00')],
            despatchDocumentReference: 'D-1',
            receiptDocumentReference: 'R-1',
            originatorDocumentReference: 'LOT-1',
            contractDocumentReference: 'C-1',
            additionalDocumentReferences: [
                AdditionalDocumentReference::invoicedObject('OBJ-7', 'AAB'),
                AdditionalDocumentReference::external('TS-1', 'https://example.org/timesheet.pdf', 'Timesheet'),
            ],
            projectReference: 'P-1',
            payeeParty: new PayeeParty('Factoring Ltd'),
            taxRepresentativeParty: new TaxRepresentativeParty('Representative', $address, PartyTaxScheme::vat('DE123456789')),
            delivery: new Delivery('2025-01-20'),
            paymentMeans: [new PaymentMeans(code: '58', payeeFinancialAccount: new FinancialAccount('DE75512108001245126199'))],
            paymentTerms: new PaymentTerms(PaymentTerms::skonto(7, '2.00')),
            allowanceCharges: [new AllowanceCharge(
                chargeIndicator: false,
                reason: 'Discount',
                amount: new Amount('0.00', 'EUR'),
                taxCategory: new TaxCategory(VatCategory::Standard, '19'),
            )],
        );
    }

    private function load(string $xml) : DOMXPath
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

    private function value(DOMXPath $xpath, string $query) : string
    {
        return $xpath->evaluate('string(' . $query . ')');
    }

}
