<?php

declare(strict_types=1);

namespace CN\PHTML\Parser;

use CN\PHTML\Core\TAG;
use CN\PHTML\Escaper;
use Dom\Comment;
use Dom\DocumentType;
use Dom\Element;
use Dom\Node;
use Dom\Text;

/**
 * Converts DOM nodes into PHTML content: elements become tags, while text,
 * comments and the doctype become HTML strings.
 */
final class NodeConverter
{
    private const HTML_NAMESPACE = 'http://www.w3.org/1999/xhtml';

    /**
     * The first line break inside <pre>, <textarea> and <listing>, skipping
     * comments and raw text, where the same characters are not markup.
     */
    private const LEADING_LINE_BREAK = '~(?:<(script|style)\b.*?</\1>|<!--.*?-->)(*SKIP)(*FAIL)'
        . '|(<(?:pre|textarea|listing)(?: [^=>]+="[^"]*")*>)\n~s';

    public function __construct(
        private readonly DocumentLoader $loader,
        private readonly ElementFactory $factory,
    ) {
    }

    /**
     * @param iterable<Node> $nodes
     * @param bool $rawText Whether the text belongs to an element such as <script>.
     * @return list<TAG|string>
     */
    public function convertAll(iterable $nodes, bool $rawText = false): array
    {
        $content = [];

        foreach ($nodes as $node) {
            $converted = match (true) {
                $node instanceof Element => $this->convertElement($node),
                $node instanceof Text => $rawText ? $node->data : Escaper::text($node->data),
                $node instanceof Comment => "<!--{$node->data}-->",
                $node instanceof DocumentType => $this->convertDoctype($node),
                default => null,
            };

            if ($converted !== null) {
                $content[] = $converted;
            }
        }

        return $content;
    }

    private function convertElement(Element $element): TAG
    {
        $isHtml = $element->namespaceURI === self::HTML_NAMESPACE;
        $tag = $isHtml
            ? $this->factory->createHtmlElement($element->localName)
            : $this->factory->createForeignElement($element->localName);

        foreach ($element->attributes as $attribute) {
            $tag->setRawAttribute($attribute->name, $attribute->value);
        }

        $children = $isHtml && $element->localName === 'template'
            ? $this->loader->loadTemplateContent($this->templateContent($element))
            : $element->childNodes;

        foreach ($this->convertAll($children, $tag->holdsRawText()) as $child) {
            $tag->append($child);
        }

        return $tag;
    }

    /**
     * The content of a template is only reachable serialized. The serializer does
     * not double a leading line break, which would then be lost when read again.
     */
    private function templateContent(Element $template): string
    {
        $html = str_replace("\r", '&#13;', $template->innerHTML);

        return preg_replace(self::LEADING_LINE_BREAK, "$2\n\n", $html) ?? $html;
    }

    private function convertDoctype(DocumentType $doctype): string
    {
        $declaration = "<!DOCTYPE {$doctype->name}";

        if ($doctype->publicId !== '') {
            $declaration .= ' PUBLIC ' . $this->quote($doctype->publicId);
            $declaration .= $doctype->systemId !== '' ? ' ' . $this->quote($doctype->systemId) : '';
        } elseif ($doctype->systemId !== '') {
            $declaration .= ' SYSTEM ' . $this->quote($doctype->systemId);
        }

        return "{$declaration}>\n";
    }

    private function quote(string $identifier): string
    {
        return str_contains($identifier, '"') ? "'{$identifier}'" : "\"{$identifier}\"";
    }
}
