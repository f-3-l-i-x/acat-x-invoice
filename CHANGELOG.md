# Changelog

Alle nennenswerten Änderungen an diesem Projekt werden hier dokumentiert.
Das Format orientiert sich an [Keep a Changelog](https://keepachangelog.com/de/1.1.0/),
die Versionierung an [Semantic Versioning](https://semver.org/lang/de/).

## [Unreleased]

Erste veröffentlichte Fassung.

### Added
- **XRechnung-3.0-Modell** in `XInvoice\XRechnung` für die UBL-2.1-Syntax: `Invoice` und `CreditNote` mit allen
  Gruppen der EN 16931 (Parteien, Lieferung, Zahlung, Steuer, Positionen, Verweise und Anhänge, Rabatte und
  Zuschläge). Alle Klassen sind unveränderlich, ihre Werte stehen in UBL-Reihenfolge, die Docblocks nennen die
  BT-/BG-Nummern.
  - Konstruktoren nehmen die Pflichtwerte zuerst und prüfen Listen auf den richtigen Typ.
  - `PaymentTerms::skonto()` erzeugt die Skonto-Zeile nach XRechnung (`#SKONTO#TAGE=…#PROZENT=…#`) und lehnt Werte
    mit mehr als zwei Nachkommastellen ab, statt zu runden.
  - Der Befreiungsgrund einer Steuerkategorie wird nur in der Steueraufschlüsselung geschrieben. An Positionen und
    an Rabatten oder Zuschlägen schreibt das Modell nur Kategorie und Satz (`TaxCategoryRate`), wie es die Regeln
    UBL-CR-480/481 und UBL-CR-600/601 verlangen.
  - Rabatte an Positionen dürfen keine Steuerkategorie haben, der Preisnachlass (`Price`) nur Betrag und Grundbetrag.
- **Mapping-Engine** für PHP-8-Attribute: `XInvoiceRoot`, `XInvoiceNamespace`, `XInvoiceElement` (wiederholbar als
  Pfad, an Eigenschaften, Konstanten und Klassen), `XInvoiceAttribute` (mit `target`) und `XInvoiceValue` (Textinhalt
  des eigenen Elements). `DocumentBuilder` als Einstieg: `new DocumentBuilder()->build($document)`.
- **Validierung mit dem KoSIT-Validator:** `composer validator:install` lädt Validator 1.6.3 und die
  XRechnung-Konfiguration 3.0.2 (2026-08-31) mit geprüften SHA-256-Summen nach `tools/kosit/`.
  `KositValidationTest` prüft fünf Beispielrechnungen gegen UBL-Schema, EN-16931- und XRechnung-Schematron und
  schlägt bei jedem Fehler und jeder Warnung fehl.
- Tests für Engine und Modell, darunter der Nachbau des Beispiels 02.05a der XRechnung-Testsuite.
- `README.md` und `LICENSE` (MIT).

### Changed
- Abhängigkeiten auf `psr/log` ^3.0 reduziert. `monolog/monolog` und `sabre/xml` wurden nicht verwendet und sind
  entfernt. `ext-mbstring` ist jetzt als Voraussetzung eingetragen, die Engine prüft damit die UTF-8-Kodierung.
- PHPUnit auf ^12.5.8 angehoben (CVE-2026-24765 betrifft 12.0 bis 12.5.7).
- `composer.json`: Lizenz MIT, Beschreibung und Schlagwörter; ohne `version`-Feld, die Version kommt aus Git.
- `phpunit.xml` auf das Schema von PHPUnit 12.5 umgestellt. Warnungen, Hinweise, Deprecations und riskante Tests
  lassen die Suite fehlschlagen.
- Testdaten verwenden nur Beispielwerte: Personen, Organisationen, Adressen, Kontaktdaten, Rechnungsnummern,
  Bankverbindungen und Steuernummern.

### Removed
- Die ersten Entwürfe `UblDocumentBuilder`, `UblDocument` und `StructureBuilder`. Ersetzt durch `DocumentBuilder`
  und das XRechnung-Modell.
- Die Beispiel-Dokumentklassen aus `src/Document`. Sie liegen jetzt als Test-Fixtures in `test/Document`.
- `bin/` ist nicht mehr versioniert. Composer legt die Programme dort bei `composer install` an.
