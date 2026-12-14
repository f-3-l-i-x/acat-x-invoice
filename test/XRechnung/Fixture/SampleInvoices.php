<?php

declare(strict_types=1);

namespace Test\XRechnung\Fixture;

use XInvoice\XRechnung\Invoice;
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

use XInvoice\XRechnung\CreditNote;
use XInvoice\XRechnung\Line\CreditNoteLine;
use XInvoice\XRechnung\Line\ItemProperty;
use XInvoice\XRechnung\Line\ObjectIdentifier;
use XInvoice\XRechnung\Line\ItemClassificationCode;
use XInvoice\XRechnung\Payment\PaymentMandate;

/**
 * Invoices built with the model that are shared between tests.
 */
final class SampleInvoices
{

    /**
     * The XRechnung test suite invoice 02.05a, built with the model.
     *
     * @param   string  $attachment  The base64 content of the embedded PDF, read from the resource file.
     */
    public static function testSuite0205a(string $attachment) : Invoice
    {
        $standard = new TaxCategory(VatCategory::Standard, '19');
        $exempt = new TaxCategory(VatCategory::Exempt, '0');

        $lines = [];
        foreach ([
            ['1', '29.95', '29.95'], ['7', '139.65', '19.95'], ['1', '16', '16'], ['10', '329.5', '32.95'],
            ['1', '22.95', '22.95'], ['1', '12.95', '12.95'], ['1', '69.95', '69.95'], ['3', '128.85', '42.95'],
            ['6', '249.39', '41.5645'], ['1', '15', '15'], ['1', '10', '10'], ['1', '9.68', '9.6774'],
            ['1', '3.75', '3.75'], ['1', '7', '7'], ['24', '0', '0'], ['6', '0', '0'], ['1', '4.56', '4.564'],
            ['1', '20.05', '20.0542'], ['1', '3.45', '3.45'], ['1', '417.6', '417.6011'], ['1', '1.95', '1.9496'],
        ] as $index => [$quantity, $amount, $price]) {
            $number = (string)($index + 1);
            $lines[] = self::line($number, $quantity, $amount, $price, 'Produkt ' . $number, $standard);
        }
        $lines[] = self::line('22', '1', '0', '0', 'Fremdleistung Anbieter A', $exempt);
        $lines[] = self::line('23', '1', '0', '0', 'Fremdleistung Anbieter B', $exempt);

        return new Invoice(
            id: '1234567',
            issueDate: '2019-08-20',
            documentCurrencyCode: 'EUR',
            buyerReference: '90000000-03083-72',
            seller: new Party(
                endpointId: new Identifier('rechnungsausgang@test.com', 'EM'),
                postalAddress: new PostalAddress(
                    streetName: '[Seller address line 1]',
                    additionalStreetName: '[Seller address line 2]',
                    cityName: '[Seller city]',
                    postalZone: '12345',
                    countryCode: 'DE',
                ),
                legalEntity: new PartyLegalEntity(
                    '[Seller name]',
                    new Identifier('9823636820856', '0088'),
                    'Amtsgericht […], Geschäftsführer: […], Sitz der Gesellschaft […], Aufsichtsratvorsitzender: […]',
                ),
                identifiers: [new Identifier('0197842701377', '0088')],
                name: '[Seller trading name]',
                taxSchemes: [PartyTaxScheme::vat('ATU123456789'), PartyTaxScheme::taxNumber('123/456/789')],
                contact: new Contact('Tim Tester', '012 3456789', 'tim.tester@test.com'),
            ),
            buyer: new Party(
                endpointId: new Identifier('rechnungseingang@test.de', 'EM'),
                postalAddress: new PostalAddress(
                    streetName: '[Buyer address line 1]',
                    additionalStreetName: '[Buyer address line 2]',
                    cityName: '[Buyer city]',
                    postalZone: '98765',
                    addressLine: '[Buyer address line 3]',
                    countryCode: 'DE',
                ),
                legalEntity: new PartyLegalEntity('[Buyer name]', new Identifier('90000000-03083-72', '0204')),
                identifiers: [new Identifier('138')],
                name: '[Buyer name]',
                taxSchemes: [PartyTaxScheme::vat('DE12345ABC')],
                contact: new Contact('Tina Tester', '0800 123456', 'tester@test.de'),
            ),
            taxTotals: [new TaxTotal(new Amount('264.47', 'EUR'), [
                new TaxSubtotal(new Amount('1391.94', 'EUR'), new Amount('264.47', 'EUR'), $standard),
                new TaxSubtotal(
                    new Amount('920', 'EUR'),
                    new Amount('0', 'EUR'),
                    new TaxCategory(VatCategory::Exempt, '0', 'VATEX-EU-132-1A'),
                ),
            ])],
            legalMonetaryTotal: new LegalMonetaryTotal(
                lineExtensionAmount: new Amount('1492.23', 'EUR'),
                taxExclusiveAmount: new Amount('2311.94', 'EUR'),
                taxInclusiveAmount: new Amount('2576.41', 'EUR'),
                allowanceTotalAmount: new Amount('100.29', 'EUR'),
                chargeTotalAmount: new Amount('920', 'EUR'),
                payableAmount: new Amount('2576.41', 'EUR'),
            ),
            lines: $lines,
            dueDate: '2019-08-29',
            contractDocumentReference: '0000000752',
            additionalDocumentReferences: [AdditionalDocumentReference::embedded(
                '01_15_Anhang_01.pdf',
                new BinaryObject($attachment, 'application/pdf', '01_15_Anhang_01.pdf'),
                'Aufschlüsselung der einzelnen Leistungspositionen',
            )],
            paymentMeans: [new PaymentMeans(
                code: '58',
                paymentId: 'Deb. 12345 / Fact. 9876543',
                payeeFinancialAccount: new FinancialAccount('DE75512108001245126199', '[Payment account name]', '[BIC]'),
            )],
            paymentTerms: new PaymentTerms('Bitte überweisen Sie bis zum …'),
            allowanceCharges: [
                new AllowanceCharge(
                    chargeIndicator: true,
                    reason: 'Fremdleistung Anbieter',
                    multiplier: '100',
                    amount: new Amount('920', 'EUR'),
                    baseAmount: new Amount('920', 'EUR'),
                    taxCategory: $exempt,
                ),
                new AllowanceCharge(
                    chargeIndicator: false,
                    reasonCode: '103',
                    reason: 'Rabatte',
                    multiplier: '100',
                    amount: new Amount('100.29', 'EUR'),
                    baseAmount: new Amount('100.29', 'EUR'),
                    taxCategory: $standard,
                ),
            ],
        );
    }

