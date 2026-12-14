# acat-x-invoice

Create e-invoices according to **XRechnung 3.0** in **UBL 2.1 syntax** from PHP objects.

The library has two parts:

- **Mapping engine** (`XInvoice\Mapping`, `XInvoice\Builder`): PHP 8 attributes on classes, properties and constants
  describe which XML element or attribute a value becomes. The `DocumentBuilder` reads the attributes via reflection
  and writes the XML document.
- **XRechnung model** (`XInvoice\XRechnung`): ready-made, immutable classes for the invoice (`Invoice`), the credit
  note (`CreditNote`) and all groups of EN 16931, mapped in UBL order. The docblocks name the business term number
  (BT-…/BG-…) of every value.

The tests validate the generated documents with the
[KoSIT validator](https://github.com/itplr-kosit/validator) and the
[XRechnung configuration](https://github.com/itplr-kosit/validator-configuration-xrechnung) (UBL schema, EN 16931
and XRechnung Schematron).

## Requirements

- PHP 8.4 or newer with `ext-dom` and `ext-mbstring`
- [`psr/log`](https://github.com/php-fig/log) ^3.0 (a PSR-3 logger can be passed in, but is optional)
- For the validation tests: Java 11 or newer; to install the validator: bash, curl, unzip and `sha256sum` or
  `shasum`

## Installation

The package is not on Packagist. Install it with Composer directly from GitHub:

```bash
composer config repositories.acat-x-invoice vcs https://github.com/f-3-l-i-x/acat-x-invoice
composer require acat/invoice:dev-main
```

## Quick start

A complete invoice for a VAT-exempt educational service that the KoSIT validator accepts without errors or warnings:

```php
<?php

use XInvoice\Builder\DocumentBuilder;
use XInvoice\XRechnung\Code\VatCategory;
use XInvoice\XRechnung\Invoice;
use XInvoice\XRechnung\Line\InvoiceLine;
use XInvoice\XRechnung\Line\Item;
use XInvoice\XRechnung\Line\Price;
use XInvoice\XRechnung\Party\Contact;
use XInvoice\XRechnung\Party\Party;
use XInvoice\XRechnung\Party\PartyLegalEntity;
use XInvoice\XRechnung\Party\PartyTaxScheme;
use XInvoice\XRechnung\Party\PostalAddress;
use XInvoice\XRechnung\Payment\FinancialAccount;
use XInvoice\XRechnung\Payment\LegalMonetaryTotal;
use XInvoice\XRechnung\Payment\PaymentMeans;
use XInvoice\XRechnung\Payment\PaymentTerms;
use XInvoice\XRechnung\Tax\TaxCategory;
use XInvoice\XRechnung\Tax\TaxSubtotal;
use XInvoice\XRechnung\Tax\TaxTotal;
use XInvoice\XRechnung\Type\Amount;
use XInvoice\XRechnung\Type\Identifier;
use XInvoice\XRechnung\Type\Period;
use XInvoice\XRechnung\Type\Quantity;

require __DIR__ . '/vendor/autoload.php';

$exempt = new TaxCategory(VatCategory::Exempt, '0', 'VATEX-EU-132-1I');

$invoice = new Invoice(
    id: 'R-2025-0001',
    issueDate: '2025-04-10',
    documentCurrencyCode: 'EUR',
    buyerReference: '04011000-12345-34',         // Leitweg-ID or another buyer reference (BT-10)
    seller: new Party(
        endpointId: new Identifier('rechnung@example.org', 'EM'),
        postalAddress: new PostalAddress(
            streetName: 'Musterstraße 1',
            cityName: 'Bremen',
            postalZone: '28359',
            countryCode: 'DE',
        ),
        legalEntity: new PartyLegalEntity('Muster-Akademie gGmbH'),
        taxSchemes: [PartyTaxScheme::vat('DE123456789')],
        contact: new Contact('Max Mustermann', '+49 421 000000', 'max.mustermann@example.org'),
    ),
    buyer: new Party(
        endpointId: new Identifier('eingang@example.com', 'EM'),
        postalAddress: new PostalAddress(
            streetName: 'Beispielweg 2',
            cityName: 'Hannover',
            postalZone: '30175',
            countryCode: 'DE',
        ),
        legalEntity: new PartyLegalEntity('Beispiel-Kammer'),
    ),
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
        item: new Item(name: 'Kursgebühr Projektmanagement', classifiedTaxCategory: $exempt),
        price: new Price(new Amount('450.00', 'EUR')),
    )],
    invoicePeriod: new Period('2025-04-01', '2025-09-30'),
    paymentMeans: [new PaymentMeans(
        code: '58',                                // SEPA credit transfer
        paymentId: 'R-2025-0001',
        payeeFinancialAccount: new FinancialAccount('DE02120300000000202051', 'Muster-Akademie gGmbH'),
    )],
    paymentTerms: new PaymentTerms('Zahlbar innerhalb von 14 Tagen ohne Abzug.'),
);

echo new DocumentBuilder()->build($invoice);
```

`DocumentBuilder` optionally takes a PSR-3 logger and a switch for indented or compact XML:
`new DocumentBuilder($logger, formatOutput: false)`. It reports mapping errors as
`XInvoice\Exception\DocumentBuilderException`; the model's constructors report invalid values (for example a list
containing objects of the wrong type) as `InvalidArgumentException`.

### More examples

Early payment discount (Skonto) according to XRechnung (BT-20) as a machine-readable line in the payment terms:

```php
new PaymentTerms(PaymentTerms::skonto(days: 7, percent: '2.00', baseAmount: '500.00'));
// "#SKONTO#TAGE=7#PROZENT=2.00#BASISBETRAG=500.00#\n"
```

Attachments and references (BG-24):

```php
use XInvoice\XRechnung\Reference\AdditionalDocumentReference;
use XInvoice\XRechnung\Type\BinaryObject;

$additionalDocumentReferences = [
    AdditionalDocumentReference::embedded('Anlage-1', BinaryObject::fromContent($csv, 'text/csv', 'anlage.csv')),
    AdditionalDocumentReference::external('Nachweis', 'https://example.org/nachweis.pdf'),
    AdditionalDocumentReference::invoicedObject('Z-0815', 'AAJ'),
];
```

A credit note (`CreditNote`, type 381) is built the same way, with `CreditNoteLine` instead of `InvoiceLine` and
usually with a reference to the original invoice (`billingReferences: [new BillingReference('R-2025-0001',
'2025-04-10')]`).

More complete invoices, including allowances and charges, direct debit, reverse charge and example 02.05a of the
XRechnung test suite, are in [`test/XRechnung/Fixture/SampleInvoices.php`](test/XRechnung/Fixture/SampleInvoices.php).

## What the model covers

| Area | Classes |
| --- | --- |
| Document | `Invoice`, `CreditNote`, `Code\InvoiceTypeCode` |
| Parties | `Party\Party`, `PostalAddress`, `PartyLegalEntity`, `PartyTaxScheme`, `PartyIdentification`, `Contact`, `PayeeParty`, `TaxRepresentativeParty`, `Delivery` |
| Payment | `Payment\PaymentMeans`, `FinancialAccount`, `CardAccount`, `PaymentMandate`, `PaymentTerms`, `LegalMonetaryTotal` |
| Tax | `Tax\TaxTotal`, `TaxSubtotal`, `TaxCategory`, `TaxCategoryRate`, `Code\VatCategory` |
| Lines | `Line\InvoiceLine`, `CreditNoteLine`, `Item`, `ItemClassificationCode`, `ItemProperty`, `Price`, `ObjectIdentifier` |
| References | `Reference\AdditionalDocumentReference`, `Attachment`, `BillingReference`, `OrderReference` |
| Allowances and charges | `AllowanceCharge` (document, line, price discount) |
| Basic types | `Type\Amount`, `Quantity`, `Identifier`, `Period`, `BinaryObject` |

Defaults: `customizationId` is XRechnung 3.0 (`Invoice::XRECHNUNG_3_0`), `profileId` is the Peppol billing profile.

The exemption reason of a tax category (BT-120, BT-121) belongs in the VAT breakdown only. If a `TaxCategory` is
passed to a line (`Item`) or to an allowance or charge, the model writes only its category and rate
(`TaxCategoryRate`).

## What the model does not check

The constructors check types and some rules that can be decided on a single object. They do not do any arithmetic:
totals, tax amounts and the business rules BR-*/BR-CO-*/BR-DE-* must be correct before the invoice is built.

Amounts, quantities and percentages are best passed as strings (`'450.00'`); they are then written unchanged. `int`
and `float` are accepted too, but a `float` is written as the shortest exact decimal, so floating-point errors end up
in the document (`0.1 + 0.2` becomes `0.30000000000000004`).

The payment instructions (`paymentMeans`) are also optional in the constructor, although XRechnung requires them
(BR-DE-1). So validate generated invoices before sending them, for example with the KoSIT validator (see below).

## Mapping your own documents

The engine is not limited to XRechnung. Any class with `XInvoiceRoot` and `XInvoiceNamespace` can be written:

```php
use XInvoice\Builder\DocumentBuilder;
use XInvoice\Mapping\XInvoiceAttribute;
use XInvoice\Mapping\XInvoiceElement;
use XInvoice\Mapping\XInvoiceNamespace;
use XInvoice\Mapping\XInvoiceRoot;
use XInvoice\Mapping\XInvoiceValue;

final readonly class Money
{
    public function __construct(
        #[XInvoiceValue]
        public string $value,
        #[XInvoiceAttribute(name: 'currencyID')]
        public string $currency = 'EUR',
    ) {}
}

#[XInvoiceElement(name: 'Line', prefix: 'cac')]
final readonly class Line
{
    public function __construct(
        #[XInvoiceElement(name: 'ID', prefix: 'cbc')]
        public string $id,
        #[XInvoiceElement(name: 'Amount', prefix: 'cbc')]
        public Money $amount,
    ) {}
}

#[XInvoiceRoot(name: 'Order')]
#[XInvoiceNamespace(uri: 'urn:example:order')]
#[XInvoiceNamespace(uri: 'urn:example:cac', prefix: 'cac')]
#[XInvoiceNamespace(uri: 'urn:example:cbc', prefix: 'cbc')]
final readonly class Order
{
    #[XInvoiceElement(name: 'Version', prefix: 'cbc')]
    public const string VERSION = '1.0';

    /** @param list<Line> $lines */
    public function __construct(
        #[XInvoiceElement(name: 'ID', prefix: 'cbc')]
        public string $id,

        #[XInvoiceElement(name: 'Party', prefix: 'cac')]
        #[XInvoiceElement(name: 'EndpointID', prefix: 'cbc')]
        public string $endpoint,

        #[XInvoiceAttribute(name: 'schemeID', target: 'EndpointID')]
        public string $endpointScheme,

        public array $lines = [],

        #[XInvoiceElement(name: 'Note', prefix: 'cbc')]
        public ?string $note = null,
    ) {}
}

echo new DocumentBuilder()->build(new Order('A-1', 'mail@example.org', 'EM', [new Line('1', new Money('9.50'))]));
```

```xml
<?xml version="1.0" encoding="UTF-8"?>
<Order xmlns="urn:example:order" xmlns:cac="urn:example:cac" xmlns:cbc="urn:example:cbc">
  <cbc:Version>1.0</cbc:Version>
  <cbc:ID>A-1</cbc:ID>
  <cac:Party>
    <cbc:EndpointID schemeID="EM">mail@example.org</cbc:EndpointID>
  </cac:Party>
  <cac:Line>
    <cbc:ID>1</cbc:ID>
    <cbc:Amount currencyID="EUR">9.50</cbc:Amount>
  </cac:Line>
</Order>
```

### Attributes

| Attribute | Target | Meaning |
| --- | --- | --- |
| `XInvoiceRoot(name = 'Invoice')` | class | Root element of the document. |
| `XInvoiceNamespace(uri, prefix = null)` | class, repeatable | Namespace; without a prefix, the default namespace. Every prefix used must be declared. |
| `XInvoiceElement(name, prefix = null)` | property, constant, class; repeatable | Element. Several on one value form a path (`cac:Party/cbc:EndpointID`); identical intermediate elements of one object are merged. On a class: the own element of its objects. |
| `XInvoiceAttribute(name, target = null, prefix = null)` | property | XML attribute. Without `target` on the object's element, with `target` on the element with that name or path in the same object. |
| `XInvoiceValue` | property | Text content of the object's own element, for example an amount with `currencyID`. |

### Rules

- **Order:** Elements appear in declaration order, from the topmost parent class down; within each class constants
  come first, then properties. A property overridden in a subclass keeps its position. Properties from traits follow
  the class's own properties.
- **Missing values:** `null`, `''`, `[]` and uninitialised properties produce no element. Elements without text,
  attributes and children are removed. If an object's `XInvoiceValue` is missing, the whole object is dropped,
  including its attributes.
- **Lists:** Each entry becomes its own element with the last name of the path. Intermediate elements of the path are
  created once and shared by all entries: a path `cac:W/cbc:Item` with two entries gives
  `<cac:W><cbc:Item>a</cbc:Item><cbc:Item>b</cbc:Item></cac:W>`.
- **Objects in properties without a mapping** are only followed if they are mapped themselves or the property holds a
  list of such objects. Helper properties without an attribute are ignored.
- **Values:** `bool` → `true`/`false`, `BackedEnum` → its value, `UnitEnum` → its name, `DateTimeInterface` → `Y-m-d`,
  `Stringable` → string. A `float` is written as the shortest exact decimal, independent of `precision` in php.ini;
  `INF` and `NAN` are rejected.
- **Rejected** (`DocumentBuilderException`): a missing `XInvoiceRoot`, an undeclared prefix, an unknown or ambiguous
  `target`, mixed mapping attributes on one property, cycles, objects without a mapping and without a string form,
  invalid UTF-8 and characters that XML does not allow.

## Validation with the KoSIT validator

```bash
composer validator:install
composer test
```

`composer validator:install` downloads KoSIT validator 1.6.3 and XRechnung configuration 3.0.2 (release 2026-08-31)
to `tools/kosit/` and verifies their SHA-256 checksums. An existing installation is only replaced once the new
download is complete and verified. The test `test/XRechnung/KositValidationTest.php` uses it to validate the sample
invoices and fails on every error and every warning from the validator. Without the validator or without Java, the
test is skipped. To use your own installation, set the environment variables `KOSIT_VALIDATOR_JAR` and
`KOSIT_VALIDATOR_SCENARIOS`.

A single file can also be validated directly:

```bash
java -jar tools/kosit/validator-1.6.3-standalone.jar \
    -s tools/kosit/configuration/scenarios.xml -r tools/kosit/configuration \
    -o build/validation invoice.xml
```

## Development

```bash
composer install
composer test
```

## License

MIT, see [LICENSE](LICENSE).

Third-party test data:

- `test/resources/02.05a-INVOICE_ubl.xml` is taken from the KoSIT
  [XRechnung test suite](https://github.com/itplr-kosit/xrechnung-testsuite) (Apache-2.0).
- `test/resources/UBL-CreditNote-2.1.xsd` is part of [OASIS UBL 2.1](http://docs.oasis-open.org/ubl/os-UBL-2.1/),
  Copyright © OASIS Open 2013.
