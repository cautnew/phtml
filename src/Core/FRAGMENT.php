<?php

declare(strict_types=1);

namespace CN\PHTML\Core;

/**
 * Class FRAGMENT
 *
 * A list of nodes without a tag of its own, such as the result of HTMLParser,
 * like the DocumentFragment of the DOM: rendering it renders its content, and
 * appending it to a tag appends that content.
 *
 * @see https://developer.mozilla.org/en-US/docs/Web/API/DocumentFragment
 */
class FRAGMENT extends TAG
{
    public function __construct()
    {
        $this->setTagType('#fragment');
        $this->setAllowParameter(false);
    }

    public function __toString(): string
    {
        return $this->render();
    }

    public function render(): string
    {
        return implode('', $this->getNodes());
    }

    /**
     * Every node of the fragment, in the order they are rendered.
     *
     * @return array<TAG|string>
     */
    public function getNodes(): array
    {
        return [...$this->getAppendBeforeList(), ...$this->getAppendList(), ...$this->getAppendAfterList()];
    }
}
