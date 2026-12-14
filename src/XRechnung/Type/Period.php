<?php

declare(strict_types=1);

namespace XInvoice\XRechnung\Type;

use DateTimeInterface;
use XInvoice\Mapping\XInvoiceElement;

/**
 * A period (BG-14 invoice period, BG-26 line period). The element name comes from the holding property,
 * usually cac:InvoicePeriod.
 */
final readonly class Period
{

    /**
     * @param   DateTimeInterface|string|null  $startDate        Start date (BT-73, BT-134).
     * @param   DateTimeInterface|string|null  $endDate          End date (BT-74, BT-135).
     * @param   string|null                    $descriptionCode  Value added tax point date code (BT-8), UNTDID 2005
     *                                                           subset: "3", "35" or "432". Document level only.
     */
    public function __construct(
        #[XInvoiceElement(name: 'StartDate', prefix: 'cbc')]
        public DateTimeInterface | string | null $startDate = null,

        #[XInvoiceElement(name: 'EndDate', prefix: 'cbc')]
        public DateTimeInterface | string | null $endDate = null,

        #[XInvoiceElement(name: 'DescriptionCode', prefix: 'cbc')]
        public ?string $descriptionCode = null,
    ) {}

}
