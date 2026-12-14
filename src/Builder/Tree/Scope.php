<?php

namespace XInvoice\Builder\Tree;

use Closure;
use XInvoice\Builder\Node\ElementNode;
use XInvoice\Exception\DocumentBuilderException;

/**
 * The elements created for the members of one object: the shared wrapper elements and every element by its path,
 * so that targeted attributes can find their element.
 */
final class Scope
{

    /**
     * @var array<string, ElementNode> Wrapper elements by their path key.
     */
    private array $wrappers = [];

    /**
     * @var list<array{0: list<string>, 1: ElementNode}> Every element of this scope with its path of qualified names.
     */
    private array $elements = [];

    /**
     * @var list<list<string>> Paths declared by members that are absent, so they wrote no element.
     */
    private array $absent = [];

    /**
     * Returns the wrapper element for a path, creating and appending it on first use.
     *
     * @return ElementNode
     *
     * @param   list<string>         $names   The qualified names from the object's element down to the wrapper.
     * @param   ElementNode          $parent  The element the wrapper is appended to when it is created.
     * @param   Closure():ElementNode $create  Creates the wrapper element.
     */
    public function wrapper(array $names, ElementNode $parent, Closure $create) : ElementNode
    {
        $key = implode('/', $names);
        if (!isset($this->wrappers[$key])) {
            $wrapper = $create();
            $parent->children[] = $wrapper;
            $this->wrappers[$key] = $wrapper;
            $this->register($names, $wrapper);
        }

        return $this->wrappers[$key];
    }

    /**
     * @return void
     *
     * @param   list<string>  $names
     * @param   ElementNode   $element
     */
    public function register(array $names, ElementNode $element) : void
    {
        $this->elements[] = [$names, $element];
    }

    /**
     * @return void
     *
     * @param   list<string>  $names  The path of an absent member.
     */
    public function registerAbsent(array $names) : void
    {
        $this->absent[] = $names;
    }

    /**
     * Finds the one element whose path ends with the target, e.g. "EndpointID" or "cac:Party/cbc:EndpointID".
     * Each step matches the qualified or the local name.
     *
     * @throws DocumentBuilderException If no element or more than one element matches.
     * @return ElementNode|null Null if the target only names elements of absent members.
     *
     * @param   string  $target
     */
    public function resolve(string $target) : ?ElementNode
    {
        $steps = explode('/', trim($target, '/'));
        $matches = [];

        foreach ($this->elements as [$names, $element]) {
            if ($this->matches($names, $steps)) {
                $matches[] = $element;
            }
        }

        if ($matches === []) {
            foreach ($this->absent as $names) {
                if ($this->matches($names, $steps)) {
                    return null;
                }
            }
        }

        return match (count($matches)) {
            1       => $matches[0],
            0       => throw new DocumentBuilderException(sprintf('Attribute target "%s" matches no element.', $target)),
            default => throw new DocumentBuilderException(sprintf('Attribute target "%s" matches %d elements.', $target, count($matches))),
        };
    }

    /**
     * @return bool True if the path ends with the steps; each step matches the qualified or the local name.
     *
     * @param   list<string>  $names
     * @param   list<string>  $steps
     */
    private function matches(array $names, array $steps) : bool
    {
        if (count($names) < count($steps)) {
            return false;
        }
        $tail = array_slice($names, -count($steps));
        foreach ($steps as $index => $step) {
            $name = $tail[$index];
            $local = str_contains($name, ':') ? substr($name, strpos($name, ':') + 1) : $name;
            if ($step !== $name && $step !== $local) {
                return false;
            }
        }

        return true;
    }

}
