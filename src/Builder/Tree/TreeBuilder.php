<?php

namespace XInvoice\Builder\Tree;

use Error;
use UnitEnum;
use Stringable;
use ReflectionClass;
use Psr\Log\LogLevel;
use DateTimeInterface;
use ReflectionProperty;
use ReflectionAttribute;
use Psr\Log\LoggerInterface;
use ReflectionClassConstant;
use XInvoice\Mapping\XInvoice;
use XInvoice\Builder\LoggerTrait;
use XInvoice\Mapping\XInvoiceRoot;
use XInvoice\Mapping\XInvoiceValue;
use XInvoice\Exception\DocumentBuilderException;

/**
 * Reads an object graph by reflection and returns its mapping metadata as a plain array tree.
 *
 * The tree of one object looks like this:
 *
 *     [
 *         'class'      => list<XInvoice>,      // mapping attributes of the class and its parents, most derived first
 *         'properties' => list<array{
 *             name:       string,
 *             attributes: list<XInvoice>,      // in declaration order
 *             type:       'scalar'|'object'|'list'|'none',
 *             value:      string|array|null,   // text, an object tree, a list of ['type' => ..., 'value' => ...],
 *                                              // or null for 'none'
 *         }>,
 *     ]
 *
 * Order: members come in document order: the class hierarchy from the topmost parent down, and within each class
 * first the mapped constants, then the properties, each in declaration order. A constant or property that a subclass
 * overrides keeps the position of its first declaration, takes the value of the object's class and the mapping of
 * the most derived declaration that has one. Properties from traits come after the class's own properties
 * (that is how reflection lists them), so traits should not hold mapped members whose position matters.
 *
 * Absent values: mapped members that are null, uninitialised, empty strings or empty arrays get type 'none' and
 * produce no element. An object whose XInvoiceValue member is absent is absent as a whole, attributes included.
 *
 * Unmapped properties (no XInvoice attribute) are only followed when they hold a mapped object, or a list of them,
 * that is not itself a document root; everything else in them is ignored without being read further.
 */
class TreeBuilder
{

    use LoggerTrait;

    /**
     * @var array<int, true> Ids of the objects on the current path, to detect cycles.
     */
    private array $path = [];

    /**
     * @var array<string, list<array{reflector: ReflectionProperty|ReflectionClassConstant, attributes: list<XInvoice>}>>
     */
    private array $members = [];

    /**
     * @var array<string, list<XInvoice>>
     */
    private array $classAttributes = [];

    /**
     * @param   LoggerInterface|null  $logger
     */
    public function __construct(
        ?LoggerInterface $logger = null
    ) {
        $this->logger = $logger;
    }

    /**
     * @throws DocumentBuilderException If the object graph contains a cycle, a mapping attribute is misused or a
     *                                  value cannot be written as text.
     * @return array The mapping tree of the object.
     *
     * @param   object  $object  The object to scan.
     */
    public function build(object $object) : array
    {
        $id = spl_object_id($object);
        if (isset($this->path[$id])) {
            throw new DocumentBuilderException(sprintf('Cycle in object graph at %s.', $object::class));
        }

        $this->path[$id] = true;
        try {
            $class = new ReflectionClass($object);
            $properties = [];
            foreach ($this->getMembers($class) as $member) {
                $entry = $this->buildEntry($member['reflector'], $member['attributes'], $object);
                if ($entry !== null) {
                    $properties[] = $entry;
                }
            }

            return [
                'class'      => $this->getClassAttributes($class),
                'properties' => $properties,
            ];
        } finally {
            unset($this->path[$id]);
        }
    }