    /**
     * A course fee of a university: one exempt line (education, Art. 132(1)(i) VAT directive), as in the
     * installment plan example, but complete.
     */
    public static function educationExempt() : Invoice
    {
        $exempt = new TaxCategory(VatCategory::Exempt, '0', 'VATEX-EU-132-1I');

        return new Invoice(
            id: 'R-2025-0001',
            issueDate: '2025-04-10',
            documentCurrencyCode: 'EUR',
            buyerReference: '04011000-12345-34',
            seller: self::seller(),
            buyer: self::buyer(),
            taxTotals: [new TaxTotal(new Amount('0.00', 'EUR'), [
                new TaxSubtotal(new Amount('450.00', 'EUR'), new Amount('0.00', 'EUR'), $exempt),
            ])],
            legalMonetaryTotal: new LegalMonetaryTotal(
                lineExtensionAmount: new Amount('450.00', 'EUR'),
                taxExclusiveAmount: new Amount('450.00', 'EUR'),
                taxInclusiveAmount: new Amount('450.00', 'EUR'),
                payableAmount: new Amount('450.00', 'EUR'),
            ),
            lines: [new InvoiceLine(
                id: '1',
                quantity: new Quantity('1', 'C62'),
                lineExtensionAmount: new Amount('450.00', 'EUR'),
                item: new Item(name: 'Teilnahme Modul Informatik, SoSe 2025', classifiedTaxCategory: $exempt),
                price: new Price(new Amount('450.00', 'EUR')),
            )],
            invoicePeriod: new Period('2025-04-01', '2025-09-30'),
            paymentMeans: [self::creditTransfer('R-2025-0001')],
            paymentTerms: new PaymentTerms('Zahlbar sofort ohne Abzug.'),
        );
    }

