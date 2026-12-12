<?php

declare(strict_types=1);

namespace CN\PHTML;

/**
 * Turns plain text into HTML, the way a browser serializes it.
 */
final class Escaper
{
    /** Escape text placed between tags. */
    public static function text(string $text): string
    {
        return self::escape($text, ENT_NOQUOTES);
    }

    /** Escape a value placed inside a double quoted attribute. */
    public static function attribute(string $value): string
    {
        return self::escape($value, ENT_COMPAT);
    }

    private static function escape(string $value, int $quoteStyle): string
    {
        $escaped = htmlspecialchars($value, $quoteStyle | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');

        // A raw carriage return would become a line feed when parsed again.
        return str_replace("\r", '&#13;', $escaped);
    }
}
