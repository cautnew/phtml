<?php

declare(strict_types=1);

namespace CN\PHTML\Parser;

use Dom\Element;
use Dom\HTMLDocument;
use Dom\Node;

/**
 * Reads HTML with the native HTML5 parser, as a browser would.
 */
final class DocumentLoader
{
    private const BYTE_ORDER_MARK = "\xEF\xBB\xBF";

    /** Tags that <body> discards when they appear outside a table. */
    private const TABLE_PARTS = 'caption|col|colgroup|tbody|td|tfoot|th|thead|tr';

    /** A table part tag, ignoring those in comments, scripts, styles and attribute values. */
    private const TABLE_PART = '~(?:<!--.*?-->|<(script|style)\b.*?</\1\s*>|=\s*"[^"]*"|=\s*\'[^\']*\')(*SKIP)(*FAIL)'
        . '|<(?:' . self::TABLE_PARTS . ')(?=[\s/>])~is';

    /** Contexts able to hold table parts, the most common first. */
    private const TABLE_CONTEXTS = ['tbody', 'tr', 'table', 'colgroup'];

    /**
     * Read a complete document or a fragment, depending on how it starts.
     *
     * A fragment is read as the content of <body>, unless it starts with a table
     * part (such as a row) or with <head> or <body>.
     *
     * @return list<Node> The top level nodes.
     */
    public function load(string $html): array
    {
        // The mark would be read as text and make the parser discard the doctype.
        if (str_starts_with($html, self::BYTE_ORDER_MARK)) {
            $html = substr($html, strlen(self::BYTE_ORDER_MARK));
        }

        if ($this->startsWithTag($html, '!doctype|html')) {
            return $this->childrenOf(HTMLDocument::createFromString($html, LIBXML_NOERROR, 'UTF-8'));
        }

        if ($this->startsWithTag($html, 'head|body')) {
            return $this->withoutImpliedElements($this->childrenOf($this->parseIn('html', $html)), $html);
        }

        if ($this->startsWithTag($html, self::TABLE_PARTS)) {
            return $this->loadTemplateContent($html);
        }

        return $this->childrenOf($this->parseIn('body', $html));
    }

    /**
     * Read what a <template> holds, which may be any element, table parts included.
     *
     * @return list<Node> The top level nodes.
     */
    public function loadTemplateContent(string $html): array
    {
        $body = $this->parseIn('body', $html);

        if (preg_match(self::TABLE_PART, $html, $match, PREG_OFFSET_CAPTURE) !== 1) {
            return $this->childrenOf($body);
        }

        // The content of a <template> cannot be traversed, but its serialization
        // tells which context reads the same nodes.
        $expected = $this->parseIn('template', $html)->innerHTML;

        if ($body->innerHTML === $expected || preg_match(self::TABLE_PART, $expected) !== 1) {
            return $this->childrenOf($body);
        }

        foreach (self::TABLE_CONTEXTS as $context) {
            $element = $this->parseIn($context, $html);

            if ($element->innerHTML === $expected) {
                return $this->childrenOf($element);
            }
        }

        // Content such as text or a <script> before a <col> fits no context: read
        // what precedes the first table part on its own.
        $offset = $match[0][1];

        if ($offset > 0) {
            return [
                ...$this->loadTemplateContent(substr($html, 0, $offset)),
                ...$this->loadTemplateContent(substr($html, $offset)),
            ];
        }

        return $this->childrenOf($body);
    }

    /** Whether the first tag, after blanks and comments, is one of the given names. */
    private function startsWithTag(string $html, string $names): bool
    {
        return preg_match('/^(?:\s++|<!--.*?-->)*+<(?:' . $names . ')(?=[\s\/>])/is', $html) === 1;
    }

    /** Parse the HTML as the content of an element, as setting innerHTML does. */
    private function parseIn(string $context, string $html): Element
    {
        $element = HTMLDocument::createEmpty()->createElement($context);
        $element->innerHTML = $html;

        return $element;
    }

    /**
     * Once the parent is released, the nodes keep their own content but not the
     * links to each other: do not rely on nextSibling or parentNode.
     *
     * @return list<Node>
     */
    private function childrenOf(Node $node): array
    {
        return iterator_to_array($node->childNodes, false);
    }

    /**
     * The "html" context always creates <head> and <body>: drop the ones that
     * were neither written nor given any content.
     *
     * @param list<Node> $nodes
     * @return list<Node>
     */
    private function withoutImpliedElements(array $nodes, string $html): array
    {
        $markup = preg_replace('/<!--.*?-->/s', '', $html) ?? $html;

        return array_values(array_filter($nodes, fn (Node $node, int $index): bool => !(
            $node instanceof Element
            && !$node->hasChildNodes()
            && $node->attributes->length === 0
            // Without its <body>, a node after </body> would move inside the document.
            && ($node->localName !== 'body' || $index === array_key_last($nodes))
            && preg_match("/<{$node->localName}(?=[\s\/>])/i", $markup) !== 1
        ), ARRAY_FILTER_USE_BOTH));
    }
}
