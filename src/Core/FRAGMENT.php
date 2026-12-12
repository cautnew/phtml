<?php

declare(strict_types=1);

namespace CN\PHTML\Core;

use CN\PHTML\ArrayTAG;
use LogicException;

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
        return implode('', $this->getAppendList());
    }

    public function appendBefore(TAG|ArrayTAG|string|null $content): self
    {
        throw new LogicException('A fragment has nothing around it: use prepend() or append().');
    }

    public function appendAfter(TAG|ArrayTAG|string|null $content): self
    {
        throw new LogicException('A fragment has nothing around it: use prepend() or append().');
    }
}
