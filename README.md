# acat-x-invoice

E-Rechnungen nach **XRechnung 3.0** in der **UBL-2.1-Syntax** aus PHP-Objekten erzeugen.

Die Bibliothek besteht aus zwei Teilen:

- **Mapping-Engine** (`XInvoice\Mapping`, `XInvoice\Builder`): PHP-8-Attribute an Klassen, Eigenschaften und
  Konstanten beschreiben, welches XML-Element oder -Attribut ein Wert wird. Der `DocumentBuilder` liest die Attribute
  per Reflection und schreibt das XML-Dokument.
- **XRechnung-Modell** (`XInvoice\XRechnung`): fertige, unveränderliche Klassen für Rechnung (`Invoice`), Gutschrift
  (`CreditNote`) und alle Gruppen der EN 16931, in UBL-Reihenfolge abgebildet. Die Docblocks nennen zu jedem Wert die
  Business-Term-Nummer (BT-…/BG-…).

Die erzeugten Dokumente werden in den Tests mit dem
[KoSIT-Validator](https://github.com/itplr-kosit/validator) und der
[XRechnung-Konfiguration](https://github.com/itplr-kosit/validator-configuration-xrechnung) geprüft (UBL-Schema,
EN-16931- und XRechnung-Schematron).

## Voraussetzungen

- PHP 8.4 oder neuer mit `ext-dom` und `ext-mbstring`
- [`psr/log`](https://github.com/php-fig/log) ^3.0 (optional einen PSR-3-Logger übergeben)
- Für die Validierungstests: Java 11 oder neuer; zum Installieren des Validators bash, curl, unzip und
  `sha256sum` oder `shasum`

## Installation

Das Paket ist nicht auf Packagist. Mit Composer direkt aus GitHub:

```bash
composer config repositories.acat-x-invoice vcs https://github.com/f-3-l-i-x/acat-x-invoice
composer require acat/invoice:dev-main
```

## Schnellstart

Eine vollständige Rechnung über eine umsatzsteuerfreie Bildungsleistung, die der KoSIT-Validator ohne Fehler und
Warnungen annimmt:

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
    buyerReference: '04011000-12345-34',         // Leitweg-ID oder andere Käuferreferenz (BT-10)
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
        code: '58',                                // SEPA-Überweisung
        paymentId: 'R-2025-0001',
        payeeFinancialAccount: new FinancialAccount('DE02120300000000202051', 'Muster-Akademie gGmbH'),
    )],
    paymentTerms: new PaymentTerms('Zahlbar innerhalb von 14 Tagen ohne Abzug.'),
);

echo new DocumentBuilder()->build($invoice);
```

`DocumentBuilder` nimmt optional einen PSR-3-Logger und einen Schalter für eingerücktes oder kompaktes XML:
`new DocumentBuilder($logger, formatOutput: false)`. Fehler in der Abbildung meldet er als
`XInvoice\Exception\DocumentBuilderException`, falsche Werte im Modell (z. B. eine Liste mit Objekten des falschen
Typs) die Konstruktoren als `InvalidArgumentException`.

### Weitere Beispiele

Skonto nach XRechnung (BT-20) als maschinenlesbare Zeile in den Zahlungsbedingungen:

```php
new PaymentTerms(PaymentTerms::skonto(days: 7, percent: '2.00', baseAmount: '500.00'));
// "#SKONTO#TAGE=7#PROZENT=2.00#BASISBETRAG=500.00#\n"
```

Anhänge und Verweise (BG-24):

```php
use XInvoice\XRechnung\Reference\AdditionalDocumentReference;
use XInvoice\XRechnung\Type\BinaryObject;

