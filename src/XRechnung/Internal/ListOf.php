<?php

declare(strict_types=1);

namespace XInvoice\XRechnung\Internal;

use InvalidArgumentException;

/**
 * Checks the item types and the number of items of a list parameter of the XRechnung model.
 *
 * PHP has no typed arrays, so every `list<Foo>` constructor parameter of the model is checked with this helper. The
 * exception names the parameter, e.g. "$lines".
 *
 * @internal Not part of the public API.
 */
final class ListOf
{

    private function __construct() {}

    /**
     * @throws InvalidArgumentException If an item has none of the types or the number of items is out of range.
     * @return list<mixed> The items, re-indexed.
     *
     * @param   array                  $items
     * @param   string|list<string>    $types      A class name, several class names (an item must be an instance
     *                                             of one of them), or "string".
     * @param   string                 $parameter  The parameter name without "$", for messages.
     * @param   int                    $min        The minimum number of items.
     * @param   int|null               $max        The maximum number of items, null for no limit.
     */
    public static function check(
        array $items,
        string | array $types,
        string $parameter,
        int $min = 0,
        ?int $max = null,
    ) : array {
        $types = (array) $types;
        foreach ($items as $key => $item) {
            if (!self::isOneOf($item, $types)) {
                throw new InvalidArgumentException(sprintf(
                    'Each item of $%s must be of type %s, %s given at key %s.',
                    $parameter,
                    implode('|', $types),
                    get_debug_type($item),
                    var_export($key, true)
                ));
            }
        }
        $count = count($items);
        if ($count < $min || ($max !== null && $count > $max)) {
            throw new InvalidArgumentException(sprintf(
                '$%s needs %s item(s), %d given.',
                $parameter,
                $max === null ? 'at least ' . $min : ($min === $max ? $min : $min . ' to ' . $max),
                $count
            ));
        }

        return array_values($items);
    }

    /**
     * @param   mixed         $item
     * @param   list<string>  $types
     */
    private static function isOneOf(mixed $item, array $types) : bool
    {
        foreach ($types as $type) {
            if ($type === 'string' ? is_string($item) : $item instanceof $type) {
                return true;
            }
        }

        return false;
    }

}
