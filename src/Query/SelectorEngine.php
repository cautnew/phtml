<?php

declare(strict_types=1);

namespace CN\PHTML\Query;

use CN\PHTML\Core\TAG;
use CN\PHTML\Escaper;
use CN\PHTML\Exceptions\InvalidSelectorException;
use Dom\Element;
use Dom\HTMLDocument;
use DOMException;
use SplObjectStorage;

/**
 * Matches CSS selectors against a tag, using the native engine on a DOM copy of it.
 */
final class SelectorEngine
{
    /** Stands for the tag names that the DOM refuses, such as "#fragment" or "a<b". */
    private const PLACEHOLDER_NAME = 'phtml-element';

    /**
     * @return list<TAG> The matching descendants, in document order.
     * @throws InvalidSelectorException
     */
    public function select(TAG $root, string $selector): array
    {
        $document = HTMLDocument::createEmpty();
        $tags = new SplObjectStorage();
        $element = $this->copy($root, $document, $tags);
        $document->appendChild($element);

        try {
            $matches = $element->querySelectorAll($selector);
        } catch (DOMException $e) {
            throw new InvalidSelectorException($selector, $e);
        }

        $found = [];
        foreach ($matches as $match) {
            // A tag appended in two places is copied twice but found once.
            $found[spl_object_id($tags[$match])] = $tags[$match];
        }

        return array_values($found);
    }

    /**
     * @param SplObjectStorage<Element, TAG> $tags Filled with the tag behind each element.
     */
    private function copy(TAG $tag, HTMLDocument $document, SplObjectStorage $tags): Element
    {
        $element = $this->createElement($tag, $document);
        $tags[$element] = $tag;

        foreach ($tag->childNodes() as $node) {
            if ($node instanceof TAG) {
                $element->appendChild($this->copy($node, $document, $tags));
            } elseif (!str_starts_with($node, '<!')) {
                // Text matters to selectors such as :empty; comments are not text.
                $element->appendChild($document->createTextNode($node));
            }
        }

        return $element;
    }

    private function createElement(TAG $tag, HTMLDocument $document): Element
    {
        try {
            $element = $document->createElement((string) $tag->getTagType());
        } catch (DOMException) {
            $element = $document->createElement(self::PLACEHOLDER_NAME);
        }

        foreach ($tag->getAttributes() as $name => $value) {
            // Tags built by hand hold values as written in the HTML, entities included.
            if (!$tag->isParsed()) {
                $value = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            }

            try {
                $element->setAttribute((string) $name, $value);
            } catch (DOMException) {
                $this->setRefusedAttribute($element, (string) $name, $value);
            }
        }

        return $element;
    }

    /**
     * The DOM refuses to create names such as "@click", but the HTML parser does
     * not: let it create the attribute and move it to the element.
     */
    private function setRefusedAttribute(Element $element, string $name, string $value): void
    {
        $source = $element->ownerDocument->createElement('body');
        $source->innerHTML = '<br ' . $name . '="' . Escaper::attribute($value) . '">';

        $carrier = $source->firstElementChild;
        $attribute = $carrier?->attributes->item(0);

        if ($attribute !== null) {
            $element->setAttributeNode($carrier->removeAttributeNode($attribute));
        }
    }
}
