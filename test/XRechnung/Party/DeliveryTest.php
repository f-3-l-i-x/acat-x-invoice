<?php

declare(strict_types=1);

namespace Test\XRechnung\Party;

use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\Test;
use XInvoice\XRechnung\Party\Delivery;
use XInvoice\XRechnung\Type\Identifier;
use XInvoice\XRechnung\Party\PostalAddress;

class DeliveryTest extends TestCase
{

    use BuildsUblFragment;

    #[Test]
    public function writesDeliveryInUblOrder() : void
    {
        $delivery = new Delivery(
            actualDeliveryDate: new DateTimeImmutable('2024-11-15 10:30:00'),
            locationId: new Identifier('4000001000005', '0088'),
            address: new PostalAddress(
                streetName: 'Lieferweg 3',
                cityName: 'Bremen',
                postalZone: '28195',
                addressLine: 'Tor 4',
                countryCode: 'DE',
            ),
            partyName: 'Lager Nord',
        );
        $xpath = $this->xpath($this->buildXml($delivery));

        $this->assertSame(['cac:Delivery'], $this->childNames($xpath, '/inv:Invoice'));
        $this->assertSame(
            ['cbc:ActualDeliveryDate', 'cac:DeliveryLocation', 'cac:DeliveryParty'],
            $this->childNames($xpath, '/inv:Invoice/cac:Delivery')
        );
        $this->assertSame('2024-11-15', $xpath->evaluate('string(//cac:Delivery/cbc:ActualDeliveryDate)'));
        $this->assertSame(['cbc:ID', 'cac:Address'], $this->childNames($xpath, '//cac:Delivery/cac:DeliveryLocation'));
        $this->assertSame('0088', $xpath->evaluate('string(//cac:DeliveryLocation/cbc:ID/@schemeID)'));
        $this->assertSame(
            ['cbc:StreetName', 'cbc:CityName', 'cbc:PostalZone', 'cac:AddressLine', 'cac:Country'],
            $this->childNames($xpath, '//cac:Delivery/cac:DeliveryLocation/cac:Address')
        );
        $this->assertSame(
            'Lager Nord',
            $xpath->evaluate('string(//cac:Delivery/cac:DeliveryParty/cac:PartyName/cbc:Name)')
        );
    }

    #[Test]
    public function writesAddressWithoutLocationId() : void
    {
        $delivery = new Delivery(address: new PostalAddress(cityName: 'Wien', countryCode: 'AT'));
        $xpath = $this->xpath($this->buildXml($delivery));

        $this->assertSame(['cac:DeliveryLocation'], $this->childNames($xpath, '/inv:Invoice/cac:Delivery'));
        $this->assertSame(['cac:Address'], $this->childNames($xpath, '//cac:Delivery/cac:DeliveryLocation'));
    }

    #[Test]
    public function writesDateOnly() : void
    {
        $xpath = $this->xpath($this->buildXml(new Delivery('2025-01-31')));

        $this->assertSame(['cbc:ActualDeliveryDate'], $this->childNames($xpath, '/inv:Invoice/cac:Delivery'));
        $this->assertSame('2025-01-31', $xpath->evaluate('string(//cac:Delivery/cbc:ActualDeliveryDate)'));
    }

}
