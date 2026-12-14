<?php

declare(strict_types=1);

namespace XInvoice\XRechnung\Line;

use InvalidArgumentException;
use XInvoice\Mapping\XInvoiceElement;
use XInvoice\XRechnung\Type\Identifier;
use XInvoice\XRechnung\Tax\TaxCategory;
use XInvoice\XRechnung\Tax\TaxCategoryRate;
use XInvoice\XRechnung\Internal\ListOf;

/**
 * Item information (BG-31) and line VAT information (BG-30) of an invoice or credit note line.
 *
 * The class has no element of its own; the holder writes it as <cac:Item>. Members follow the UBL 2.1 ItemType
 * sequence: Description, Name, BuyersItemIdentification, SellersItemIdentification, StandardItemIdentification,
 * OriginCountry, CommodityClassification, ClassifiedTaxCategory, AdditionalItemProperty.
 *
 * The properties are declared rather than promoted, because the constructor turns a TaxCategory into a
 * TaxCategoryRate; their declaration order is the element order.
 */
final readonly class Item
{

    #[XInvoiceElement(name: 'Description', prefix: 'cbc')]
    public ?string $description;

    #[XInvoiceElement(name: 'Name', prefix: 'cbc')]
    public ?string $name;

    #[XInvoiceElement(name: 'BuyersItemIdentification', prefix: 'cac')]
    #[XInvoiceElement(name: 'ID', prefix: 'cbc')]
    public ?string $buyersItemId;

    #[XInvoiceElement(name: 'SellersItemIdentification', prefix: 'cac')]
    #[XInvoiceElement(name: 'ID', prefix: 'cbc')]
    public ?string $sellersItemId;

    #[XInvoiceElement(name: 'StandardItemIdentification', prefix: 'cac')]
    #[XInvoiceElement(name: 'ID', prefix: 'cbc')]
    public ?Identifier $standardItemId;

    #[XInvoiceElement(name: 'OriginCountry', prefix: 'cac')]
    #[XInvoiceElement(name: 'IdentificationCode', prefix: 'cbc')]
    public ?string $originCountry;

    /** @var list<ItemClassificationCode> */
    public array $classifications;

    #[XInvoiceElement(name: 'ClassifiedTaxCategory', prefix: 'cac')]
    public ?TaxCategoryRate $classifiedTaxCategory;

    /** @var list<ItemProperty> */
    public array $properties;

    /**
     * @throws InvalidArgumentException If a classification or property has the wrong type.
     *
     * @param   string|null                   $description            Item description (BT-154); optional.
     * @param   string|null                   $name                   Item name (BT-153); mandatory in EN 16931 and
     *                                                                XRechnung. Nullable only because UBL puts the
     *                                                                optional description first.
     * @param   string|null                   $buyersItemId           Item buyer's identifier (BT-156); optional.
     * @param   string|null                   $sellersItemId          Item seller's identifier (BT-155); optional.
     * @param   Identifier|null               $standardItemId         Item standard identifier (BT-157) with its
     *                                                                scheme (BT-157-1, ISO 6523 ICD, e.g. "0160" for
     *                                                                GTIN; mandatory if BT-157 is given); optional.
     * @param   string|null                   $originCountry          Item country of origin (BT-159), ISO 3166-1
     *                                                                alpha-2; optional.
     * @param   list<ItemClassificationCode>  $classifications        Item classification identifiers (BT-158);
     *                                                                optional, repeatable.
     * @param   TaxCategoryRate|TaxCategory|null  $classifiedTaxCategory  Line VAT information (BG-30):
     *                                                                invoiced item VAT category code (BT-151) and
     *                                                                rate (BT-152); mandatory in EN 16931 and
     *                                                                XRechnung. A TaxCategory is reduced to category,
     *                                                                rate and scheme; its exemption reason is not
     *                                                                written on the line.
     * @param   list<ItemProperty>            $properties             Item attributes (BG-32); optional, repeatable.
     */
    public function __construct(
        ?string $description = null,
        ?string $name = null,
        ?string $buyersItemId = null,
        ?string $sellersItemId = null,
        ?Identifier $standardItemId = null,
        ?string $originCountry = null,
        array $classifications = [],
        TaxCategoryRate | TaxCategory | null $classifiedTaxCategory = null,
        array $properties = [],
    ) {
        $this->description = $description;
        $this->name = $name;
        $this->buyersItemId = $buyersItemId;
        $this->sellersItemId = $sellersItemId;
        $this->standardItemId = $standardItemId;
        $this->originCountry = $originCountry;
        $this->classifications = ListOf::check($classifications, ItemClassificationCode::class, 'classifications');
        $this->classifiedTaxCategory = $classifiedTaxCategory instanceof TaxCategory
            ? TaxCategoryRate::fromTaxCategory($classifiedTaxCategory)
            : $classifiedTaxCategory;
        $this->properties = ListOf::check($properties, ItemProperty::class, 'properties');
    }

}
