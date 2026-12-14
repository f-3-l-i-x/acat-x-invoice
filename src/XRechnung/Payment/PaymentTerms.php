<?php

declare(strict_types=1);

namespace XInvoice\XRechnung\Payment;

use InvalidArgumentException;
use XInvoice\Mapping\XInvoiceElement;

/**
 * Payment terms (BT-20) as cac:PaymentTerms/cbc:Note.
 *
 * XRechnung uses this note for machine readable cash discount (Skonto) terms. Rule BR-DE-18 fixes their format:
 * each term is a line of its own that matches
 *
 *     ^#SKONTO#TAGE=[0-9]+#PROZENT=[0-9]+\.[0-9]{2}(#BASISBETRAG=-?[0-9]+\.[0-9]{2})?#$
 *
 * e.g.
 *
 *     #SKONTO#TAGE=7#PROZENT=2.00#
 *     #SKONTO#TAGE=14#PROZENT=1.00#BASISBETRAG=100.00#
 *
 * TAGE is the number of days from the issue date, PROZENT the discount in percent without sign with two decimals and
 * a dot as decimal separator, BASISBETRAG an optional base amount with two decimals, given only if the discount is
 * not calculated from the amount due for payment (BT-115). Upper case only, no additional whitespace. Every line,
 * the last one included, must end with a line break (LF). Use skonto() to build such a line.
 */
#[XInvoiceElement(name: 'PaymentTerms', prefix: 'cac')]
final readonly class PaymentTerms
{

    /**
     * @param   string  $note  Payment terms (BT-20). Optional, but EN 16931 (BR-CO-25) requires BT-20 or the due
     *                         date (BT-9) when the amount due for payment (BT-115) is positive.
     */
    public function __construct(
        #[XInvoiceElement(name: 'Note', prefix: 'cbc')]
        public string $note,
    ) {}

    /**
     * Builds one XRechnung cash discount line in the BR-DE-18 format, including the trailing line break.
     *
     * The numbers are written with exactly two decimals, e.g. 2 and "2" become "2.00".
     *
     * @throws InvalidArgumentException If the days or the percent are negative, or a number is not a plain decimal
     *                                  (an optional "-" followed by digits and an optional "." with digits) or not
     *                                  finite.
     * @return string E.g. "#SKONTO#TAGE=7#PROZENT=2.00#\n".
     *
     * @param   int                    $days        Days after the issue date within which the discount applies.
     * @param   string|int|float       $percent     The discount in percent, e.g. "2.00", "2" or 2.5.
     * @param   string|int|float|null  $baseAmount  An optional base amount, e.g. "100.00"; may be negative.
     */
    public static function skonto(
        int $days,
        string | int | float $percent,
        string | int | float | null $baseAmount = null,
    ) : string {
        if ($days < 0) {
            throw new InvalidArgumentException(sprintf('$days must not be negative, %d given.', $days));
        }
        $percentText = self::twoDecimals($percent, 'percent');
        if (str_starts_with($percentText, '-')) {
            throw new InvalidArgumentException(sprintf(
                '$percent must not be negative, %s given.',
                var_export($percent, true)
            ));
        }

        $line = sprintf('#SKONTO#TAGE=%d#PROZENT=%s#', $days, $percentText);
        if ($baseAmount !== null) {
            $line .= sprintf('BASISBETRAG=%s#', self::twoDecimals($baseAmount, 'baseAmount'));
        }

        return $line . "\n";
    }

    /**
     * Writes a decimal with exactly two decimal places. More places are rejected rather than rounded, because the
     * line ends up on the invoice; strings are formatted without a detour through float.
     *
     * @throws InvalidArgumentException If the value is not a plain decimal, has more than two decimal places or is not
     *                                  finite.
     * @return string
     *
     * @param   string|int|float  $value
     * @param   string            $parameter  The parameter name without "$", for messages.
     */
    private static function twoDecimals(string | int | float $value, string $parameter) : string
    {
        if (is_float($value)) {
            if (!is_finite($value)) {
                throw new InvalidArgumentException(sprintf('$%s must be a finite number, %s given.', $parameter, var_export($value, true)));
            }
            $text = number_format($value, 2, '.', '');
            // number_format rounds; reject the value if that changed it.
            if (abs((float)$text - $value) > 1e-9) {
                throw new InvalidArgumentException(sprintf('$%s must not have more than two decimal places, %s given.', $parameter, var_export($value, true)));
            }

            return $text === '-0.00' ? '0.00' : $text;
        }

        $value = (string)$value;
        if (preg_match('/^(-?[0-9]+)(?:\.([0-9]{1,2}))?$/', $value, $match) !== 1) {
            throw new InvalidArgumentException(sprintf(
                '$%s must be a plain decimal with at most two decimal places like "2.00", %s given.',
                $parameter,
                var_export($value, true)
            ));
        }

        return $match[1] . '.' . str_pad($match[2] ?? '', 2, '0');
    }

}
