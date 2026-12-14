<?php

declare(strict_types=1);

namespace Test\XRechnung;

use DOMXPath;
use DOMDocument;
use stdClass;
use InvalidArgumentException;
use XInvoice\XRechnung\CreditNote;
use PHPUnit\Framework\TestCase;
use XInvoice\XRechnung\Line\Item;
use XInvoice\XRechnung\Line\Price;
use XInvoice\XRechnung\Type\Amount;
use XInvoice\XRechnung\Type\Period;
use XInvoice\XRechnung\Party\Party;
use XInvoice\Builder\DocumentBuilder;
use XInvoice\XRechnung\Code\VatCategory;
use XInvoice\XRechnung\Tax\TaxCategory;
use XInvoice\XRechnung\Tax\TaxSubtotal;
use XInvoice\XRechnung\Tax\TaxTotal;
use XInvoice\XRechnung\Type\Quantity;
use PHPUnit\Framework\Attributes\Test;
use XInvoice\XRechnung\AllowanceCharge;
use XInvoice\XRechnung\Party\Delivery;
use XInvoice\XRechnung\Party\PayeeParty;
use XInvoice\XRechnung\Party\PartyTaxScheme;
use XInvoice\XRechnung\Party\TaxRepresentativeParty;
use PHPUnit\Framework\Attributes\DataProvider;
use XInvoice\XRechnung\Line\InvoiceLine;
use XInvoice\XRechnung\Type\Identifier;
use XInvoice\XRechnung\Line\CreditNoteLine;
use XInvoice\XRechnung\Party\PostalAddress;
use XInvoice\XRechnung\Payment\PaymentMeans;
use XInvoice\XRechnung\Payment\PaymentTerms;
use XInvoice\XRechnung\Party\PartyLegalEntity;
use XInvoice\XRechnung\Payment\FinancialAccount;
use XInvoice\XRechnung\Reference\OrderReference;
use XInvoice\XRechnung\Payment\LegalMonetaryTotal;
use XInvoice\XRechnung\Reference\BillingReference;
use XInvoice\XRechnung\Reference\AdditionalDocumentReference;

class CreditNoteTest extends TestCase
{

    private const string NS_CREDIT_NOTE = 'urn:oasis:names:specification:ubl:schema:xsd:CreditNote-2';
    private const string NS_CAC = 'urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2';
    private const string NS_CBC = 'urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2';

    #[Test]
    public function writesTheCreditNoteRootTypeCodeAndLines() : void
    {
        $xpath = $this->load(new DocumentBuilder()->build($this->creditNote()));

        $root = $xpath->document->documentElement;
        $this->assertSame('CreditNote', $root->nodeName);
        $this->assertSame(self::NS_CREDIT_NOTE, $root->namespaceURI);
        $this->assertSame(self::NS_CAC, $root->lookupNamespaceURI('cac'));
        $this->assertSame(self::NS_CBC, $root->lookupNamespaceURI('cbc'));

        $this->assertSame(
            ['cbc:CustomizationID', 'cbc:ProfileID', 'cbc:ID', 'cbc:IssueDate', 'cbc:CreditNoteTypeCode',
             'cbc:DocumentCurrencyCode', 'cbc:BuyerReference', 'cac:AccountingSupplierParty',
             'cac:AccountingCustomerParty', 'cac:TaxTotal', 'cac:LegalMonetaryTotal', 'cac:CreditNoteLine',
             'cac:CreditNoteLine'],
            $this->childNames($xpath, '/cn:CreditNote')
        );
        $this->assertSame('381', $this->value($xpath, '/cn:CreditNote/cbc:CreditNoteTypeCode'));
        $this->assertSame(0.0, $xpath->evaluate('count(//cbc:InvoiceTypeCode | //cac:InvoiceLine | //cbc:InvoicedQuantity)'));
        $this->assertSame(
            ['cbc:ID', 'cbc:CreditedQuantity', 'cbc:LineExtensionAmount', 'cac:Item', 'cac:Price'],
            $this->childNames($xpath, '/cn:CreditNote/cac:CreditNoteLine[1]')
        );
        $this->assertSame('2', $this->value($xpath, '/cn:CreditNote/cac:CreditNoteLine[2]/cbc:ID'));
    }

