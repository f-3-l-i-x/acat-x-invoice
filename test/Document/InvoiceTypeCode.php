<?php

namespace Test\Document;

/**
 * Enum representing types of invoice codes.
 * It provides constants for different invoice-related document types
 * as integer values.
 *
 * @see https://docs.peppol.eu/poacc/billing/3.0/codelist/UNCL1001-inv/
 */
enum InvoiceTypeCode: int
{
    case Invoice = 380;
    case CreditNote = 381;

}