    /**
     * Collects the members of a class and its parents in document order; see the class docblock.
     *
     * @throws DocumentBuilderException If a mapping attribute is misused.
     * @return list<array{reflector: ReflectionProperty|ReflectionClassConstant, attributes: list<XInvoice>}>
     *
     * @param   ReflectionClass  $class
     */
    private function getMembers(ReflectionClass $class) : array
    {
        if (isset($this->members[$class->getName()])) {
            return $this->members[$class->getName()];
        }

        $hierarchy = [];
        for ($current = $class; $current; $current = $current->getParentClass()) {
            array_unshift($hierarchy, $current);
        }

        $slots = [];
        foreach ($hierarchy as $current) {
            foreach ($current->getReflectionConstants() as $constant) {
                if ($constant->getDeclaringClass()->getName() !== $current->getName()) {
                    continue;
                }
                $key = $constant->isPrivate()
                    ? 'c:' . $current->getName() . '::' . $constant->getName()
                    : 'c:' . $constant->getName();
                // Read the value through the object's class, so that an override wins.
                $reflector = $constant->isPrivate() ? $constant : $class->getReflectionConstant($constant->getName());
                $this->addSlot($slots, $key, $reflector, $this->getMappingAttributes($constant));
            }
            foreach ($current->getProperties() as $property) {
                if ($property->getDeclaringClass()->getName() !== $current->getName() || $property->isStatic()) {
                    continue;
                }
                $key = $property->isPrivate()
                    ? 'p:' . $current->getName() . '::' . $property->getName()
                    : 'p:' . $property->getName();
                $this->addSlot($slots, $key, $property, $this->getMappingAttributes($property));
            }
        }

        // Constants only matter if they are mapped.
        $members = array_values(array_filter(
            $slots,
            static fn (array $slot) => $slot['reflector'] instanceof ReflectionProperty || $slot['attributes'] !== []
        ));

        return $this->members[$class->getName()] = $members;
    }

    /**
     * Adds a member or updates an overridden one in place.
     *
     * @return void
     *
     * @param   array                                       $slots
     * @param   string                                      $key
     * @param   ReflectionProperty|ReflectionClassConstant  $reflector
     * @param   list<XInvoice>                              $attributes
     */
    private function addSlot(array &$slots, string $key, ReflectionProperty | ReflectionClassConstant $reflector, array $attributes) : void
    {
        if (!isset($slots[$key])) {
            $slots[$key] = ['reflector' => $reflector, 'attributes' => $attributes];
            return;
        }

        if ($reflector instanceof ReflectionProperty) {
            $slots[$key]['reflector'] = $reflector;
        }
        if ($attributes !== []) {
            $slots[$key]['attributes'] = $attributes;
        }
    }

    /**
     * @throws DocumentBuilderException
     * @return array|null The member entry, or null if the member is unmapped and leads to nothing mapped.
     *
     * @param   ReflectionProperty|ReflectionClassConstant  $reflector
     * @param   list<XInvoice>                              $attributes
     * @param   object                                      $object
     */
    private function buildEntry(ReflectionProperty | ReflectionClassConstant $reflector, array $attributes, object $object) : ?array
    {
        $name = $reflector->getName();

        if ($reflector instanceof ReflectionProperty && !$reflector->isInitialized($object)) {
            $this->log(LogLevel::DEBUG, sprintf('Property %s::$%s is not initialised.', $object::class, $name));
            $value = null;
        } else {
            $value = $reflector instanceof ReflectionProperty ? $reflector->getValue($object) : $reflector->getValue();
        }

        if ($attributes === []) {
            $value = $this->followUnmapped($value);
            if ($value === null) {
                return null;
            }
        }

        $node = $this->buildValue($value, $name);

        return ['name' => $name, 'attributes' => $attributes, ...($node ?? ['type' => 'none', 'value' => null])];
    }

