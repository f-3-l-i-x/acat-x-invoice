<?php

namespace Test\Document;

/**
 * Represents an immutable invoice document.
 *
 * This class extends the `BusinessDocument` class and is used to model
 * invoices with relevant details such as a unique identifier, issuance date,
 * buyer reference, and currency.
 *
 * The `Invoice` class is read-only and its state cannot be modified after
 * instantiation.
 *
 * @extends BusinessDocument
 */
final class Invoice extends BusinessDocument
{

    /**
     * @param   string       $id
     * @param   string       $date
     * @param   Customer     $customer
     * @param   string|null  $buyerReference
     * @param   string       $currency
     */
    public function __construct(string $id, string $date, Customer $customer, ?string $buyerReference = null, string $currency = 'EUR')
    {
        parent::__construct($id, $date, $customer, InvoiceTypeCode::Invoice, $currency);
    }

}