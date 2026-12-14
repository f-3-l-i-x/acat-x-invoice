<?php

namespace XInvoice\Builder\Tree;

use Psr\Log\LogLevel;
use Psr\Log\LoggerInterface;
use XInvoice\Mapping\XInvoice;
use XInvoice\Builder\LoggerTrait;
use XInvoice\Mapping\XInvoiceRoot;
use XInvoice\Builder\Node\RootNode;
use XInvoice\Mapping\XInvoiceValue;
use XInvoice\Mapping\XInvoiceElement;
use XInvoice\Builder\Node\ElementNode;
use XInvoice\Mapping\XInvoiceNamespace;
use XInvoice\Builder\Node\AttributeNode;
use XInvoice\Mapping\XInvoiceAttribute;
use XInvoice\Exception\DocumentBuilderException;

/**
 * Turns the mapping tree of the TreeBuilder into a node tree.
 *
 * Rules:
 * - The root object needs XInvoiceRoot and at least one XInvoiceNamespace (on its class or a parent).
 * - A property maps to the path of its XInvoiceElement attributes, followed by the XInvoiceElement of the value's
 *   class if the value is an object. The last element of that path is always new; the elements before it are
 *   wrappers and are shared with other properties of the same object that use the same wrapper path.
 * - An object whose path is empty is embedded: its members go into the current element.
 * - Each item of an array gets its own element.
 * - XInvoiceValue sets the text of the current element, XInvoiceAttribute adds an attribute to it, or to the element
 *   named by its target. A target that only names elements of absent members is skipped.
 * - Elements without text, attributes and children are removed.
 */
class NodeBuilder
{

    use LoggerTrait;

    /**
     * @param   LoggerInterface|null  $logger
     */
    public function __construct(
        ?LoggerInterface $logger = null
    ) {
        $this->logger = $logger;
    }

    /**
     * @throws DocumentBuilderException If the mapping is incomplete or contradictory.
     * @return RootNode
     *
     * @param   array  $tree  The mapping tree of the root object.
     */
    public function build(array $tree) : RootNode
    {
        $rootNode = $this->createRootNode($tree);
        $holder = new ElementNode($rootNode->name);

        $this->buildObject($tree, $holder, new Scope());

        if ($holder->value !== null || $holder->attributes !== []) {
            throw new DocumentBuilderException('The root element cannot carry a value or attributes.');
        }

        $rootNode->children = $this->prune($holder->children);

        return $rootNode;
    }

    /**
     * Creates the root node from the class attributes.
     *
     * @throws DocumentBuilderException If root name or namespaces are missing.
     * @return RootNode
     *
     * @param   array  $tree
     */
    private function createRootNode(array $tree) : RootNode
    {
        $rootName = null;
        $namespaces = [];

        foreach ($tree['class'] ?? [] as $attribute) {
            if ($attribute instanceof XInvoiceRoot) {
                // The most derived class comes first and wins.
                $rootName ??= $attribute->name;
            } elseif ($attribute instanceof XInvoiceNamespace) {
                $namespaces[$attribute->prefix ?? ''] ??= $attribute;
            }
        }

        if ($rootName === null) {
            throw new DocumentBuilderException('The document class needs an XInvoiceRoot attribute.');
        }
        if ($namespaces === []) {
            throw new DocumentBuilderException('The document class needs at least one XInvoiceNamespace attribute.');
        }

        return new RootNode(name: $rootName, namespaces: array_values($namespaces));
    }