    /**
     * Keeps only what an unmapped property may contribute: mapped objects that are not document roots.
     *
     * @throws DocumentBuilderException
     * @return object|list<object>|null
     *
     * @param   mixed  $value
     */
    private function followUnmapped(mixed $value) : object | array | null
    {
        $isEmbeddable = function (mixed $item) : bool {
            if (!is_object($item) || $item instanceof UnitEnum || $item instanceof DateTimeInterface) {
                return false;
            }
            $class = new ReflectionClass($item);
            if (!$this->hasMapping($class)) {
                return false;
            }
            foreach ($this->getClassAttributes($class) as $attribute) {
                if ($attribute instanceof XInvoiceRoot) {
                    return false;
                }
            }

            return true;
        };

        if (is_array($value)) {
            $items = array_values(array_filter($value, $isEmbeddable));
            return $items ?: null;
        }

        return $isEmbeddable($value) ? $value : null;
    }

    /**
     * @throws DocumentBuilderException
     * @return array{type: string, value: string|array}|null Null if the value is absent.
     *
     * @param   mixed   $value
     * @param   string  $name   The member name, for messages.
     */
    private function buildValue(mixed $value, string $name) : ?array
    {
        if (is_array($value)) {
            $items = [];
            foreach ($value as $item) {
                if (is_array($item)) {
                    throw new DocumentBuilderException(sprintf('Member "%s" holds nested arrays, which cannot be mapped.', $name));
                }
                $built = $this->buildValue($item, $name);
                if ($built !== null) {
                    $items[] = $built;
                }
            }

            return $items ? ['type' => 'list', 'value' => $items] : null;
        }

        if (is_object($value) && $this->isNestedObject($value, $name)) {
            $tree = $this->build($value);
            return $this->isAbsent($tree) ? null : ['type' => 'object', 'value' => $tree];
        }

        $text = $this->getNodeValue($value, $name);

        return $text === null ? null : ['type' => 'scalar', 'value' => $text];
    }

