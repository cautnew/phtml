<?php

declare(strict_types=1);

namespace CN\PHTML\Concerns;

use Closure;
use CN\PHTML\ArrayTAG;
use CN\PHTML\Core\FRAGMENT;
use CN\PHTML\Core\TAG;
use CN\PHTML\Escaper;
use CN\PHTML\Exceptions\ContentNotAllowedException;
use Generator;
use InvalidArgumentException;
use LogicException;

/**
 * Changing the tree a TAG belongs to, in the way of the DOM: the tags that are
 * inserted leave the place where they were. What was added to a tag with
 * appendBefore() and appendAfter() belongs to it and moves along.
 */
trait MutatesTree
{
    /**
     * Replace the content with plain text, escaped unless the tag holds raw text.
     *
     * @throws ContentNotAllowedException If this is a void tag.
     * @throws InvalidArgumentException If the text would close a raw text tag.
     */
    public function setText(string $text): self
    {
        $this->assertAllowsContent();

        if (!$this->holdsRawText()) {
            $text = Escaper::text($text);
        } elseif (stripos($text, "</{$this->getTagType()}") !== false) {
            throw new InvalidArgumentException("The text would close <{$this->getTagType()}> too early.");
        }

        $this->clearAppend();

        return $this->append($text);
    }

    /**
     * Insert content before the first child.
     *
     * @throws ContentNotAllowedException If this is a void tag.
     * @throws LogicException If this tag would end up inside itself.
     */
    public function prepend(TAG|ArrayTAG|string|null ...$content): self
    {
        $this->assertCanHold($content);
        $nodes = self::takeNodes($content);
        array_unshift($this->appendList, ...$nodes);

        return $this->adopt($nodes);
    }

    /**
     * Insert content right before this tag. If the tag is part of the content, the
     * given order is kept.
     *
     * @throws LogicException If this tag is not inside another one, or the content holds it.
     */
    public function before(TAG|ArrayTAG|string|null ...$content): self
    {
        return $this->rearrange($content, fn (array $nodes) => $this->isAmong($nodes) ? $nodes : [...$nodes, $this]);
    }

    /**
     * Insert content right after this tag. If the tag is part of the content, the
     * given order is kept.
     *
     * @throws LogicException If this tag is not inside another one, or the content holds it.
     */
    public function after(TAG|ArrayTAG|string|null ...$content): self
    {
        return $this->rearrange($content, fn (array $nodes) => $this->isAmong($nodes) ? $nodes : [$this, ...$nodes]);
    }

    /**
     * Put the content where this tag is, taking the tag out unless it is part of
     * the content.
     *
     * @throws LogicException If this tag is not inside another one, or the content holds it.
     */
    public function replaceWith(TAG|ArrayTAG|string|null ...$content): self
    {
        return $this->rearrange($content, fn (array $nodes) => $nodes);
    }

    /** Take this tag out of its parent. It keeps its own content. */
    public function remove(): self
    {
        if ($this->parent !== null) {
            while ($this->parent->swap($this, [])) {
                // It may have been appended more than once.
            }

            $this->setParent(null);
        }

        return $this;
    }

    /**
     * Replace this tag, where its parent holds it, with what $arrange returns.
     *
     * @param array<TAG|ArrayTAG|string|null> $content
     * @param Closure(list<TAG|string>): list<TAG|string> $arrange
     */
    private function rearrange(array $content, Closure $arrange): self
    {
        // Keeps the position while the nodes, maybe including this one, are moved.
        $placeholder = new TAG();
        $parent = $this->parent;
        $parent?->assertCanHold($content);
        $this->assertNotHeldBy($content);

        // This tag stays until the nodes are taken, so that what was added to it can be taken too.
        if (!$parent?->swap($this, [$placeholder, $this])) {
            throw new LogicException('Only a tag inside another one can have siblings.');
        }

        $nodes = $arrange(self::takeNodes($content));
        $parent->swap($this, []);
        $parent->swap($placeholder, $nodes);
        $parent->adopt($nodes);

        if (!$this->isAmong($nodes)) {
            $this->setParent(null);
        }

        return $this;
    }

