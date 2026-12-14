<?php

declare(strict_types=1);

namespace XInvoice\XRechnung\Party;

use XInvoice\Mapping\XInvoiceElement;

/**
 * A postal address: seller (BG-5), buyer (BG-8), seller tax representative (BG-12) or deliver to address (BG-15).
 *
 * The class has no element of its own; the holder names it: cac:PostalAddress in a party, cac:Address in
 * cac:DeliveryLocation. The parameters follow the order of the UBL 2.1 AddressType sequence.
 */
final readonly class PostalAddress
{

    /**
     * @param   string|null  $streetName            Address line 1 (BT-35, BT-50, BT-64, BT-75).
     * @param   string|null  $additionalStreetName  Address line 2 (BT-36, BT-51, BT-65, BT-76).
     * @param   string|null  $cityName              City (BT-37, BT-52, BT-66, BT-77). Mandatory in XRechnung for
     *                                              seller and buyer (BR-DE-3, BR-DE-8).
     * @param   string|null  $postalZone            Post code (BT-38, BT-53, BT-67, BT-78). Mandatory in XRechnung for
     *                                              seller and buyer (BR-DE-4, BR-DE-9).
     * @param   string|null  $countrySubentity      Country subdivision (BT-39, BT-54, BT-68, BT-79).
     * @param   string|null  $addressLine           Address line 3 (BT-162, BT-163, BT-164, BT-165), written as
     *                                              cac:AddressLine/cbc:Line.
     * @param   string|null  $countryCode           Country code, ISO 3166-1 alpha-2 (BT-40, BT-55, BT-69, BT-80).
     *                                              Mandatory in EN 16931 whenever the address is given (BR-9, BR-11,
     *                                              BR-20, BR-57); nullable only because it is the last UBL element.
     */
    public function __construct(
        #[XInvoiceElement(name: 'StreetName', prefix: 'cbc')]
        public ?string $streetName = null,

        #[XInvoiceElement(name: 'AdditionalStreetName', prefix: 'cbc')]
        public ?string $additionalStreetName = null,

        #[XInvoiceElement(name: 'CityName', prefix: 'cbc')]
        public ?string $cityName = null,

        #[XInvoiceElement(name: 'PostalZone', prefix: 'cbc')]
        public ?string $postalZone = null,

        #[XInvoiceElement(name: 'CountrySubentity', prefix: 'cbc')]
        public ?string $countrySubentity = null,

        #[XInvoiceElement(name: 'AddressLine', prefix: 'cac')]
        #[XInvoiceElement(name: 'Line', prefix: 'cbc')]
        public ?string $addressLine = null,

        #[XInvoiceElement(name: 'Country', prefix: 'cac')]
        #[XInvoiceElement(name: 'IdentificationCode', prefix: 'cbc')]
        public ?string $countryCode = null,
    ) {}

}