    /**
     * Adds the members of one object to an element.
     *
     * @throws DocumentBuilderException
     * @return void
     *
     * @param   array        $tree     The mapping tree of the object.
     * @param   ElementNode  $element  The element of the object.
     * @param   Scope        $scope    The wrappers and elements created for this element so far.
     */
    private function buildObject(array $tree, ElementNode $element, Scope $scope) : void
    {
        $pending = [];

        foreach ($tree['properties'] ?? [] as $member) {
            $elements = $this->filter($member['attributes'], XInvoiceElement::class);
            $attributes = $this->filter($member['attributes'], XInvoiceAttribute::class);
            $isValue = $this->filter($member['attributes'], XInvoiceValue::class) !== [];

            if (($elements !== []) + ($attributes !== []) + $isValue > 1) {
                throw new DocumentBuilderException(sprintf(
                    'Member "%s" mixes XInvoiceElement, XInvoiceAttribute and XInvoiceValue.',
                    $member['name']
                ));
            }

            if ($member['type'] === 'none') {
                if ($elements !== []) {
                    $scope->registerAbsent(array_map(static fn (XInvoiceElement $segment) => $segment->getKey(), $elements));
                }
            } elseif ($isValue) {
                $element->value = $this->requireScalar($member);
            } elseif ($attributes !== []) {
                $value = $this->requireScalar($member);
                foreach ($attributes as $attribute) {
                    if ($attribute->target === null) {
                        $element->attributes[] = new AttributeNode($attribute->name, $value, $attribute->prefix);
                    } else {
                        $pending[] = [$attribute, $value];
                    }
                }
            } elseif ($member['type'] === 'list') {
                foreach ($member['value'] as $item) {
                    $this->buildMember($member['name'], $elements, $item['type'], $item['value'], $element, $scope);
                }
            } else {
                $this->buildMember($member['name'], $elements, $member['type'], $member['value'], $element, $scope);
            }
        }

        foreach ($pending as [$attribute, $value]) {
            // A target whose element was not written because its value is absent takes no attribute.
            $target = $scope->resolve($attribute->target);
            if ($target !== null) {
                $target->attributes[] = new AttributeNode($attribute->name, $value, $attribute->prefix);
            }
        }
    }

    /**
     * Adds one value of a member: a scalar element or an object.
     *
     * @throws DocumentBuilderException
     * @return void
     *
     * @param   string                 $name      The member name, for messages.
     * @param   list<XInvoiceElement>  $path      The element path declared on the member.
     * @param   string                 $type      'scalar' or 'object'.
     * @param   string|array           $value     The text or the object tree.
     * @param   ElementNode            $element   The element of the declaring object.
     * @param   Scope                  $scope     The scope of the declaring object.
     */
    private function buildMember(string $name, array $path, string $type, string | array $value, ElementNode $element, Scope $scope) : void
    {
        if ($type === 'scalar') {
            if ($path === []) {
                $this->log(LogLevel::DEBUG, sprintf('Member "%s" has no XInvoiceElement and is skipped.', $name));
                return;
            }
            $this->createChain($path, $element, $scope)->value = $value;
            return;
        }

        $path = [...$path, ...$this->filter($value['class'] ?? [], XInvoiceElement::class)];
        if ($path === []) {
            $this->buildObject($value, $element, $scope);
            return;
        }

        $this->buildObject($value, $this->createChain($path, $element, $scope), new Scope());
    }

    /**
     * Creates the element at the end of a path, reusing the wrapper elements before it.
     *
     * @return ElementNode The new last element.
     *
     * @param   list<XInvoiceElement>  $path
     * @param   ElementNode            $element
     * @param   Scope                  $scope
     */
    private function createChain(array $path, ElementNode $element, Scope $scope) : ElementNode
    {
        $parent = $element;
        $names = [];
        $last = array_key_last($path);

        foreach ($path as $index => $segment) {
            $names[] = $segment->getKey();
            if ($index === $last) {
                break;
            }
            $parent = $scope->wrapper($names, $parent, static fn () => new ElementNode($segment->name, $segment->prefix));
        }

        $node = new ElementNode($path[$last]->name, $path[$last]->prefix);
        $parent->children[] = $node;
        $scope->register($names, $node);

        return $node;
    }

    /**
     * @throws DocumentBuilderException If the member holds an object or a list.
     * @return string
     *
     * @param   array  $member
     */
    private function requireScalar(array $member) : string
    {
        if ($member['type'] !== 'scalar') {
            throw new DocumentBuilderException(sprintf(
                'Member "%s" is an XInvoiceValue or XInvoiceAttribute and must hold a single scalar value.',
                $member['name']
            ));
        }

        return $member['value'];
    }

    /**
     * @template T of XInvoice
     * @return list<T>
     *
     * @param   list<XInvoice>   $attributes
     * @param   class-string<T>  $class
     */
    private function filter(array $attributes, string $class) : array
    {
        return array_values(array_filter($attributes, static fn (XInvoice $attribute) => $attribute instanceof $class));
    }

    /**
     * Removes elements without text, attributes and children, bottom up.
     *
     * @return list<ElementNode>
     *
     * @param   list<ElementNode>  $children
     */
    private function prune(array $children) : array
    {
        $kept = [];
        foreach ($children as $child) {
            $child->children = $this->prune($child->children);
            if (!$child->isEmpty()) {
                $kept[] = $child;
            }
        }

        return $kept;
    }

}