    /**
     * @param list<TAG|string> $nodes
     */
    private function isAmong(array $nodes): bool
    {
        return in_array($this, $nodes, true);
    }

    /**
     * Replace the first occurrence of a tag in the content.
     *
     * @param list<TAG|string> $replacement
     */
    private function swap(TAG $node, array $replacement): bool
    {
        return self::swapIn($this->appendList, $node, $replacement);
    }

    /**
     * @param list<TAG|string> $list
     * @param list<TAG|string> $replacement
     */
    private static function swapIn(array &$list, TAG $node, array $replacement): bool
    {
        foreach ($list as $position => $item) {
            if ($item === $node) {
                array_splice($list, $position, 1, $replacement);

                return true;
            }

            // What surrounds a child is part of the content too.
            if ($item instanceof TAG && $item->swapAround($node, $replacement)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Replace the first occurrence of a tag in what was added to this one with
     * appendBefore() and appendAfter().
     *
     * @param list<TAG|string> $replacement
     */
    private function swapAround(TAG $node, array $replacement): bool
    {
        return self::swapIn($this->appendBeforeList, $node, $replacement)
            || self::swapIn($this->appendAfterList, $node, $replacement);
    }

    /**
     * @param array<TAG|string> $nodes
     */
    private function adopt(array $nodes): self
    {
        foreach ($nodes as $node) {
            if ($node instanceof TAG) {
                $node->setParent($this);
            }
        }

        return $this;
    }

    private function assertAllowsContent(): void
    {
        if (!$this->isAllowContent()) {
            throw new ContentNotAllowedException((string) $this->getTagType());
        }
    }

    /**
     * @param array<TAG|ArrayTAG|string|null> $content
     */
    private function assertCanHold(array $content): void
    {
        $this->assertAllowsContent();
        $this->assertNotHeldBy($content);

        foreach (self::expandContent($content) as $node) {
            if ($node === $this) {
                throw new LogicException('A tag cannot be inserted into itself.');
            }
        }
    }

    /**
     * Refuse content that has this tag inside it or added around it: moving that
     * content would take this tag along.
     *
     * @param array<TAG|ArrayTAG|string|null> $content
     * @throws LogicException
     */
    private function assertNotHeldBy(array $content): void
    {
        foreach (self::expandContent($content) as $node) {
            if ($node instanceof TAG && $node->holds($this)) {
                throw new LogicException('A tag cannot be moved into or next to a tag that holds it.');
            }
        }
    }

    /** Whether a tag is inside this one or added around it, at any depth. */
    private function holds(TAG $tag): bool
    {
        foreach ([...$this->appendBeforeList, ...$this->appendList, ...$this->appendAfterList] as $node) {
            if ($node === $tag || ($node instanceof TAG && $node->holds($tag))) {
                return true;
            }
        }

        return false;
    }

    /**
     * Take the nodes to be inserted out of where they are. Fragments are emptied.
     *
     * @param array<TAG|ArrayTAG|string|null> $content
     * @return list<TAG|string>
     */
    private static function takeNodes(array $content): array
    {
        $nodes = array_values(array_filter(
            iterator_to_array(self::expandContent($content), false),
            fn (TAG|string|null $node) => $node !== null && $node !== '',
        ));

        foreach ($content as $item) {
            if ($item instanceof FRAGMENT) {
                $item->clearAppend();
            }
        }

        foreach ($nodes as $node) {
            if ($node instanceof TAG) {
                $node->remove();
            }
        }

        return $nodes;
    }

    /**
     * The nodes themselves, out of the fragments and lists that group them.
     *
     * @param iterable<TAG|ArrayTAG|string|null> $content
     * @return Generator<TAG|string|null>
     */
    private static function expandContent(iterable $content): Generator
    {
        foreach ($content as $item) {
            if ($item instanceof FRAGMENT) {
                yield from $item->getAppendList();
            } elseif ($item instanceof ArrayTAG) {
                yield from self::expandContent($item);
            } else {
                yield $item;
            }
        }
    }
}
