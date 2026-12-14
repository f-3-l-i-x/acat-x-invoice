<?php

declare(strict_types=1);

namespace Test\XRechnung\Party;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\Test;
use XInvoice\XRechnung\Type\Identifier;
use XInvoice\XRechnung\Party\PayeeParty;

class PayeePartyTest extends TestCase
{

    use BuildsUblFragment;

    #[Test]
    public function writesPayeeInUblOrder() : void
    {
        $payee = new PayeeParty(
            name: 'Factoring GmbH',
            identifiers: [new Identifier('PAYEE-1'), new Identifier('DE98ZZZ09999999999', 'SEPA')],
            legalRegistrationId: new Identifier('HRB 1234', '0198'),
        );
        $xpath = $this->xpath($this->buildXml($payee));

        $this->assertSame(['cac:PayeeParty'], $this->childNames($xpath, '/inv:Invoice'));
        $this->assertSame(
            ['cac:PartyIdentification', 'cac:PartyIdentification', 'cac:PartyName', 'cac:PartyLegalEntity'],
            $this->childNames($xpath, '/inv:Invoice/cac:PayeeParty')
        );
        $this->assertSame('PAYEE-1', $xpath->evaluate('string(//cac:PayeeParty/cac:PartyIdentification[1]/cbc:ID)'));
        $this->assertSame(0.0, $xpath->evaluate('count(//cac:PayeeParty/cac:PartyIdentification[1]/cbc:ID/@schemeID)'));
        $this->assertSame(
            'SEPA',
            $xpath->evaluate('string(//cac:PayeeParty/cac:PartyIdentification[2]/cbc:ID/@schemeID)')
        );
        $this->assertSame('Factoring GmbH', $xpath->evaluate('string(//cac:PayeeParty/cac:PartyName/cbc:Name)'));
        $this->assertSame(['cbc:CompanyID'], $this->childNames($xpath, '//cac:PayeeParty/cac:PartyLegalEntity'));
        $this->assertSame(
            '0198',
            $xpath->evaluate('string(//cac:PayeeParty/cac:PartyLegalEntity/cbc:CompanyID/@schemeID)')
        );
    }

    #[Test]
    public function writesNameOnly() : void
    {
        $xpath = $this->xpath($this->buildXml(new PayeeParty('Payee')));

        $this->assertSame(['cac:PartyName'], $this->childNames($xpath, '/inv:Invoice/cac:PayeeParty'));
    }


    #[Test]
    public function rejectsAnIdentifierOfTheWrongType() : void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('$identifiers');

        new PayeeParty('Payee', ['DE98ZZZ09999999999']);
    }

}