    /**
     * An invoice that uses most optional groups with consistent amounts:
     *
     * - Line 1: 2 h × 50.00 = 100.00, standard rate 19 %.
     * - Line 2: 1 × 450.00 − 10.00 line allowance = 440.00, exempt.
     * - Document allowance 5.00 at standard rate, charge 15.00 exempt (its exemption reason must not be written).
     * - Standard rated base 100.00 − 5.00 = 95.00, VAT 18.05; exempt base 440.00 + 15.00 = 455.00.
     * - Sum of lines 540.00, without VAT 550.00, with VAT 568.05, prepaid 68.05, payable 500.00.
     */
    public static function full() : Invoice
    {
        $standard = new TaxCategory(VatCategory::Standard, '19');
        $exempt = new TaxCategory(VatCategory::Exempt, '0', 'VATEX-EU-132-1I', 'Bildungsleistung');

        return new Invoice(
            id: 'R-2025-0815',
            issueDate: '2025-02-03',
            documentCurrencyCode: 'EUR',
            buyerReference: '04011000-12345-34',
            seller: self::seller(),
            buyer: self::buyer(),
            taxTotals: [new TaxTotal(new Amount('18.05', 'EUR'), [
                new TaxSubtotal(new Amount('95.00', 'EUR'), new Amount('18.05', 'EUR'), $standard),
                new TaxSubtotal(new Amount('455.00', 'EUR'), new Amount('0.00', 'EUR'), $exempt),
            ])],
            legalMonetaryTotal: new LegalMonetaryTotal(
                lineExtensionAmount: new Amount('540.00', 'EUR'),
                taxExclusiveAmount: new Amount('550.00', 'EUR'),
                taxInclusiveAmount: new Amount('568.05', 'EUR'),
                allowanceTotalAmount: new Amount('5.00', 'EUR'),
                chargeTotalAmount: new Amount('15.00', 'EUR'),
                prepaidAmount: new Amount('68.05', 'EUR'),
                payableAmount: new Amount('500.00', 'EUR'),
            ),
            lines: [
                new InvoiceLine(
                    id: '1',
                    note: 'Beratung vor Ort',
                    quantity: new Quantity('2', 'HUR'),
                    lineExtensionAmount: new Amount('100.00', 'EUR'),
                    accountingCost: 'KST-4711',
                    invoicePeriod: new Period('2025-01-13', '2025-01-14'),
                    orderLineReference: '1',
                    objectIdentifier: new ObjectIdentifier('AB-77', 'ABZ'),
                    item: new Item(
                        description: 'Beratungsleistung je angefangene Stunde',
                        name: 'Beratung',
                        buyersItemId: 'K-100',
                        sellersItemId: 'L-200',
                        standardItemId: new Identifier('4006381333931', '0160'),
                        originCountry: 'DE',
                        classifications: [new ItemClassificationCode('86101710', 'STI')],
                        classifiedTaxCategory: $standard,
                        properties: [new ItemProperty('Ort', 'Bremen')],
                    ),
                    price: new Price(
                        new Amount('50.00', 'EUR'),
                        new Quantity('1', 'HUR'),
                        new AllowanceCharge(
                            chargeIndicator: false,
                            amount: new Amount('5.00', 'EUR'),
                            baseAmount: new Amount('55.00', 'EUR'),
                        ),
                    ),
                ),
                new InvoiceLine(
                    id: '2',
                    quantity: new Quantity('1', 'C62'),
                    lineExtensionAmount: new Amount('440.00', 'EUR'),
                    allowanceCharges: [new AllowanceCharge(
                        chargeIndicator: false,
                        reasonCode: '95',
                        reason: 'Rabatt',
                        amount: new Amount('10.00', 'EUR'),
                    )],
                    item: new Item(name: 'Weiterbildung Projektmanagement', classifiedTaxCategory: $exempt),
                    price: new Price(new Amount('450.00', 'EUR')),
                ),
            ],
            dueDate: '2025-03-05',
            notes: ['#ADU#Bitte Rechnungsnummer bei Zahlung angeben.'],
            accountingCost: 'PSP-1234',
            invoicePeriod: new Period('2025-01-01', '2025-01-31'),
            orderReference: new OrderReference('B-2025-17', 'A-2025-03'),
            despatchDocumentReference: 'LS-1',
            receiptDocumentReference: 'WE-1',
            originatorDocumentReference: 'VG-2024-09',
            contractDocumentReference: 'V-2024-1',
            additionalDocumentReferences: [
                AdditionalDocumentReference::invoicedObject('Z-0815', 'AAJ'),
                AdditionalDocumentReference::external('Stundennachweis', 'https://example.org/stundennachweis.pdf', 'Stundennachweis Januar'),
                AdditionalDocumentReference::embedded(
                    'Anlage-1',
                    BinaryObject::fromContent('Anlage', 'text/csv', 'anlage.csv'),
                    'Positionsliste',
                ),
            ],
            projectReference: 'PR-42',
            payeeParty: new PayeeParty('Factoring GmbH', [new Identifier('DE98ZZZ09999999999', 'SEPA')]),
            delivery: new Delivery(
                actualDeliveryDate: '2025-01-14',
                locationId: new Identifier('4000001000005', '0088'),
                address: new PostalAddress(streetName: 'Musterstraße 1', cityName: 'Bremen', postalZone: '28359', countryCode: 'DE'),
                partyName: 'Muster-Akademie, Gebäude A',
            ),
            paymentMeans: [new PaymentMeans(
                code: '59',
                text: 'SEPA-Lastschrift',
                paymentId: 'R-2025-0815',
                paymentMandate: new PaymentMandate('MANDAT-1', 'DE02120300000000202051'),
            )],
            paymentTerms: new PaymentTerms(PaymentTerms::skonto(7, '2.00', '500.00')),
            allowanceCharges: [
                new AllowanceCharge(
                    chargeIndicator: false,
                    reasonCode: '95',
                    reason: 'Treuerabatt',
                    amount: new Amount('5.00', 'EUR'),
                    taxCategory: $standard,
                ),
                new AllowanceCharge(
                    chargeIndicator: true,
                    reasonCode: 'FC',
                    reason: 'Fracht',
                    amount: new Amount('15.00', 'EUR'),
                    taxCategory: $exempt,
                ),
            ],
        );
    }

