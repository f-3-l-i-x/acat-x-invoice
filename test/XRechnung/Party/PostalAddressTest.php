<?php

declare(strict_types=1);

namespace Test\XRechnung\Party;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\Test;
use XInvoice\XRechnung\Party\PostalAddress;

class PostalAddressTest extends TestCase
{

    use BuildsUblFragment;

    #[Test]
    public function writesAllFieldsInUblOrder() : void
    {
        $address = new PostalAddress(
            streetName: 'Hauptstraße 1',
            additionalStreetName: 'Hinterhaus',
            cityName: 'Bremen',
            postalZone: '28359',
            countrySubentity: 'HB',
            addressLine: '3. OG',
            countryCode: 'DE',
        );
        $xpath = $this->xpath($this->buildXml($address, ['cac:PostalAddress']));

        $this->assertSame(
            ['cbc:StreetName', 'cbc:AdditionalStreetName', 'cbc:CityName', 'cbc:PostalZone', 'cbc:CountrySubentity',
             'cac:AddressLine', 'cac:Country'],
            $this->childNames($xpath, '/inv:Invoice/cac:PostalAddress')
        );
        $this->assertSame('3. OG', $xpath->evaluate('string(/inv:Invoice/cac:PostalAddress/cac:AddressLine/cbc:Line)'));
        $this->assertSame(
            'DE',
            $xpath->evaluate('string(/inv:Invoice/cac:PostalAddress/cac:Country/cbc:IdentificationCode)')
        );
    }

    #[Test]
    public function leavesOutMissingFields() : void
    {
        $xpath = $this->xpath($this->buildXml(new PostalAddress(countryCode: 'AT'), ['cac:PostalAddress']));

        $this->assertSame(['cac:Country'], $this->childNames($xpath, '/inv:Invoice/cac:PostalAddress'));
    }

}
