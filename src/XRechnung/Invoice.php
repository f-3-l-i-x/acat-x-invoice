<?php

declare(strict_types=1);

namespace XInvoice\XRechnung;

use DateTimeInterface;
use InvalidArgumentException;
use XInvoice\Mapping\XInvoiceRoot;
use XInvoice\XRechnung\Type\Period;
use XInvoice\XRechnung\Party\Party;
use XInvoice\Mapping\XInvoiceElement;
use XInvoice\XRechnung\Tax\TaxTotal;
use XInvoice\Mapping\XInvoiceNamespace;
use XInvoice\XRechnung\Internal\ListOf;
use XInvoice\XRechnung\Party\Delivery;
use XInvoice\XRechnung\Line\InvoiceLine;
use XInvoice\XRechnung\Party\PayeeParty;
use XInvoice\XRechnung\Code\InvoiceTypeCode;
use XInvoice\XRechnung\Payment\PaymentMeans;
use XInvoice\XRechnung\Payment\PaymentTerms;
use XInvoice\XRechnung\Reference\OrderReference;
use XInvoice\XRechnung\Payment\LegalMonetaryTotal;
use XInvoice\XRechnung\Reference\BillingReference;
use XInvoice\XRechnung\Party\TaxRepresentativeParty;
use XInvoice\XRechnung\Reference\AdditionalDocumentReference;

/**
 * An XRechnung 3.0 invoice in the UBL 2.1 syntax (urn:oasis:names:specification:ubl:schema:xsd:Invoice-2).
 *
 * The properties are declared in the UBL 2.1 Invoice sequence (elements not used by EN 16931 are left out):
 * CustomizationID, ProfileID, ID, IssueDate, DueDate, InvoiceTypeCode, Note, TaxPointDate, DocumentCurrencyCode,
 * TaxCurrencyCode, AccountingCost, BuyerReference, InvoicePeriod, OrderReference, BillingReference,
 * DespatchDocumentReference, ReceiptDocumentReference, OriginatorDocumentReference, ContractDocumentReference,
 * AdditionalDocumentReference, ProjectReference, AccountingSupplierParty, AccountingCustomerParty, PayeeParty,
 * TaxRepresentativeParty, Delivery, PaymentMeans, PaymentTerms, AllowanceCharge, TaxTotal, LegalMonetaryTotal,
 * InvoiceLine.
 *
 * The properties are not promoted, so the constructor can take the mandatory values first while the declaration
 * order stays the element order. Use named arguments for the optional values.
 */
