<?php

declare(strict_types=1);

namespace XInvoice\XRechnung\Code;

/**
 * Invoice type code (BT-3), UNTDID 1001 subset allowed by XRechnung 3.0.
 */
enum InvoiceTypeCode: int
{
    /** Partial invoice. */
    case Partial = 326;
    /** Commercial invoice. */
    case Commercial = 380;
    /** Credit note. Use CreditNote for UBL credit notes; 381 in an Invoice is allowed but unusual. */
    case CreditNote = 381;
    /** Corrected invoice. */
    case Corrected = 384;
    /** Self-billed invoice. */
    case SelfBilled = 389;
    /** Partial construction invoice. */
    case PartialConstruction = 875;
    /** Partial final construction invoice. */
    case PartialFinalConstruction = 876;
    /** Final construction invoice. */
    case FinalConstruction = 877;
}