    /**
     * @return bool True if the object has an XInvoiceValue member and that member is absent.
     *
     * @param   array  $tree
     */
    private function isAbsent(array $tree) : bool
    {
        foreach ($tree['properties'] as $member) {
            foreach ($member['attributes'] as $attribute) {
                if ($attribute instanceof XInvoiceValue && $member['type'] === 'none') {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Converts a value to the text written into the document.
     *
     * @throws DocumentBuilderException If the value has no text form or is not valid XML text.
     * @return string|null The text, or null for null and the empty string.
     *
     * @param   mixed   $value
     * @param   string  $name   The member name, for messages.
     */
    private function getNodeValue(mixed $value, string $name) : ?string
    {
        $text = match (true) {
            $value === null                     => null,
            $value instanceof \BackedEnum       => (string)$value->value,
            $value instanceof UnitEnum          => $value->name,
            $value instanceof DateTimeInterface => $value->format('Y-m-d'),
            $value instanceof Stringable        => (string)$value,
            is_bool($value)                     => $value ? 'true' : 'false',
            is_float($value)                    => $this->formatFloat($value, $name),
            is_int($value), is_string($value)   => (string)$value,
            default => throw new DocumentBuilderException(sprintf(
                'Member "%s" holds a value of type %s, which cannot be written as text.',
                $name,
                get_debug_type($value)
            )),
        };

        if ($text === null || $text === '') {
            return null;
        }

        if (!mb_check_encoding($text, 'UTF-8')) {
            throw new DocumentBuilderException(sprintf('Member "%s" holds text that is not valid UTF-8.', $name));
        }
        if (preg_match('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', $text)) {
            throw new DocumentBuilderException(sprintf('Member "%s" holds characters that are not allowed in XML.', $name));
        }

        return $text;
    }

    /**
     * Writes a float as the shortest plain decimal that reads back as the same float, independent of the
     * precision settings in php.ini. Pass decimals as strings to control the notation exactly.
     *
     * @throws DocumentBuilderException For INF and NAN.
     * @return string
     *
     * @param   float   $value
     * @param   string  $name
     */
    private function formatFloat(float $value, string $name) : string
    {
        if (!is_finite($value)) {
            throw new DocumentBuilderException(sprintf('Member "%s" holds INF or NAN, which is not a decimal.', $name));
        }

        for ($precision = 1; $precision <= 17; $precision++) {
            $text = sprintf('%.' . $precision . 'G', $value);
            if ((float)$text === $value) {
                break;
            }
        }

        if (preg_match('/^(-?)(\d)(?:\.(\d+))?E([+-]\d+)$/', $text, $match)) {
            [, $sign, $first, $rest, $exponent] = $match;
            $digits = $first . rtrim($rest, '0');
            $exponent = (int)$exponent;
            if ($exponent < 0) {
                $text = $sign . '0.' . str_repeat('0', -$exponent - 1) . $digits;
            } else {
                $text = $sign . str_pad($digits, $exponent + 1, '0');
                if (strlen($digits) > $exponent + 1) {
                    $text = $sign . substr($digits, 0, $exponent + 1) . '.' . substr($digits, $exponent + 1);
                }
            }
        }

        return $text === '-0' ? '0' : $text;
    }

    /**
     * An enum, a date or a Stringable without mapping is a scalar; an object with mapping is a nested structure.
     *
     * @throws DocumentBuilderException If the object has neither mapping nor a text form.
     * @return bool
     *
     * @param   object  $value
     * @param   string  $name
     */
    private function isNestedObject(object $value, string $name) : bool
    {
        if ($value instanceof UnitEnum || $value instanceof DateTimeInterface) {
            return false;
        }
        if ($this->hasMapping(new ReflectionClass($value))) {
            return true;
        }
        if ($value instanceof Stringable) {
            return false;
        }

        throw new DocumentBuilderException(sprintf(
            'Member "%s" holds a %s, which has no mapping attributes and is not Stringable.',
            $name,
            $value::class
        ));
    }

    /**
     * @throws DocumentBuilderException
     * @return bool True if the class, its parents or any of their members carry a mapping attribute.
     *
     * @param   ReflectionClass  $class
     */
    private function hasMapping(ReflectionClass $class) : bool
    {
        if ($this->getClassAttributes($class)) {
            return true;
        }
        foreach ($this->getMembers($class) as $member) {
            if ($member['attributes'] !== []) {
                return true;
            }
        }

        return false;
    }

    /**
     * @throws DocumentBuilderException
     * @return list<XInvoice> The mapping attributes of the class, followed by those of its parents.
     *
     * @param   ReflectionClass  $class
     */
    private function getClassAttributes(ReflectionClass $class) : array
    {
        if (!isset($this->classAttributes[$class->getName()])) {
            $attributes = $this->getMappingAttributes($class);
            if ($parent = $class->getParentClass()) {
                $attributes = [...$attributes, ...$this->getClassAttributes($parent)];
            }
            $this->classAttributes[$class->getName()] = $attributes;
        }

        return $this->classAttributes[$class->getName()];
    }

    /**
     * @throws DocumentBuilderException If a mapping attribute is used where it is not allowed.
     * @return list<XInvoice> Instances of the mapping attributes; attributes of other libraries are ignored.
     *
     * @param   ReflectionClass|ReflectionProperty|ReflectionClassConstant  $reflector
     */
    private function getMappingAttributes(ReflectionClass | ReflectionProperty | ReflectionClassConstant $reflector) : array
    {
        $instances = [];
        foreach ($reflector->getAttributes(XInvoice::class, ReflectionAttribute::IS_INSTANCEOF) as $attribute) {
            try {
                $instances[] = $attribute->newInstance();
            } catch (Error $error) {
                $owner = $reflector instanceof ReflectionClass
                    ? $reflector->getName()
                    : $reflector->getDeclaringClass()->getName() . '::' . $reflector->getName();
                throw new DocumentBuilderException(sprintf('Invalid mapping on %s: %s', $owner, $error->getMessage()), 0, $error);
            }
        }

        return $instances;
    }

}
