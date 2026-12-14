<?php

declare(strict_types=1);

namespace XInvoice\XRechnung\Reference;

use XInvoice\Mapping\XInvoiceElement;
use XInvoice\XRechnung\Type\Identifier;
use XInvoice\XRechnung\Type\BinaryObject;

/**
 * A cac:AdditionalDocumentReference. EN 16931 uses it for three things:
 *
 * - a supporting document (BG-24) with ID (BT-122), description (BT-123) and attachment (BT-124, BT-125),
 * - the invoiced object identifier (BT-18) with schemeID and document type code "130",
 * - in a credit note the project reference (BT-11) with document type code "50", because UBL 2.1 CreditNote has no
 *   cac:ProjectReference.
 *
 * UBL 2.1 sequence of the DocumentReference type (elements not used by EN 16931 are left out): ID, DocumentTypeCode,
 * DocumentDescription, Attachment.
 */
#[XInvoiceElement(name: 'AdditionalDocumentReference', prefix: 'cac')]
final readonly class AdditionalDocumentReference
{

    /**
     * Document type code for the invoiced object identifier (BT-18).
     */
    public const string INVOICED_OBJECT = '130';

    /**
     * Document type code for the project reference (BT-11) in a credit note.
     */
    public const string PROJECT = '50';

    /**
     * @param   Identifier|string  $id                Supporting document reference (BT-122) or invoiced object
     *                                                identifier (BT-18, with the identification scheme BT-18-1 as
     *                                                schemeID). Required.
     * @param   string|null        $documentTypeCode  "130" for BT-18, "50" for BT-11 in a credit note, otherwise
     *                                                omitted (a supporting document).
     * @param   string|null        $description       Supporting document description (BT-123). Optional.
     * @param   Attachment|null    $attachment        Attached document (BT-125) or external document location
     *                                                (BT-124). Optional.
     */
    public function __construct(
        #[XInvoiceElement(name: 'ID', prefix: 'cbc')]
        public Identifier | string $id,

        #[XInvoiceElement(name: 'DocumentTypeCode', prefix: 'cbc')]
        public ?string $documentTypeCode = null,

        #[XInvoiceElement(name: 'DocumentDescription', prefix: 'cbc')]
        public ?string $description = null,

        public ?Attachment $attachment = null,
    ) {}

    /**
     * @return self A supporting document (BG-24) with an embedded file.
     *
     * @param   string        $id           Supporting document reference (BT-122).
     * @param   BinaryObject  $document     The embedded file (BT-125).
     * @param   string|null   $description  Supporting document description (BT-123).
     */
    public static function embedded(string $id, BinaryObject $document, ?string $description = null) : self
    {
        return new self($id, description: $description, attachment: new Attachment(embeddedDocument: $document));
    }

    /**
     * @return self A supporting document (BG-24) that points to an external location.
     *
     * @param   string       $id           Supporting document reference (BT-122).
     * @param   string       $uri          External document location (BT-124).
     * @param   string|null  $description  Supporting document description (BT-123).
     */
    public static function external(string $id, string $uri, ?string $description = null) : self
    {
        return new self($id, description: $description, attachment: new Attachment(externalUri: $uri));
    }

    /**
     * @return self The invoiced object identifier (BT-18) with document type code "130".
     *
     * @param   string       $id        Invoiced object identifier (BT-18).
     * @param   string|null  $schemeId  Identification scheme (BT-18-1), UNTDID 1153.
     */
    public static function invoicedObject(string $id, ?string $schemeId = null) : self
    {
        return new self(new Identifier($id, $schemeId), self::INVOICED_OBJECT);
    }

    /**
     * @return self The project reference (BT-11) of a credit note, with document type code "50".
     *
     * @param   string  $id  Project reference (BT-11).
     */
    public static function project(string $id) : self
    {
        return new self($id, self::PROJECT);
    }

}
