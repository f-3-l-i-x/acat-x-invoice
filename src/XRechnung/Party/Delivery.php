<?php

declare(strict_types=1);

namespace XInvoice\XRechnung\Party;

use DateTimeInterface;
use XInvoice\Mapping\XInvoiceElement;
use XInvoice\XRechnung\Type\Identifier;

/**
 * Delivery information (BG-13): <cac:Delivery>.
 *
 * Element order of the UBL 2.1 DeliveryType sequence: ActualDeliveryDate, DeliveryLocation (ID, Address),
 * DeliveryParty (PartyName/Name). The deliver to address (BG-15) is written as cac:DeliveryLocation/cac:Address with
 * the children of PostalAddress.
 */
#[XInvoiceElement(name: 'Delivery', prefix: 'cac')]
final readonly class Delivery
{

    /**
     * @param   DateTimeInterface|string|null  $actualDeliveryDate  Actual delivery date (BT-72). Optional.
     * @param   Identifier|null                $locationId          Deliver to location identifier (BT-71), schemeID
     *                                                              = ISO 6523 ICD (BT-71-1). Optional.
     * @param   PostalAddress|null             $address             Deliver to address (BG-15); the country code
     *                                                              (BT-80) is mandatory when given. Optional.
     * @param   string|null                    $partyName           Deliver to party name (BT-70). Optional.
     */
    public function __construct(
        #[XInvoiceElement(name: 'ActualDeliveryDate', prefix: 'cbc')]
        public DateTimeInterface | string | null $actualDeliveryDate = null,

        #[XInvoiceElement(name: 'DeliveryLocation', prefix: 'cac')]
        #[XInvoiceElement(name: 'ID', prefix: 'cbc')]
        public ?Identifier $locationId = null,

        #[XInvoiceElement(name: 'DeliveryLocation', prefix: 'cac')]
        #[XInvoiceElement(name: 'Address', prefix: 'cac')]
        public ?PostalAddress $address = null,

        #[XInvoiceElement(name: 'DeliveryParty', prefix: 'cac')]
        #[XInvoiceElement(name: 'PartyName', prefix: 'cac')]
        #[XInvoiceElement(name: 'Name', prefix: 'cbc')]
        public ?string $partyName = null,
    ) {}

}