    /**
     * A credit note for one standard rated line that refers to the original invoice.
     */
    public static function creditNote() : CreditNote
    {
        $standard = new TaxCategory(VatCategory::Standard, '19');

        return new CreditNote(
            id: 'G-2025-0001',
            issueDate: '2025-02-10',
            documentCurrencyCode: 'EUR',
            buyerReference: '04011000-12345-34',
            seller: self::seller(),
            buyer: self::buyer(),
            taxTotals: [new TaxTotal(new Amount('19.00', 'EUR'), [
                new TaxSubtotal(new Amount('100.00', 'EUR'), new Amount('19.00', 'EUR'), $standard),
            ])],
            legalMonetaryTotal: new LegalMonetaryTotal(
                lineExtensionAmount: new Amount('100.00', 'EUR'),
                taxExclusiveAmount: new Amount('100.00', 'EUR'),
                taxInclusiveAmount: new Amount('119.00', 'EUR'),
                payableAmount: new Amount('119.00', 'EUR'),
            ),
            lines: [new CreditNoteLine(
                id: '1',
                quantity: new Quantity('2', 'HUR'),
                lineExtensionAmount: new Amount('100.00', 'EUR'),
                item: new Item(name: 'Gutschrift Beratung', classifiedTaxCategory: $standard),
                price: new Price(new Amount('50.00', 'EUR')),
            )],
            invoicePeriod: new Period('2025-01-01', '2025-01-31'),
            billingReferences: [new BillingReference('R-2025-0815', '2025-02-03')],
            paymentMeans: [self::creditTransfer('G-2025-0001')],
        );
    }

