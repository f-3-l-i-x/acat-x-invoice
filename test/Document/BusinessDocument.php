<?php

namespace Test\Document;

use XInvoice\Mapping\XInvoiceRoot;
use XInvoice\Mapping\XInvoiceElement;
use XInvoice\Mapping\XInvoiceNamespace;

/**
 * Represents a business document in compliance with the UBL Invoice schema.
 * This is an abstract class with predefined namespaces and elements required
 * for creating standardized invoicing documents.
 *
 * The class includes constants and properties related to key invoice details
 * such as Profile ID, Customization ID, Invoice ID, Issue Date, Type Code,
 * Buyer Reference, and Currency. Each property and constant is annotated with
 * their corresponding UBL schema element definitions.
 *
 * An instance of this class is initialized with specific parameters to define
 * the characteristics of the business document being created.
 *
 * Attributes:
 * - `PROFILE_ID`: Identifies the applicable profile of the invoice context.
 * - `CUSTOMIZATION_ID`: Specifies custom additional rules for interpreting the document.
 *
 * Constructor Parameters:
 * - `$id`: The unique identifier for the invoice.
 * - `$date`: The date when the invoice is issued.
 * - `$invoiceTypeCode`: The type of the invoice (e.g., standard invoice, credit note).
 * - `$buyerReference`: A reference provided by the buyer for correspondence.
 * - `$currency`: The currency in which the invoice amounts are expressed.
 */
#[XInvoiceRoot(name: 'Invoice')]
#[XInvoiceNamespace(uri: 'urn:oasis:names:specification:ubl:schema:xsd:Invoice-2')]
#[XInvoiceNamespace(uri: 'urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2', prefix: 'cbc')]
#[XInvoiceNamespace(uri: 'urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2', prefix: 'cac')]
#[XInvoiceNamespace(uri: 'urn:oasis:names:specification:ubl:schema:xsd:CommonExtensionComponents-2', prefix: 'cec')]
abstract class BusinessDocument
{

    /**
     *
     */
    #[XInvoiceElement(prefix: 'cbc', name: 'CustomizationID')]
    const string CUSTOMIZATION_ID = 'urn:cen.eu:en16931:2017#compliant#urn:xeinkauf.de:kosit:xrechnung_3.0';

    /**
     *
     */
    #[XInvoiceElement(prefix: 'cbc', name: 'ProfileID')]
    const string PROFILE_ID = 'urn:fdc:peppol.eu:2017:poacc:billing:01:1.0';

    /**
     * @param   string           $id
     * @param   string           $date
     * @param   InvoiceTypeCode  $invoiceTypeCode
     * @param   string           $currency
     * @param   Customer         $customer
     */
    public function __construct(

        #[XInvoiceElement(prefix: 'cbc', name: 'ID')]
        public readonly string $id,

        #[XInvoiceElement(prefix: 'cbc', name: 'IssueDate')]
        public readonly string $date,

        public Customer $customer,

        #[XInvoiceElement(prefix: 'cbc', name: 'InvoiceTypeCode')]
        public readonly InvoiceTypeCode $invoiceTypeCode = InvoiceTypeCode::Invoice,

        #[XInvoiceElement(prefix: 'cbc', name: 'DocumentCurrencyCode')]
        public readonly string $currency = 'EUR',


    ) {}

    /**
     * @var InvoicePeriod|null
     */
    public ?InvoicePeriod $invoicePeriod = null;

    public array $invoiceLines = [];

}