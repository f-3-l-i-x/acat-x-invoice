<?php

declare(strict_types=1);

namespace XInvoice\XRechnung\Code;

/**
 * VAT category code (BT-95, BT-102, BT-118, BT-151), UNTDID 5305 subset of EN 16931.
 */
enum VatCategory: string
{
    /** Standard rate. */
    case Standard = 'S';
    /** Zero rated goods. */
    case ZeroRated = 'Z';
    /** Exempt from tax. */
    case Exempt = 'E';
    /** VAT reverse charge. */
    case ReverseCharge = 'AE';
    /** VAT exempt for EEA intra-community supply of goods and services. */
    case IntraCommunity = 'K';
    /** Free export item, tax not charged. */
    case Export = 'G';
    /** Services outside scope of tax. */
    case OutsideScope = 'O';
    /** Canary Islands general indirect tax. */
    case CanaryIslands = 'L';
    /** Tax for production, services and importation in Ceuta and Melilla. */
    case CeutaMelilla = 'M';
}