    /**
     * A service to a business customer in another member state: reverse charge (AE).
     */
    public static function reverseCharge() : Invoice
    {
        $reverse = new TaxCategory(VatCategory::ReverseCharge, '0', 'VATEX-EU-AE', 'Steuerschuldnerschaft des Leistungsempfängers');

        return new Invoice(
            id: 'R-2025-0900',
            issueDate: '2025-03-01',
            documentCurrencyCode: 'EUR',
            buyerReference: 'PO-7781',
            seller: self::seller(),
            buyer: new Party(
                endpointId: new Identifier('invoices@example.nl', 'EM'),
                postalAddress: new PostalAddress(streetName: 'Kerkstraat 1', cityName: 'Amsterdam', postalZone: '1017 GA', countryCode: 'NL'),
                legalEntity: new PartyLegalEntity('Example B.V.'),
                taxSchemes: [PartyTaxScheme::vat('NL123456789B01')],
            ),
            taxTotals: [new TaxTotal(new Amount('0.00', 'EUR'), [
                new TaxSubtotal(new Amount('1000.00', 'EUR'), new Amount('0.00', 'EUR'), $reverse),
            ])],
            legalMonetaryTotal: new LegalMonetaryTotal(
                lineExtensionAmount: new Amount('1000.00', 'EUR'),
                taxExclusiveAmount: new Amount('1000.00', 'EUR'),
                taxInclusiveAmount: new Amount('1000.00', 'EUR'),
                payableAmount: new Amount('1000.00', 'EUR'),
            ),
            lines: [new InvoiceLine(
                id: '1',
                quantity: new Quantity('1', 'DAY'),
                lineExtensionAmount: new Amount('1000.00', 'EUR'),
                item: new Item(name: 'Workshop', classifiedTaxCategory: $reverse),
                price: new Price(new Amount('1000.00', 'EUR')),
            )],
            dueDate: '2025-03-31',
            invoicePeriod: new Period('2025-02-24', '2025-02-24'),
            paymentMeans: [self::creditTransfer('R-2025-0900')],
        );
    }

    private static function seller() : Party
    {
        return new Party(
            endpointId: new Identifier('rechnung@example.org', 'EM'),
            postalAddress: new PostalAddress(streetName: 'Musterstraße 1', cityName: 'Bremen', postalZone: '28359', countryCode: 'DE'),
            legalEntity: new PartyLegalEntity('Muster-Akademie gGmbH', companyLegalForm: 'Gemeinnützige GmbH'),
            name: 'Muster-Akademie',
            taxSchemes: [PartyTaxScheme::vat('DE123456789')],
            contact: new Contact('Max Muster', '+49 421 000000', 'max.muster@example.org'),
        );
    }

    private static function buyer() : Party
    {
        return new Party(
            endpointId: new Identifier('rechnungseingang@example.com', 'EM'),
            postalAddress: new PostalAddress(streetName: 'Beispielweg 2', cityName: 'Hannover', postalZone: '30175', countryCode: 'DE'),
            legalEntity: new PartyLegalEntity('Beispiel-Kammer'),
            contact: new Contact('Erika Beispiel', '+49 511 0000', 'erika.beispiel@example.com'),
        );
    }

    private static function creditTransfer(string $paymentId) : PaymentMeans
    {
        return new PaymentMeans(
            code: '58',
            text: 'SEPA-Überweisung',
            paymentId: $paymentId,
            payeeFinancialAccount: new FinancialAccount('DE75512108001245126199', 'Muster-Akademie gGmbH', 'SOLADEST600'),
        );
    }

    private static function line(string $id, string $quantity, string $amount, string $price, string $name, TaxCategory $tax) : InvoiceLine
    {
        return new InvoiceLine(
            id: $id,
            quantity: new Quantity($quantity, 'XPP'),
            lineExtensionAmount: new Amount($amount, 'EUR'),
            item: new Item(name: $name, classifiedTaxCategory: $tax),
            price: new Price(new Amount($price, 'EUR')),
        );
    }

}
