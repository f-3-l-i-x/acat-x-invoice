<?php

declare(strict_types=1);

namespace Test\XRechnung\Party;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\Test;
use XInvoice\XRechnung\Party\PostalAddress;
use XInvoice\XRechnung\Party\PartyTaxScheme;
use XInvoice\XRechnung\Party\TaxRepresentativeParty;

class TaxRepresentativePartyTest extends TestCase
{

    use BuildsUblFragment;

    #[Test]
    public function writesTaxRepresentativeInUblOrder() : void
    {
        $representative = new TaxRepresentativeParty(
            name: 'Steuervertreter GmbH',
            postalAddress: new PostalAddress(streetName: 'Weg 2', cityName: 'Wien', postalZone: '1010', countryCode: 'AT'),
            taxScheme: PartyTaxScheme::vat('ATU12345678'),
        );
        $xpath = $this->xpath($this->buildXml($representative));

        $this->assertSame(['cac:TaxRepresentativeParty'], $this->childNames($xpath, '/inv:Invoice'));
        $this->assertSame(
            ['cac:PartyName', 'cac:PostalAddress', 'cac:PartyTaxScheme'],
            $this->childNames($xpath, '/inv:Invoice/cac:TaxRepresentativeParty')
        );
        $this->assertSame(
            ['cbc:CompanyID', 'cac:TaxScheme'],
            $this->childNames($xpath, '//cac:TaxRepresentativeParty/cac:PartyTaxScheme')
        );
        $this->assertSame(
            'VAT',
            $xpath->evaluate('string(//cac:TaxRepresentativeParty/cac:PartyTaxScheme/cac:TaxScheme/cbc:ID)')
        );
        $this->assertSame(
            ['cbc:StreetName', 'cbc:CityName', 'cbc:PostalZone', 'cac:Country'],
            $this->childNames($xpath, '//cac:TaxRepresentativeParty/cac:PostalAddress')
        );
    }

    #[Test]
    public function taxSchemeFactoriesSetTheScheme() : void
    {
        $this->assertSame('VAT', PartyTaxScheme::vat('DE1')->taxScheme);
        $this->assertSame('FC', PartyTaxScheme::taxNumber('12/345')->taxScheme);
        $this->assertSame('VAT', new PartyTaxScheme('DE1')->taxScheme);
    }

}
