<?php

declare(strict_types=1);

namespace XInvoice\XRechnung\Party;

use XInvoice\Mapping\XInvoiceElement;
use XInvoice\XRechnung\Type\Identifier;

/**
 * One <cac:PartyIdentification> with its single <cbc:ID>.
 *
 * UBL allows only one ID per PartyIdentification, so every identifier of a party needs its own PartyIdentification
 * element. A list of plain Identifier objects under the path cac:PartyIdentification/cbc:ID would share one wrapper
 * element; this class gives each identifier its own. Party and PayeeParty wrap the Identifier objects passed to their
 * constructors in this class.
 */
#[XInvoiceElement(name: 'PartyIdentification', prefix: 'cac')]
final readonly class PartyIdentification
{

    /**
     * @param   Identifier  $id  The identifier: seller identifier (BT-29), buyer identifier (BT-46), payee identifier
     *                           (BT-60) or bank assigned creditor identifier (BT-90, schemeID "SEPA").
     */
    public function __construct(
        #[XInvoiceElement(name: 'ID', prefix: 'cbc')]
        public Identifier $id,
    ) {}

}