    #[Test]
    public function followsTheUblCreditNoteSequence() : void
    {
        $creditNote = $this->creditNote(
            notes: ['Return of goods'],
            taxPointDate: '2025-03-01',
            taxCurrencyCode: 'USD',
            accountingCost: '4711',
            invoicePeriod: new Period('2025-02-01', '2025-02-28'),
            orderReference: new OrderReference('PO-1'),
            billingReferences: [new BillingReference('INV-1', '2025-02-28')],
            despatchDocumentReference: 'D-1',
            receiptDocumentReference: 'R-1',
            originatorDocumentReference: 'LOT-1',
            contractDocumentReference: 'C-1',
            additionalDocumentReferences: [AdditionalDocumentReference::project('P-1')],
            paymentMeans: [new PaymentMeans(
                code: '58',
                dueDate: '2025-03-31',
                payeeFinancialAccount: new FinancialAccount('DE75512108001245126199'),
            )],
            payeeParty: new PayeeParty('Factoring Ltd'),
            taxRepresentativeParty: new TaxRepresentativeParty(
                'Representative',
                new PostalAddress(cityName: 'Bremen', postalZone: '28359', countryCode: 'DE'),
                PartyTaxScheme::vat('DE123456789'),
            ),
            delivery: new Delivery('2025-02-20'),
            paymentTerms: new PaymentTerms('Refund within 30 days'),
            allowanceCharges: [new AllowanceCharge(
                chargeIndicator: true,
                reason: 'Return handling',
                amount: new Amount('0.00', 'EUR'),
                taxCategory: new TaxCategory(VatCategory::Standard, '19'),
            )],
        );
        $xpath = $this->load(new DocumentBuilder()->build($creditNote));

        // In UBL 2.1 CreditNote, TaxPointDate precedes the type code and OriginatorDocumentReference follows
        // AdditionalDocumentReference; PayeeParty, TaxRepresentativeParty, Delivery, PaymentMeans, PaymentTerms and
        // AllowanceCharge follow the parties as in the invoice (test/resources/UBL-CreditNote-2.1.xsd).
        $this->assertSame(
            ['cbc:CustomizationID', 'cbc:ProfileID', 'cbc:ID', 'cbc:IssueDate', 'cbc:TaxPointDate',
             'cbc:CreditNoteTypeCode', 'cbc:Note', 'cbc:DocumentCurrencyCode', 'cbc:TaxCurrencyCode',
             'cbc:AccountingCost', 'cbc:BuyerReference', 'cac:InvoicePeriod', 'cac:OrderReference',
             'cac:BillingReference', 'cac:DespatchDocumentReference', 'cac:ReceiptDocumentReference',
             'cac:ContractDocumentReference', 'cac:AdditionalDocumentReference', 'cac:OriginatorDocumentReference',
             'cac:AccountingSupplierParty', 'cac:AccountingCustomerParty', 'cac:PayeeParty',
             'cac:TaxRepresentativeParty', 'cac:Delivery', 'cac:PaymentMeans', 'cac:PaymentTerms',
             'cac:AllowanceCharge', 'cac:TaxTotal', 'cac:LegalMonetaryTotal', 'cac:CreditNoteLine',
             'cac:CreditNoteLine'],
            $this->childNames($xpath, '/cn:CreditNote')
        );
        $this->assertSame('P-1', $this->value($xpath, '/cn:CreditNote/cac:AdditionalDocumentReference/cbc:ID'));
        $this->assertSame('50', $this->value($xpath, '/cn:CreditNote/cac:AdditionalDocumentReference/cbc:DocumentTypeCode'));
        $this->assertSame('2025-03-31', $this->value($xpath, '/cn:CreditNote/cac:PaymentMeans/cbc:PaymentDueDate'));
        $this->assertSame('INV-1', $this->value($xpath, '/cn:CreditNote/cac:BillingReference/cac:InvoiceDocumentReference/cbc:ID'));
    }

    #[Test]
    public function rejectsInvoiceLines() : void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('$lines');

        $this->creditNote(lines: [new InvoiceLine('1')]);
    }

    #[Test]
    public function rejectsACreditNoteWithoutLines() : void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('$lines');

        $this->creditNote(lines: []);
    }

    #[Test]
    public function rejectsMoreThanTwoTaxTotals() : void
    {
        $total = new TaxTotal(new Amount('0.00', 'EUR'));

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('$taxTotals');

        $this->creditNote(taxTotals: [$total, $total, $total]);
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

        $this->creditNote(...[$parameter => [new stdClass()]]);
    }

    #[Test]
    public function rejectsAnEmptyTaxTotalList() : void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('$taxTotals');

        $this->creditNote(taxTotals: []);
    }

    /**
     * A credit note with only the mandatory values; the named arguments override or add values.
     */
    private function creditNote(mixed ...$arguments) : CreditNote
    {
        $vat = new TaxCategory(VatCategory::Standard, '19');

        return new CreditNote(...[
            'id' => 'CN-1',
            'issueDate' => '2025-03-01',
            'documentCurrencyCode' => 'EUR',
            'buyerReference' => '04011000-12345-34',
            'seller' => $this->party('Seller'),
            'buyer' => $this->party('Buyer'),
            'taxTotals' => [new TaxTotal(new Amount('19.00', 'EUR'), [
                new TaxSubtotal(new Amount('100.00', 'EUR'), new Amount('19.00', 'EUR'), $vat),
            ])],
            'legalMonetaryTotal' => new LegalMonetaryTotal(
                lineExtensionAmount: new Amount('100.00', 'EUR'),
                taxExclusiveAmount: new Amount('100.00', 'EUR'),
                taxInclusiveAmount: new Amount('119.00', 'EUR'),
                payableAmount: new Amount('119.00', 'EUR'),
            ),
            'lines' => [$this->line('1', $vat), $this->line('2', $vat)],
            ...$arguments,
        ]);
    }

    private function line(string $id, TaxCategory $vat) : CreditNoteLine
    {
        return new CreditNoteLine(
            id: $id,
            quantity: new Quantity('1', 'C62'),
            lineExtensionAmount: new Amount('50.00', 'EUR'),
            item: new Item(name: 'Returned item ' . $id, classifiedTaxCategory: $vat),
            price: new Price(new Amount('50.00', 'EUR')),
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

    private function load(string $xml) : DOMXPath
    {
        $document = new DOMDocument();
        $document->preserveWhiteSpace = false;
        $this->assertTrue($document->loadXML($xml));
        $xpath = new DOMXPath($document);
        $xpath->registerNamespace('cn', self::NS_CREDIT_NOTE);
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
