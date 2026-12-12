<?php

declare(strict_types=1);

namespace CN\PHTML\Concerns;

use CN\PHTML\Core\TAG;
use CN\PHTML\Exceptions\InvalidSelectorException;
use CN\PHTML\Query\SelectorEngine;

/**
 * Walking and searching the content of a TAG.
 */
trait NavigatesTree
{
    /**
     * The content of the tag as the DOM would list it: each child preceded by
     * what was added to it with appendBefore() and followed by what was added
     * with appendAfter(). Strings are HTML.
     *
     * @return list<TAG|string>
     */
    public function childNodes(): array
    {
        return self::flatten($this->appendList);
    }

    /**
     * The child tags, without the strings around them.
     *
     * @return list<TAG>
     */
    public function children(): array
    {
        return array_values(array_filter($this->childNodes(), fn (TAG|string $node) => $node instanceof TAG));
    }

    /**
     * The descendant tags matching a CSS selector, in document order. Only TAG
     * objects are searched, not the HTML inside the appended strings.
     *
     * @return list<TAG>
     * @throws InvalidSelectorException
     */
    public function find(string $selector): array
    {
        return (new SelectorEngine())->select($this, $selector);
    }

    /**
     * The first tag that find() would return.
     *
     * @throws InvalidSelectorException
     */
    public function findOne(string $selector): ?TAG
    {
        return $this->find($selector)[0] ?? null;
    }

    /** The text of every descendant, without markup, like textContent in the DOM. */
    public function text(): string
    {
        $text = '';

        foreach ($this->childNodes() as $node) {
            $text .= match (true) {
                $node instanceof TAG => $node->text(),
                $this->holdsRawText() => $node,
                default => self::plainText($node),
            };
        }

        return $text;
    }

    private static function plainText(string $html): string
    {
        if (str_starts_with($html, '<!DOCTYPE')) {
            return '';
        }

        return html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    /**
     * @param array<TAG|string> $list
     * @return list<TAG|string>
     */
    private static function flatten(array $list): array
    {
        $nodes = [];

        foreach ($list as $node) {
            if (!$node instanceof TAG) {
                $nodes[] = $node;
                continue;
            }

            array_push($nodes, ...self::flatten($node->getAppendBeforeList()));
            $nodes[] = $node;
            array_push($nodes, ...self::flatten($node->getAppendAfterList()));
        }

        return $nodes;
    }
}