#[XInvoiceRoot(name: 'Invoice')]
#[XInvoiceNamespace(uri: 'urn:oasis:names:specification:ubl:schema:xsd:Invoice-2')]
#[XInvoiceNamespace(uri: 'urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2', prefix: 'cac')]
#[XInvoiceNamespace(uri: 'urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2', prefix: 'cbc')]
final readonly class Invoice
{

    /**
     * Specification identifier (BT-24) of XRechnung 3.0.
     */
    public const string XRECHNUNG_3_0 = 'urn:cen.eu:en16931:2017#compliant#urn:xeinkauf.de:kosit:xrechnung_3.0';

    /**
     * Business process type (BT-23) of the Peppol billing process.
     */
    public const string PEPPOL_BILLING = 'urn:fdc:peppol.eu:2017:poacc:billing:01:1.0';

    /**
     * @var string Specification identifier (BT-24). Required.
     */
    #[XInvoiceElement(name: 'CustomizationID', prefix: 'cbc')]
    public string $customizationId;

    /**
     * @var string|null Business process type (BT-23). Optional in EN 16931 and XRechnung; the default is the
     *                  Peppol billing process.
     */
    #[XInvoiceElement(name: 'ProfileID', prefix: 'cbc')]
    public ?string $profileId;

    /**
     * @var string Invoice number (BT-1). Required.
     */
    #[XInvoiceElement(name: 'ID', prefix: 'cbc')]
    public string $id;

    /**
     * @var DateTimeInterface|string Invoice issue date (BT-2). Required.
     */
    #[XInvoiceElement(name: 'IssueDate', prefix: 'cbc')]
    public DateTimeInterface | string $issueDate;

    /**
     * @var DateTimeInterface|string|null Payment due date (BT-9). Optional; XRechnung requires the due date or the
     *                                    payment terms (BT-20) if the amount due is positive.
     */
    #[XInvoiceElement(name: 'DueDate', prefix: 'cbc')]
    public DateTimeInterface | string | null $dueDate;

    /**
     * @var InvoiceTypeCode Invoice type code (BT-3). Required.
     */
    #[XInvoiceElement(name: 'InvoiceTypeCode', prefix: 'cbc')]
    public InvoiceTypeCode $typeCode;

    /**
     * @var list<string> Invoice notes (BG-1, BT-22), optionally with a subject code (BT-21) written as "#ADU#text".
     */
    #[XInvoiceElement(name: 'Note', prefix: 'cbc')]
    public array $notes;

    /**
     * @var DateTimeInterface|string|null Value added tax point date (BT-7). Optional; not together with BT-8.
     */
    #[XInvoiceElement(name: 'TaxPointDate', prefix: 'cbc')]
    public DateTimeInterface | string | null $taxPointDate;

    /**
     * @var string Invoice currency code (BT-5), ISO 4217. Required.
     */
    #[XInvoiceElement(name: 'DocumentCurrencyCode', prefix: 'cbc')]
    public string $documentCurrencyCode;

    /**
     * @var string|null VAT accounting currency code (BT-6), ISO 4217. Optional; needs a second TaxTotal.
     */
    #[XInvoiceElement(name: 'TaxCurrencyCode', prefix: 'cbc')]
    public ?string $taxCurrencyCode;

    /**
     * @var string|null Buyer accounting reference (BT-19). Optional.
     */
    #[XInvoiceElement(name: 'AccountingCost', prefix: 'cbc')]
    public ?string $accountingCost;

    /**
     * @var string Buyer reference (BT-10), e.g. the Leitweg-ID. Required by XRechnung (BR-DE-15).
     */
    #[XInvoiceElement(name: 'BuyerReference', prefix: 'cbc')]
    public string $buyerReference;

    /**
     * @var Period|null Invoicing period (BG-14) with start (BT-73), end (BT-74) or VAT point date code (BT-8).
     *                  Optional.
     */
    #[XInvoiceElement(name: 'InvoicePeriod', prefix: 'cac')]
    public ?Period $invoicePeriod;

    /**
     * @var OrderReference|null Purchase order reference (BT-13) and sales order reference (BT-14). Optional.
     */
    public ?OrderReference $orderReference;

    /**
     * @var list<BillingReference> Preceding invoice references (BG-3). Optional; required by XRechnung for a
     *                             corrected invoice (384).
     */
    public array $billingReferences;

    /**
     * @var string|null Despatch advice reference (BT-16). Optional.
     */
    #[XInvoiceElement(name: 'DespatchDocumentReference', prefix: 'cac')]
    #[XInvoiceElement(name: 'ID', prefix: 'cbc')]
    public ?string $despatchDocumentReference;

    /**
     * @var string|null Receiving advice reference (BT-15). Optional.
     */
    #[XInvoiceElement(name: 'ReceiptDocumentReference', prefix: 'cac')]
    #[XInvoiceElement(name: 'ID', prefix: 'cbc')]
    public ?string $receiptDocumentReference;

    /**
     * @var string|null Tender or lot reference (BT-17). Optional.
     */
    #[XInvoiceElement(name: 'OriginatorDocumentReference', prefix: 'cac')]
    #[XInvoiceElement(name: 'ID', prefix: 'cbc')]
    public ?string $originatorDocumentReference;

    /**
     * @var string|null Contract reference (BT-12). Optional.
     */
    #[XInvoiceElement(name: 'ContractDocumentReference', prefix: 'cac')]
    #[XInvoiceElement(name: 'ID', prefix: 'cbc')]
    public ?string $contractDocumentReference;

    /**
     * @var list<AdditionalDocumentReference> Supporting documents (BG-24) and the invoiced object identifier (BT-18).
     *                                        Optional.
     */
    public array $additionalDocumentReferences;

    /**
     * @var string|null Project reference (BT-11). Optional.
     */
    #[XInvoiceElement(name: 'ProjectReference', prefix: 'cac')]
    #[XInvoiceElement(name: 'ID', prefix: 'cbc')]
    public ?string $projectReference;

    /**
     * @var Party Seller (BG-4). Required.
     */
    #[XInvoiceElement(name: 'AccountingSupplierParty', prefix: 'cac')]
    #[XInvoiceElement(name: 'Party', prefix: 'cac')]
    public Party $seller;

    /**
     * @var Party Buyer (BG-7). Required.
     */
    #[XInvoiceElement(name: 'AccountingCustomerParty', prefix: 'cac')]
    #[XInvoiceElement(name: 'Party', prefix: 'cac')]
    public Party $buyer;

    /**
     * @var PayeeParty|null Payee (BG-10), if different from the seller. Optional.
     */
    public ?PayeeParty $payeeParty;

    /**
     * @var TaxRepresentativeParty|null Seller tax representative (BG-11). Optional.
     */
    public ?TaxRepresentativeParty $taxRepresentativeParty;

    /**
     * @var Delivery|null Delivery information (BG-13). Optional.
     */
    public ?Delivery $delivery;

    /**
     * @var list<PaymentMeans> Payment instructions (BG-16). XRechnung requires payment instructions (BR-DE-1).
     */
    public array $paymentMeans;

    /**
     * @var PaymentTerms|null Payment terms (BT-20), also the XRechnung Skonto lines. Optional; see $dueDate.
     */
    public ?PaymentTerms $paymentTerms;

    /**
     * @var list<AllowanceCharge> Document level allowances (BG-20) and charges (BG-21). Optional.
     */
    public array $allowanceCharges;

    /**
     * @var list<TaxTotal> VAT totals: one in the document currency with the VAT breakdown (BT-110, BG-23), and a
     *                     second one in the tax currency (BT-111) if BT-6 is given. Required (1 or 2).
     */
    public array $taxTotals;

    /**
     * @var LegalMonetaryTotal Document totals (BG-22). Required.
     */
    public LegalMonetaryTotal $legalMonetaryTotal;

    /**
     * @var list<InvoiceLine> Invoice lines (BG-25). Required (at least one).
     */
    public array $lines;

    /**
     * @throws InvalidArgumentException If a list holds a wrong type, or there is no line or not 1 or 2 tax totals.
     *
     * @param   string                             $id                            Invoice number (BT-1).
     * @param   DateTimeInterface|string           $issueDate                     Invoice issue date (BT-2).
     * @param   string                             $documentCurrencyCode          Invoice currency code (BT-5).
     * @param   string                             $buyerReference                Buyer reference (BT-10).
     * @param   Party                              $seller                        Seller (BG-4).
     * @param   Party                              $buyer                         Buyer (BG-7).
     * @param   list<TaxTotal>                     $taxTotals                     VAT totals (BT-110, BT-111, BG-23).
     * @param   LegalMonetaryTotal                 $legalMonetaryTotal            Document totals (BG-22).
     * @param   list<InvoiceLine>                  $lines                         Invoice lines (BG-25).
     * @param   InvoiceTypeCode                    $typeCode                      Invoice type code (BT-3).
     * @param   DateTimeInterface|string|null      $dueDate                       Payment due date (BT-9).
     * @param   list<string>                       $notes                         Invoice notes (BG-1).
     * @param   DateTimeInterface|string|null      $taxPointDate                  VAT point date (BT-7).
     * @param   string|null                        $taxCurrencyCode               VAT accounting currency (BT-6).
     * @param   string|null                        $accountingCost                Buyer accounting reference (BT-19).
     * @param   Period|null                        $invoicePeriod                 Invoicing period (BG-14).
     * @param   OrderReference|null                $orderReference                Order references (BT-13, BT-14).
     * @param   list<BillingReference>             $billingReferences             Preceding invoices (BG-3).
     * @param   string|null                        $despatchDocumentReference     Despatch advice (BT-16).
     * @param   string|null                        $receiptDocumentReference      Receiving advice (BT-15).
     * @param   string|null                        $originatorDocumentReference   Tender or lot (BT-17).
     * @param   string|null                        $contractDocumentReference     Contract (BT-12).
     * @param   list<AdditionalDocumentReference>  $additionalDocumentReferences  BG-24 and BT-18.
     * @param   string|null                        $projectReference              Project (BT-11).
     * @param   PayeeParty|null                    $payeeParty                    Payee (BG-10).
     * @param   TaxRepresentativeParty|null        $taxRepresentativeParty        Seller tax representative (BG-11).
     * @param   Delivery|null                      $delivery                      Delivery information (BG-13).
     * @param   list<PaymentMeans>                 $paymentMeans                  Payment instructions (BG-16).
     * @param   PaymentTerms|null                  $paymentTerms                  Payment terms (BT-20).
     * @param   list<AllowanceCharge>              $allowanceCharges              Allowances, charges (BG-20, BG-21).
     * @param   string                             $customizationId               Specification identifier (BT-24).
     * @param   string|null                        $profileId                     Business process type (BT-23).
     */
    public function __construct(
        string $id,
        DateTimeInterface | string $issueDate,
        string $documentCurrencyCode,
        string $buyerReference,
        Party $seller,
        Party $buyer,
        array $taxTotals,
        LegalMonetaryTotal $legalMonetaryTotal,
        array $lines,
        InvoiceTypeCode $typeCode = InvoiceTypeCode::Commercial,
        DateTimeInterface | string | null $dueDate = null,
        array $notes = [],
        DateTimeInterface | string | null $taxPointDate = null,
        ?string $taxCurrencyCode = null,
        ?string $accountingCost = null,
        ?Period $invoicePeriod = null,
        ?OrderReference $orderReference = null,
        array $billingReferences = [],
        ?string $despatchDocumentReference = null,
        ?string $receiptDocumentReference = null,
        ?string $originatorDocumentReference = null,
        ?string $contractDocumentReference = null,
        array $additionalDocumentReferences = [],
        ?string $projectReference = null,
        ?PayeeParty $payeeParty = null,
        ?TaxRepresentativeParty $taxRepresentativeParty = null,
        ?Delivery $delivery = null,
        array $paymentMeans = [],
        ?PaymentTerms $paymentTerms = null,
        array $allowanceCharges = [],
        string $customizationId = self::XRECHNUNG_3_0,
        ?string $profileId = self::PEPPOL_BILLING,
    ) {
        $this->customizationId = $customizationId;
        $this->profileId = $profileId;
        $this->id = $id;
        $this->issueDate = $issueDate;
        $this->dueDate = $dueDate;
        $this->typeCode = $typeCode;
        $this->notes = ListOf::check($notes, 'string', 'notes');
        $this->taxPointDate = $taxPointDate;
        $this->documentCurrencyCode = $documentCurrencyCode;
        $this->taxCurrencyCode = $taxCurrencyCode;
        $this->accountingCost = $accountingCost;
        $this->buyerReference = $buyerReference;
        $this->invoicePeriod = $invoicePeriod;
        $this->orderReference = $orderReference;
        $this->billingReferences = ListOf::check($billingReferences, BillingReference::class, 'billingReferences');
        $this->despatchDocumentReference = $despatchDocumentReference;
        $this->receiptDocumentReference = $receiptDocumentReference;
        $this->originatorDocumentReference = $originatorDocumentReference;
        $this->contractDocumentReference = $contractDocumentReference;
        $this->additionalDocumentReferences = ListOf::check(
            $additionalDocumentReferences,
            AdditionalDocumentReference::class,
            'additionalDocumentReferences'
        );
        $this->projectReference = $projectReference;
        $this->seller = $seller;
        $this->buyer = $buyer;
        $this->payeeParty = $payeeParty;
        $this->taxRepresentativeParty = $taxRepresentativeParty;
        $this->delivery = $delivery;
        $this->paymentMeans = ListOf::check($paymentMeans, PaymentMeans::class, 'paymentMeans');
        $this->paymentTerms = $paymentTerms;
        $this->allowanceCharges = ListOf::check($allowanceCharges, AllowanceCharge::class, 'allowanceCharges');
        $this->taxTotals = ListOf::check($taxTotals, TaxTotal::class, 'taxTotals', 1, 2);
        $this->legalMonetaryTotal = $legalMonetaryTotal;
        $this->lines = ListOf::check($lines, InvoiceLine::class, 'lines', 1);
    }

}
