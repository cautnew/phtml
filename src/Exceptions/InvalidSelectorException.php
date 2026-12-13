<?php

declare(strict_types=1);

namespace CN\PHTML\Exceptions;

use InvalidArgumentException;
use Throwable;

class InvalidSelectorException extends InvalidArgumentException
{
    public function __construct(string $selector, ?Throwable $previous = null)
    {
        parent::__construct("Invalid CSS selector: {$selector}", 0, $previous);
    }
}
