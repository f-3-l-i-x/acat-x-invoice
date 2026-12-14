<?php

declare(strict_types=1);

namespace Test\XRechnung\Party;

use stdClass;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\Test;
use XInvoice\XRechnung\Party\Party;
use XInvoice\XRechnung\Party\Contact;
use XInvoice\XRechnung\Type\Identifier;
use XInvoice\XRechnung\Party\PostalAddress;
use XInvoice\XRechnung\Party\PartyTaxScheme;
use XInvoice\XRechnung\Party\PartyLegalEntity;
use XInvoice\XRechnung\Party\PartyIdentification;

class PartyTest extends TestCase
{

    use BuildsUblFragment;

    private function seller() : Party
    {
        return new Party(
            endpointId: new Identifier('rechnungsausgang@test.com', 'EM'),
            postalAddress: new PostalAddress(
                streetName: '[Seller address line 1]',
                additionalStreetName: '[Seller address line 2]',
                cityName: '[Seller city]',
                postalZone: '12345',
                countryCode: 'DE',
            ),
            legalEntity: new PartyLegalEntity(
                registrationName: '[Seller name]',
                companyId: new Identifier('9823636820856', '0088'),
                companyLegalForm: 'Amtsgericht […], Geschäftsführer: […], Sitz der Gesellschaft […], Aufsichtsratvorsitzender: […]',
            ),
            identifiers: [new Identifier('0197842701377', '0088')],
            name: '[Seller trading name]',
            taxSchemes: [PartyTaxScheme::vat('ATU123456789'), PartyTaxScheme::taxNumber('123/456/789')],
            contact: new Contact('Tim Tester', '012 3456789', 'tim.tester@test.com'),
        );
    }

    private function buyer() : Party
    {
        return new Party(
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
            contact: new Contact(name: 'Tina Tester', telephone: '0800 123456', electronicMail: 'tester@test.de'),
        );
    }

    #[Test]
    public function writesSellerLikeTheReferenceInvoice() : void
    {
        $xpath = $this->xpath($this->buildXml($this->seller(), ['cac:AccountingSupplierParty', 'cac:Party']));
        $expected = $this->resource('02.05a-INVOICE_ubl.xml');

        $this->assertSame(
            $this->canonical($expected, '/inv:Invoice/cac:AccountingSupplierParty'),
            $this->canonical($xpath, '/inv:Invoice/cac:AccountingSupplierParty'),
        );
    }

    #[Test]
    public function writesBuyerLikeTheReferenceInvoice() : void
    {
        $xpath = $this->xpath($this->buildXml($this->buyer(), ['cac:AccountingCustomerParty', 'cac:Party']));
        $expected = $this->resource('02.05a-INVOICE_ubl.xml');

        $this->assertSame(
            $this->canonical($expected, '/inv:Invoice/cac:AccountingCustomerParty'),
            $this->canonical($xpath, '/inv:Invoice/cac:AccountingCustomerParty'),
        );
    }

    #[Test]
    public function writesChildrenInUblOrder() : void
    {
        $xpath = $this->xpath($this->buildXml($this->seller(), ['cac:AccountingSupplierParty', 'cac:Party']));

        $this->assertSame(
            ['cbc:EndpointID', 'cac:PartyIdentification', 'cac:PartyName', 'cac:PostalAddress', 'cac:PartyTaxScheme',
             'cac:PartyTaxScheme', 'cac:PartyLegalEntity', 'cac:Contact'],
            $this->childNames($xpath, '/inv:Invoice/cac:AccountingSupplierParty/cac:Party')
        );
        $this->assertSame(
            ['cbc:RegistrationName', 'cbc:CompanyID', 'cbc:CompanyLegalForm'],
            $this->childNames($xpath, '//cac:Party/cac:PartyLegalEntity')
        );
        $this->assertSame(
            ['cbc:Name', 'cbc:Telephone', 'cbc:ElectronicMail'],
            $this->childNames($xpath, '//cac:Party/cac:Contact')
        );
    }

    #[Test]
    public function writesEachIdentifierInItsOwnPartyIdentification() : void
    {
        $party = new Party(
            endpointId: new Identifier('0204:991-12345-67', '0204'),
            postalAddress: new PostalAddress(countryCode: 'DE'),
            legalEntity: new PartyLegalEntity('Seller GmbH'),
            identifiers: [
                new Identifier('4000001123452', '0088'),
                new PartyIdentification(new Identifier('DE98ZZZ09999999999', 'SEPA')),
            ],
        );
        $xpath = $this->xpath($this->buildXml($party, ['cac:AccountingSupplierParty', 'cac:Party']));

        $this->assertSame(2.0, $xpath->evaluate('count(//cac:Party/cac:PartyIdentification)'));
        $this->assertSame(1.0, $xpath->evaluate('count(//cac:Party/cac:PartyIdentification[1]/cbc:ID)'));
        $this->assertSame('0088', $xpath->evaluate('string(//cac:PartyIdentification[1]/cbc:ID/@schemeID)'));
        $this->assertSame('SEPA', $xpath->evaluate('string(//cac:PartyIdentification[2]/cbc:ID/@schemeID)'));
        $this->assertSame('DE98ZZZ09999999999', $xpath->evaluate('string(//cac:PartyIdentification[2]/cbc:ID)'));
        $this->assertSame('0204', $xpath->evaluate('string(//cac:Party/cbc:EndpointID/@schemeID)'));
    }

    #[Test]
    public function leavesOutOptionalParts() : void
    {
        $party = new Party(
            endpointId: new Identifier('buyer@example.org', 'EM'),
            postalAddress: new PostalAddress(cityName: 'Bremen', postalZone: '28359', countryCode: 'DE'),
            legalEntity: new PartyLegalEntity('Buyer AG'),
        );
        $xpath = $this->xpath($this->buildXml($party, ['cac:AccountingCustomerParty', 'cac:Party']));

        $this->assertSame(
            ['cbc:EndpointID', 'cac:PostalAddress', 'cac:PartyLegalEntity'],
            $this->childNames($xpath, '/inv:Invoice/cac:AccountingCustomerParty/cac:Party')
        );
        $this->assertSame(['cbc:RegistrationName'], $this->childNames($xpath, '//cac:Party/cac:PartyLegalEntity'));
    }

    #[Test]
    public function rejectsWrongIdentifierType() : void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('$identifiers');

        new Party(
            endpointId: new Identifier('x', 'EM'),
            postalAddress: new PostalAddress(countryCode: 'DE'),
            legalEntity: new PartyLegalEntity('X'),
            identifiers: ['plain string'],
        );
    }

    #[Test]
    public function rejectsWrongTaxSchemeType() : void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('$taxSchemes');

        new Party(
            endpointId: new Identifier('x', 'EM'),
            postalAddress: new PostalAddress(countryCode: 'DE'),
            legalEntity: new PartyLegalEntity('X'),
            taxSchemes: [new stdClass()],
        );
    }

}