$additionalDocumentReferences = [
    AdditionalDocumentReference::embedded('Anlage-1', BinaryObject::fromContent($csv, 'text/csv', 'anlage.csv')),
    AdditionalDocumentReference::external('Nachweis', 'https://example.org/nachweis.pdf'),
    AdditionalDocumentReference::invoicedObject('Z-0815', 'AAJ'),
];
```

Eine Gutschrift (`CreditNote`, Typ 381) wird genauso aufgebaut, mit `CreditNoteLine` statt `InvoiceLine` und meist
mit einem Verweis auf die ursprüngliche Rechnung (`billingReferences: [new BillingReference('R-2025-0001',
'2025-04-10')]`).

Weitere vollständige Rechnungen, darunter Rabatte und Zuschläge, Lastschrift, Reverse Charge und das Beispiel 02.05a
der XRechnung-Testsuite, stehen in [`test/XRechnung/Fixture/SampleInvoices.php`](test/XRechnung/Fixture/SampleInvoices.php).

## Was das Modell abdeckt

| Bereich | Klassen |
| --- | --- |
| Dokument | `Invoice`, `CreditNote`, `Code\InvoiceTypeCode` |
| Parteien | `Party\Party`, `PostalAddress`, `PartyLegalEntity`, `PartyTaxScheme`, `PartyIdentification`, `Contact`, `PayeeParty`, `TaxRepresentativeParty`, `Delivery` |
| Zahlung | `Payment\PaymentMeans`, `FinancialAccount`, `CardAccount`, `PaymentMandate`, `PaymentTerms`, `LegalMonetaryTotal` |
| Steuer | `Tax\TaxTotal`, `TaxSubtotal`, `TaxCategory`, `TaxCategoryRate`, `Code\VatCategory` |
| Positionen | `Line\InvoiceLine`, `CreditNoteLine`, `Item`, `ItemClassificationCode`, `ItemProperty`, `Price`, `ObjectIdentifier` |
| Verweise | `Reference\AdditionalDocumentReference`, `Attachment`, `BillingReference`, `OrderReference` |
| Rabatte und Zuschläge | `AllowanceCharge` (Dokument, Position, Preisnachlass) |
| Grundtypen | `Type\Amount`, `Quantity`, `Identifier`, `Period`, `BinaryObject` |

Standardwerte: `customizationId` ist XRechnung 3.0 (`Invoice::XRECHNUNG_3_0`), `profileId` das Peppol-Billing-Profil.

Der Befreiungsgrund einer Steuerkategorie (BT-120, BT-121) gehört nur in die Steueraufschlüsselung. Wird eine
`TaxCategory` an einer Position (`Item`) oder an einem Rabatt oder Zuschlag übergeben, schreibt das Modell davon nur
Kategorie und Satz (`TaxCategoryRate`).

## Was das Modell nicht prüft

Die Konstruktoren prüfen Typen und einige Regeln, die sich an einem einzelnen Objekt entscheiden lassen. Sie rechnen
aber nicht nach: Summen, Steuerbeträge und die Geschäftsregeln BR-*/BR-CO-*/BR-DE-* müssen stimmen, bevor die
Rechnung gebaut wird.

Beträge, Mengen und Prozentsätze am besten als Zeichenkette übergeben (`'450.00'`): Sie werden dann unverändert
geschrieben. `int` und `float` werden auch angenommen, ein `float` aber als kürzeste exakte Dezimalzahl geschrieben,
sodass Rechenfehler ins Dokument gelangen (`0.1 + 0.2` ergibt `0.30000000000000004`).

Auch die Zahlungsangaben (`paymentMeans`) sind im Konstruktor optional, obwohl XRechnung sie verlangt (BR-DE-1).
Erzeugte Rechnungen deshalb vor dem Versand validieren, zum Beispiel mit dem KoSIT-Validator (siehe unten).

## Eigene Dokumente abbilden

Die Engine ist nicht auf XRechnung beschränkt. Jede Klasse mit `XInvoiceRoot` und `XInvoiceNamespace` lässt sich
schreiben:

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

### Attribute

| Attribut | Ziel | Bedeutung |
| --- | --- | --- |
| `XInvoiceRoot(name = 'Invoice')` | Klasse | Wurzelelement des Dokuments. |
| `XInvoiceNamespace(uri, prefix = null)` | Klasse, wiederholbar | Namensraum; ohne Präfix der Standard-Namensraum. Jedes verwendete Präfix muss deklariert sein. |
| `XInvoiceElement(name, prefix = null)` | Eigenschaft, Konstante, Klasse; wiederholbar | Element. Mehrere an einem Wert bilden einen Pfad (`cac:Party/cbc:EndpointID`); gleiche Zwischenelemente eines Objekts werden zusammengelegt. An einer Klasse: das eigene Element ihrer Objekte. |
| `XInvoiceAttribute(name, target = null, prefix = null)` | Eigenschaft | XML-Attribut. Ohne `target` am Element des Objekts, mit `target` am Element mit diesem Namen oder Pfad im selben Objekt. |
| `XInvoiceValue` | Eigenschaft | Textinhalt des eigenen Elements des Objekts, etwa ein Betrag mit `currencyID`. |

### Regeln

- **Reihenfolge:** Die Elemente stehen in der Reihenfolge der Deklaration, von der obersten Elternklasse abwärts, je
  Klasse erst Konstanten, dann Eigenschaften. Eine in der Unterklasse überschriebene Eigenschaft behält ihre Position.
  Eigenschaften aus Traits folgen nach den eigenen Eigenschaften der Klasse.
- **Fehlende Werte:** `null`, `''`, `[]` und nicht initialisierte Eigenschaften erzeugen kein Element. Elemente ohne
  Text, Attribute und Kinder werden entfernt. Fehlt der `XInvoiceValue`-Wert eines Objekts, fällt das ganze Objekt
  samt Attributen weg.
- **Listen:** Jeder Eintrag wird ein eigenes Element mit dem letzten Namen des Pfads. Zwischenelemente des Pfads
  werden einmal angelegt und von allen Einträgen geteilt: Ein Pfad `cac:W/cbc:Item` mit zwei Einträgen ergibt
  `<cac:W><cbc:Item>a</cbc:Item><cbc:Item>b</cbc:Item></cac:W>`.
- **Objekte ohne Abbildung an der Eigenschaft** werden nur verfolgt, wenn sie selbst abgebildet sind oder eine Liste
  solcher Objekte enthalten. Hilfseigenschaften ohne Attribut bleiben unbeachtet.
- **Werte:** `bool` → `true`/`false`, `BackedEnum` → Wert, `UnitEnum` → Name, `DateTimeInterface` → `Y-m-d`,
  `Stringable` → Zeichenkette. `float` wird als kürzeste exakte Dezimalzahl geschrieben, unabhängig von
  `precision` in der php.ini; `INF` und `NAN` werden abgelehnt.
- **Abgelehnt** (`DocumentBuilderException`): fehlendes `XInvoiceRoot`, nicht deklariertes Präfix, unbekanntes oder
  mehrdeutiges `target`, gemischte Abbildung an einer Eigenschaft, Zyklen, Objekte ohne Abbildung und ohne
  Textform, ungültiges UTF-8 und in XML nicht erlaubte Zeichen.

## Validierung mit dem KoSIT-Validator

```bash
composer validator:install
composer test
```

`composer validator:install` lädt den KoSIT-Validator 1.6.3 und die XRechnung-Konfiguration 3.0.2 (Stand
2026-08-31) nach `tools/kosit/` und prüft die SHA-256-Summen. Eine vorhandene Installation wird erst ersetzt, wenn
der neue Download vollständig und geprüft ist. Der Test `test/XRechnung/KositValidationTest.php`
validiert damit die Beispielrechnungen und schlägt bei jedem Fehler und jeder Warnung des Validators fehl. Ohne
Validator oder ohne Java wird er übersprungen. Eine eigene Installation geht über die Umgebungsvariablen
`KOSIT_VALIDATOR_JAR` und `KOSIT_VALIDATOR_SCENARIOS`.

Eine einzelne Datei lässt sich auch direkt prüfen:

```bash
java -jar tools/kosit/validator-1.6.3-standalone.jar \
    -s tools/kosit/configuration/scenarios.xml -r tools/kosit/configuration \
    -o build/validation rechnung.xml
```

## Entwicklung

```bash
composer install
composer test
```

## Lizenz

MIT, siehe [LICENSE](LICENSE).

Testdaten von Dritten:

- `test/resources/02.05a-INVOICE_ubl.xml` stammt aus der
  [XRechnung-Testsuite](https://github.com/itplr-kosit/xrechnung-testsuite) der KoSIT (Apache-2.0).
- `test/resources/UBL-CreditNote-2.1.xsd` ist Teil von [OASIS UBL 2.1](http://docs.oasis-open.org/ubl/os-UBL-2.1/),
  Copyright © OASIS Open 2013.
